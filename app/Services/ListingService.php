<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AttributeType;
use App\Enums\ListingStatus;
use App\Models\Attribute;
use App\Models\Category;
use App\Models\Listing;
use App\Models\Seller;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class ListingService
{
    public function __construct(private readonly ListingNameBuilder $names) {}

    /**
     * Create or update a seller's listing together with its attribute values.
     * Input must already be validated.
     *
     * @param  array<string, mixed>  $data  listing fields (see Listing::$fillable)
     * @param  array<int|string, mixed>  $values  attribute_id => raw value
     */
    public function save(Seller $seller, array $data, array $values, ?Listing $listing = null): Listing
    {
        $other = (array) ($values['_other'] ?? []); // names typed next to "Other" options
        unset($values['_other']);

        return DB::transaction(function () use ($seller, $data, $values, $listing, $other): Listing {
            $category = Category::findOrFail($data['category_id']);

            $listing ??= new Listing(['category_id' => $category->id]);
            $listing->fill($data);
            $listing->seller()->associate($seller);
            $listing->status ??= ListingStatus::Draft;
            // Names in every language; the slug comes from the default-locale (uz) name.
            $listing->setTranslations('name', $this->names->names($category, $values, $data['name_suffix'] ?? null));
            $listing->slug = $this->names->uniqueSlug($listing->name, $listing->id);
            $listing->save();

            $this->syncValues($listing, $category, $values, $other);
            // Labels: the batch belongs to the global item with the same item values (found or created).
            if ($category->usesItems()) {
                app(ItemCatalog::class)->assign($listing->setRelation('category', $category), $values);
            }

            return $listing;
        });
    }

    public function submit(Listing $listing): void
    {
        if (! $listing->status->isEditableBySeller()) {
            throw new InvalidArgumentException('Only draft or rejected listings can be submitted.');
        }

        $listing->forceFill([
            'status' => ListingStatus::Pending,
            'submitted_at' => now(),
            'rejection_reason' => null,
        ])->save();

        $this->alert('listing_submitted', $listing);
    }

    public function approve(Listing $listing): void
    {
        $listing->forceFill([
            'status' => ListingStatus::Approved, 'approved_at' => now(), 'rejection_reason' => null,
            'active_until' => $listing->hasLifetime() ? now()->addMonths($this->lifetimeMonths()) : null,
            'reminded_at' => null,
        ])->save();
        // The first published batch in a paid category starts the seller's free period.
        if ($listing->category?->requiresSubscription()) {
            $listing->seller?->startTrial();
        }
        // A new item goes live with its first approved batch.
        if ($listing->item && ! $listing->item->isApproved()) {
            app(ItemCatalog::class)->approve($listing->item);
        }
        $this->alert('listing_approved', $listing);
        $this->tellSeller($listing);
    }

    public function reject(Listing $listing, string $reason): void
    {
        $listing->forceFill(['status' => ListingStatus::Rejected, 'rejection_reason' => $reason])->save();
        $this->alert('listing_rejected', $listing, ['reason' => $reason]);
        $this->tellSeller($listing);
    }

    /** The seller's staff who linked Telegram hear about the review. */
    private function tellSeller(Listing $listing): void
    {
        $listing->seller?->users()->whereNotNull('telegram_chat_id')->get()
            ->each(fn ($user) => $user->notify(new \App\Notifications\ListingReviewed($listing)));
    }

    /**
     * Extend a label batch by one period: from its current end if still live, otherwise from now.
     * A lapsed batch goes live again without review (its content hasn't changed).
     */
    public function prolong(Listing $listing): void
    {
        if (! $listing->canBeProlonged()) {
            throw new InvalidArgumentException('Only live or lapsed label batches can be prolonged.');
        }

        $from = $listing->active_until?->isFuture() ? $listing->active_until : now();
        $listing->forceFill([
            'status' => ListingStatus::Approved,
            'active_until' => $from->copy()->addMonths($this->lifetimeMonths()),
            'reminded_at' => null,
        ])->save();

        $this->alert('listing_prolonged', $listing, ['date' => $listing->active_until->format('d.m.Y')]);
    }

    private function lifetimeMonths(): int
    {
        return (int) config('labelstock.listing_lifetime.months', 1);
    }

    private function alert(string $event, Listing $listing, array $extra = []): void
    {
        app(AdminAlerts::class)->send($event, [
            'listing' => $listing->name, 'seller' => $listing->seller?->name ?? '—', 'actor' => AdminAlerts::actor(), ...$extra,
        ], route('admin.moderation'));
    }

    /** Replace the listing's filterable values with the given ones (category attributes only). */
    private function syncValues(Listing $listing, Category $category, array $values, array $other = []): void
    {
        $listing->values()->delete();
        $fields = $category->fieldAttributes();
        $values = \App\Support\DependentFields::derive($fields, $values); // black mark step = label height
        // A cleared black mark / notch / hole takes its step, height or diameter with it.
        $values = array_filter($values, fn ($v, $id) => ($a = $fields->firstWhere('id', (int) $id)) === null
            || \App\Support\DependentFields::active($fields, $a, $values), ARRAY_FILTER_USE_BOTH);

        $rows = $category->fieldAttributes()
            ->flatMap(fn (Attribute $attribute) => $attribute->type === AttributeType::Multi
                // Multiple choice: one row per chosen option.
                ? collect((array) ($values[$attribute->id] ?? []))->filter(fn ($id) => $attribute->options->contains('id', (int) $id))
                    ->unique()->map(fn ($id) => $this->row($listing, $attribute, $id))
                : [$this->row($listing, $attribute, $values[$attribute->id] ?? null, $other[$attribute->id] ?? null)])
            ->filter()
            ->values()
            ->all();

        if ($rows !== []) {
            $listing->values()->insert($rows);
        }
    }

    private function row(Listing $listing, Attribute $attribute, mixed $value, ?string $other = null): ?array
    {
        if ($value === null || $value === '' || ($attribute->type === AttributeType::Size && blank($value['w'] ?? null))) {
            return null;
        }

        $row = [
            'listing_id' => $listing->id,
            'attribute_id' => $attribute->id,
            'attribute_option_id' => null,
            'label_shape_id' => null,
            'value_number' => null,
            'value_number_2' => null,
            'value_text' => null,
        ];

        match ($attribute->type) {
            AttributeType::Select => [$row['attribute_option_id'], $row['value_text']] = [(int) $value, filled($other) ? trim($other) : null],
            AttributeType::Multi => $row['attribute_option_id'] = (int) $value,
            AttributeType::Shape => $row['label_shape_id'] = (int) $value,
            AttributeType::Number => $row['value_number'] = (float) $value,
            AttributeType::Text => $row['value_text'] = trim((string) $value),
            AttributeType::Size => [$row['value_number'], $row['value_number_2']] = [(float) $value['w'], (float) ($value['h'] ?? $value['w'])],
        };

        return $row;
    }
}

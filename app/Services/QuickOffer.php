<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AttributeType;
use App\Support\DependentFields;
use Illuminate\Support\Collection;

use App\Enums\Role;
use App\Models\Category;
use App\Models\LabelShape;
use App\Models\Listing;
use App\Models\Seller;
use App\Models\User;
use App\Notifications\QuickOfferLink;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * One-form label sale for companies with leftovers (no password): creates the seller login with a
 * generated password, the company (pending verification) and one label batch per line, each sent for
 * review. The seller follows the offer through a private link (/offer/{token}) or the LabelStock bot.
 */
final class QuickOffer
{
    public function __construct(private readonly ListingService $listings) {}

    /**
     * @param  array{company: string, inn: string, name: string, phone: string, email: string, locale: string}  $contact
     * @param  list<array<string, mixed>>  $lines  see self::lineValues()
     * @return array{0: Seller, 1: string} the seller and the plain token for the private link
     */
    public function create(array $contact, array $lines): array
    {
        [$seller, $user, $token] = DB::transaction(function () use ($contact, $lines) {
            $user = new User(['name' => $contact['name'], 'email' => mb_strtolower($contact['email']), 'password' => Str::password(20)]);
            $user->forceFill(['role' => Role::Seller, 'locale' => $contact['locale']])->save();

            $token = (string) Str::uuid();
            $seller = new Seller([
                'name' => $contact['company'], 'inn' => $contact['inn'], 'phone' => $contact['phone'],
                'mobile_phone' => $contact['phone'], 'email' => $user->email, 'status' => 'pending',
            ] + \App\Support\Places::fromRegistry($contact['city'] ?? null)); // region from hippo.uz; the city is picked on the Company page
            $seller->forceFill(['slug' => $this->uniqueSlug($contact['company']), 'quick_offer' => true, 'offer_token_hash' => self::hash($token)])->save();
            $user->forceFill(['seller_id' => $seller->id])->save();

            $this->addLines($seller, $lines);

            return [$seller, $user, $token];
        });

        $user->notify(new QuickOfferLink($seller, $token));

        return [$seller, $token];
    }

    /** More batches on an existing offer; each goes to review. */
    public function addLines(Seller $seller, array $lines): void
    {
        foreach ($lines as $line) {
            $category = self::freeCategories()->firstWhere('id', (int) ($line['category'] ?? 0)) ?? self::labelsCategory();
            $listing = $this->listings->save($seller, [
                'category_id' => $category->id,
                'name_suffix' => filled($line['note'] ?? null) ? Str::limit(trim($line['note']), 60, '') : null,
                'class_code' => $category->classCode(), // the category's MXIK code (super admin), if set
                'package_code' => $category->packageCode(),
                // A quick offer sells the whole batch (decided 2026-12-18); roll goods only, see SellTerms.
                'sell_by' => \App\Support\SellTerms::applies($category) ? 'batch' : null,
                'quantity' => (int) $line['quantity'],
                'unit' => $line['unit'],
                'price' => self::unitPrice($line),
                'price_on_request' => self::unitPrice($line) === null,
            ] + self::packing($category, $line), $this->lineValues($category, $line));
            $this->listings->submit($listing);
        }
    }

    public static function find(string $token): ?Seller
    {
        return Str::isUuid($token) ? Seller::where('offer_token_hash', self::hash($token))->first() : null;
    }

    /** A new link (the old one stops working). */
    public function renewToken(Seller $seller): string
    {
        $token = (string) Str::uuid();
        $seller->forceFill(['offer_token_hash' => self::hash($token)])->save();

        return $token;
    }

    public static function labelsCategory(): Category
    {
        return Category::whereNull('parent_id')->where('slug', 'labels')->firstOrFail();
    }

    /**
     * Categories a quick offer can list in: active top-level categories that are free to list in (labels, thermal
     * paper…), each followed by its active sub-categories (RFID, VOID…).
     *
     * @return Collection<int, Category>
     */
    public static function freeCategories(): Collection
    {
        return once(fn () => Category::whereNull('parent_id')->where('is_active', true)->where('requires_subscription', false)
            ->with(['children' => fn ($q) => $q->where('is_active', true)->orderBy('sort')])->orderBy('sort')->get()
            ->flatMap(fn (Category $c) => [$c, ...$c->children])
            ->values());
    }

    /**
     * The few fields a quick offer asks for: the shape (picture tiles, rectangle preset), the size, the fields that make
     * the listing name, the required ones and labels per roll. No multiple choice, no step/height of a mark.
     *
     * @return Collection<int, \App\Models\Attribute>
     */
    /** Asked in a quick offer even though not required: the label colour (and its code when "Colored"). */
    public const ALWAYS = ['label_color', 'label_color_code'];

    public static function quickFields(Category $category): Collection
    {
        return once(fn () => $category->fieldAttributes()
            ->reject(fn ($a) => $a->type === AttributeType::Multi
                || (DependentFields::parentCode($a->code) && ! DependentFields::hiddenByOption($a->code) && ! in_array($a->code, self::ALWAYS, true)))
            ->reject(fn ($a) => $a->code === 'labels_per_roll') // asked as "in a roll" with the quantity
            ->filter(fn ($a) => in_array($a->type, [AttributeType::Shape, AttributeType::Size], true) || $a->in_name || $a->is_required || in_array($a->code, self::ALWAYS, true))
            ->sortBy(fn ($a) => [match ($a->type) { AttributeType::Shape => 0, AttributeType::Size => 1, default => 2 }, $a->in_name ? 0 : 1, $a->in_name ? sprintf('%d-%03d', $a->category_id === $category->id ? 1 : 0, $a->name_order) : sprintf('%05d', $a->sort)])
            ->values());
    }

    /** Price per unit: the quick offer asks the price of the whole batch, so it is divided by the quantity. */
    public static function unitPrice(array $line): ?float
    {
        if (! is_numeric($line['price'] ?? null) || (float) $line['price'] <= 0) {
            return null;
        }

        return round((float) $line['price'] / max(1, (int) ($line['quantity'] ?? 1)), 2);
    }

    /**
     * Which packing questions a line asks, by its units: pieces in a roll (roll goods counted in pieces too) and
     * how many go in a box (rolls, or pieces for goods without rolls).
     *
     * @return array{per_roll: ?string, per_box: ?string} the piece / inner unit the question is about, or null
     */
    public static function packingQuestions(array $units): array
    {
        $piece = collect($units)->first(fn ($u) => in_array($u, ['labels', 'price_tags', 'tags', 'pcs'], true));
        $wound = \App\Support\Units::wound($units); // rolls, or stacks (fan-fold)

        return [
            'per_roll' => $wound && $piece ? $piece : null,
            'per_box' => in_array('boxes', $units, true) ? ($wound ?? $piece) : null,
        ];
    }

    /** Listing packing columns from a line's "in a roll" / "in a box" answers. */
    private static function packing(Category $category, array $line): array
    {
        $q = self::packingQuestions(\App\Support\Units::for($category, $line['values'] ?? []));
        $int = fn ($v) => is_numeric($v) && (int) $v > 0 ? (int) $v : null;
        $perRoll = $q['per_roll'] ? $int($line['per_roll'] ?? null) : null;
        $perBox = $q['per_box'] ? $int($line['per_box'] ?? null) : null;

        return [
            // Labels keep "labels per roll" as an attribute (see lineValues); other roll goods use the column.
            'pcs_per_roll' => $category->fieldAttributes()->contains('code', 'labels_per_roll') ? null : $perRoll,
            'rolls_per_box' => in_array($q['per_box'], ['rolls', 'stacks'], true) ? $perBox : null,
            'pcs_per_box' => $q['per_box'] && ! in_array($q['per_box'], ['rolls', 'stacks'], true) ? $perBox : null,
        ];
    }

    /** The shape a quick offer starts with (and falls back to): the rectangle. */
    public static function defaultShapeId(): ?int
    {
        return once(fn () => LabelShape::where('slug', 'rectangle')->value('id'));
    }

    /** Attribute values of one line: its quick fields (the picked shape, else a rectangle, when the category has shapes). */
    private function lineValues(Category $category, array $line): array
    {
        $values = [];
        $fields = self::quickFields($category);
        foreach ($fields as $a) {
            $v = $line['values'][$a->id] ?? null;
            if (! DependentFields::active($fields, $a, $line['values'] ?? [])) {
                continue; // e.g. a colour code when the colour isn't "Colored"
            }
            if ($a->type === AttributeType::Size) {
                if (is_array($v) && is_numeric($v['w'] ?? null)) {
                    $single = self::lineShape($category, $line)?->hasSingleSize(); // circle, square: one size
                    $values[$a->id] = ['w' => (float) $v['w'], 'h' => (float) (! $single && is_numeric($v['h'] ?? null) ? $v['h'] : $v['w'])];
                }
            } elseif (filled($v)) {
                $values[$a->id] = in_array($a->type, [AttributeType::Select, AttributeType::Shape], true) ? (int) $v : $v;
            }
        }
        $perRoll = $category->fieldAttributes()->firstWhere('code', 'labels_per_roll');
        if ($perRoll && is_numeric($line['per_roll'] ?? null) && (int) $line['per_roll'] > 0) {
            $values[$perRoll->id] = (int) $line['per_roll'];
        }
        foreach (['labels_across' => 1, 'gap' => 0] as $code => $default) { // quick offers: one column, no gap
            if ($a = $category->fieldAttributes()->firstWhere('code', $code)) {
                $values[$a->id] = $default;
            }
        }
        $shape = $category->fieldAttributes()->firstWhere('type', AttributeType::Shape);
        if ($shape && empty($values[$shape->id]) && ($rect = self::defaultShapeId())) {
            $values[$shape->id] = $rect;
        }

        return $values;
    }

    /** The shape a line picked (null when its category has none). */
    public static function lineShape(Category $category, array $line): ?LabelShape
    {
        $attr = $category->fieldAttributes()->firstWhere('type', AttributeType::Shape);
        $id = $attr ? (int) ($line['values'][$attr->id] ?? 0) : 0;

        return $id ? LabelShape::active()->get()->firstWhere('id', $id) : null;
    }

    private function uniqueSlug(string $company): string
    {
        $base = Str::slug($company) ?: 'seller';
        $slug = $base;
        for ($i = 2; Seller::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    private static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}

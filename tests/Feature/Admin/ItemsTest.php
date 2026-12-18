<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Livewire\Admin\CategoryItems;
use App\Models\Item;
use App\Models\Listing;
use App\Models\Seller;
use App\Models\User;
use App\Services\ListingService;
use Livewire\Livewire;

class ItemsTest extends AdminTestCase
{
    private function attr(string $code)
    {
        return $this->labels->attributes->firstWhere('code', $code);
    }

    private function batch(User $user, array $values, string $status = 'draft'): Listing
    {
        $service = app(ListingService::class);
        $listing = $service->save($user->seller, ['category_id' => $this->labels->id, 'quantity' => 10, 'unit' => 'rolls',
            'price' => 1000, 'price_on_request' => false], $values);
        if ($status === 'approved') {
            $service->approve($listing);
        }

        return $listing->fresh('item');
    }

    public function test_same_item_values_from_any_seller_make_one_global_item_and_batch_values_do_not_matter(): void
    {
        $other = User::factory()->forSeller(Seller::factory()->create())->create();

        $a = $this->batch($this->seller, $this->labelValues());
        // Another seller, another core (a batch parameter): still the same item.
        $b = $this->batch($other, [$this->attr('core')->id => $this->attr('core')->options[0]->id] + $this->labelValues());
        // Another liner (an item parameter): another item.
        $c = $this->batch($other, [$this->attr('liner')->id => $this->attr('liner')->options[1]->id] + $this->labelValues());

        $this->assertNotNull($a->item_id);
        $this->assertSame($a->item_id, $b->item_id);
        $this->assertNotSame($a->item_id, $c->item_id);
        $this->assertSame(2, Item::count());
        $this->assertStringNotContainsString($this->attr('core')->options[2]->t('value'), $a->item->t('name')); // item name: item values only
    }

    public function test_a_new_item_is_pending_until_its_first_batch_is_approved(): void
    {
        $listing = $this->batch($this->seller, $this->labelValues());
        $this->assertSame(Item::PENDING, $listing->item->status);
        $this->assertSame($this->seller->seller->id, $listing->item->created_by_seller_id);

        app(ListingService::class)->approve($listing);
        $this->assertSame(Item::APPROVED, $listing->item->fresh()->status);
    }

    public function test_step_one_offers_matching_items_and_picking_one_locks_its_values(): void
    {
        $other = User::factory()->forSeller(Seller::factory()->create())->create();
        // As a new form would send it: with the category's default values (white, permanent, glassine…).
        $defaults = $this->labels->fieldAttributes()->mapWithKeys(fn ($a) => [$a->id => \App\Support\FieldDefaults::for($a)])->filter(fn ($v) => $v !== null)->all();
        $theirs = $this->batch($other, $this->labelValues() + $defaults, 'approved');
        $hidden = $this->batch($other, [$this->attr('liner')->id => $this->attr('liner')->options[1]->id] + $this->labelValues()); // pending, someone else's

        $size = $this->attr('size');
        $page = Livewire::actingAs($this->seller)->test(CategoryItems::class, ['category' => $this->labels])
            ->set("values.{$size->id}", ['w' => 58, 'h' => 40])
            ->assertSee(__('Find your item'))->assertSee($theirs->item->t('name'))
            ->assertSee(__('This is it'));
        $this->assertSame([$theirs->item_id], collect($page->instance()->itemMatches())->pluck('id')->all()); // not the other seller's pending item

        $page->call('pickItem', $theirs->item_id)->assertSet('itemId', $theirs->item_id)
            ->assertSee(__('Your batch will be added to this item.'))
            // Locked: changing an item value is put back.
            ->set("values.{$this->attr('material')->id}", $this->attr('material')->options[1]->id)
            ->assertSet("values.{$this->attr('material')->id}", (int) $theirs->item->values['material'])
            ->set("values.{$this->attr('core')->id}", $this->attr('core')->options[0]->id) // a batch parameter: free to choose
            ->call('nextStep')->assertHasNoErrors()
            ->set('quantity', 5)->set('price', 900)->call('save')->assertHasNoErrors();

        $mine = $this->seller->seller->listings()->latest('id')->first();
        $this->assertSame($theirs->item_id, $mine->item_id);

        // Picking someone else's pending item is refused.
        Livewire::actingAs($this->seller)->test(CategoryItems::class, ['category' => $this->labels])
            ->call('pickItem', $hidden->item_id)->assertStatus(404)->assertSet('itemId', null);
    }

    public function test_build_command_groups_existing_batches(): void
    {
        $listing = $this->batch($this->seller, $this->labelValues(), 'approved');
        Listing::query()->update(['item_id' => null]);
        Item::query()->delete();

        $this->artisan('items:build')->assertSuccessful();
        $item = $listing->fresh()->item;
        $this->assertNotNull($item);
        $this->assertTrue($item->isApproved());
        $this->artisan('items:build')->assertSuccessful();
        $this->assertSame(1, Item::count()); // safe to run again
    }

    public function test_other_categories_have_no_items(): void
    {
        $this->assertFalse(\App\Models\Category::where('slug', 'printers')->first()->usesItems());
        $this->assertTrue(\App\Models\Category::where('slug', 'rfid-labels')->first()->usesItems()); // follows Labels
    }

    public function test_item_page_lists_every_sellers_live_batches_with_a_request_form_each(): void
    {
        $other = User::factory()->forSeller(Seller::factory()->create(['name' => 'Second Labels LLC']))->create();
        $mine = $this->batch($this->seller, $this->labelValues(), 'approved');
        $theirs = $this->batch($other, [$this->attr('core')->id => $this->attr('core')->options[0]->id] + $this->labelValues(), 'approved');
        $draft = $this->batch($other, $this->labelValues()); // not live: not listed
        $this->assertSame($mine->item_id, $theirs->item_id);

        app()->setLocale('en');
        $page = $this->get(lroute('items.show', $mine->item->slug, 'en'))->assertOk()
            ->assertSee($mine->item->t('name'))
            ->assertSee($mine->seller->name)->assertSee('Second Labels LLC')
            ->assertSee(__('Batches on sale'))->assertSee('"@type":"AggregateOffer"', false)
            ->assertSee('id="batch-'.$mine->id.'"', false)->assertSee('id="batch-'.$theirs->id.'"', false)
            ->assertDontSee('id="batch-'.$draft->id.'"', false);
        $this->assertSame(2, substr_count($page->getContent(), 'wire:name="storefront.quote-request-form"'));

        // The batch page points to the item; the sitemap lists it.
        $this->get(lroute('listings.show', $mine->slug, 'en'))->assertSee(__('Same label from other sellers'))
            ->assertSee(lroute('items.show', $mine->item->slug, 'en'), false);
        $this->get(route('sitemap'))->assertSee('/items/'.$mine->item->slug, false);
    }

    public function test_pending_items_have_no_page(): void
    {
        $listing = $this->batch($this->seller, $this->labelValues());
        $this->get(lroute('items.show', $listing->item->slug))->assertNotFound();
    }

    public function test_catalog_shows_one_card_per_item_with_its_batches(): void
    {
        $other = User::factory()->forSeller(Seller::factory()->create(['status' => 'verified', 'verified_at' => now()]))->create();
        $this->seller->seller->update(['status' => 'verified', 'verified_at' => now()]);
        $a = $this->batch($this->seller, $this->labelValues(), 'approved');
        $b = $this->batch($other, [$this->attr('core')->id => $this->attr('core')->options[0]->id] + $this->labelValues(), 'approved');
        $single = $this->batch($other, [$this->attr('liner')->id => $this->attr('liner')->options[1]->id] + $this->labelValues(), 'approved');

        $page = Livewire::test(\App\Livewire\Storefront\Catalog::class, ['category' => $this->labels]);
        $entries = $page->viewData('listings');
        $this->assertSame(2, $entries->total()); // the item (2 batches) + the single batch
        $grouped = collect($entries->items())->first(fn ($l) => $l->relationLoaded('groupBatches'));
        $this->assertSame($a->item_id, $grouped->item_id);
        $this->assertCount(2, $grouped->groupBatches);
        $page->assertSee(route('items.show', $a->item->slug), false)->assertSee($single->t('name'));
    }

    public function test_super_admin_merges_duplicate_items_and_the_batches_take_the_kept_values(): void
    {
        $other = User::factory()->forSeller(Seller::factory()->create())->create();
        $liner = $this->attr('liner');
        $keep = $this->batch($this->seller, $this->labelValues(), 'approved');
        // Same label typed with another liner by another seller: a duplicate item.
        $dupe = $this->batch($other, [$liner->id => $liner->options[1]->id] + $this->labelValues());
        $this->assertNotSame($keep->item_id, $dupe->item_id);
        $dupeItem = $dupe->item_id;

        Livewire::actingAs($this->seller)->test(\App\Livewire\Admin\Super\Items::class)->assertForbidden();

        Livewire::actingAs($this->super)->test(\App\Livewire\Admin\Super\Items::class)
            ->assertSee($keep->item->t('name'))
            ->set('selected', [$keep->item_id, $dupeItem])
            ->set('keepId', $keep->item_id)
            ->assertSee(__('Merge items'))
            ->call('merge')
            ->assertSet('selected', []);

        $dupe->refresh()->load('values');
        $this->assertSame($keep->item_id, $dupe->item_id);
        $this->assertNull(Item::find($dupeItem));
        // The moved batch takes the kept item's liner; regrouping keeps it there.
        $this->assertSame($liner->options[0]->id, $dupe->values->firstWhere('attribute_id', $liner->id)?->attribute_option_id);
        $this->assertSame($keep->item_id, app(\App\Services\ItemCatalog::class)->assign($dupe->load('category'), $dupe->formValues())->id);
        $this->assertSame('draft', $dupe->status->value); // its own status is kept
    }

    public function test_item_matches_mark_the_sellers_own_items(): void
    {
        $other = User::factory()->forSeller(Seller::factory()->create())->create();
        // As a new form sends them: with the category's defaults (white liner colour…).
        $defaults = $this->labels->fieldAttributes()->mapWithKeys(fn ($a) => [$a->id => \App\Support\FieldDefaults::for($a)])->filter(fn ($v) => $v !== null)->all();
        $mine = $this->batch($this->seller, $this->labelValues() + $defaults, 'approved');
        $theirs = $this->batch($other, [$this->attr('liner')->id => $this->attr('liner')->options[1]->id] + $this->labelValues() + $defaults, 'approved');

        $size = $this->attr('size');
        $matches = app(\App\Services\ItemCatalog::class)->matches($this->labels, [$size->id => ['w' => 58, 'h' => 40]], $this->seller->seller);
        $this->assertTrue($matches->firstWhere('id', $mine->item_id)->owned);
        $this->assertFalse($matches->firstWhere('id', $theirs->item_id)->owned);

        // The form always has a liner, so each item shows on its own: mine under "Your items", theirs under the others.
        Livewire::actingAs($this->seller)->test(CategoryItems::class, ['category' => $this->labels])
            ->set("values.{$size->id}", ['w' => 58, 'h' => 40])
            ->assertSeeHtmlInOrder(['class="ip-title"', 'wire:key="ipm-'.$mine->item_id.'"'])->assertDontSeeHtml('ip-scroll')
            ->set("values.{$this->attr('liner')->id}", $this->attr('liner')->options[1]->id)
            ->assertSeeHtmlInOrder(['ip-scroll', 'wire:key="ipm-'.$theirs->item_id.'"'])->assertDontSeeHtml('wire:key="ipm-'.$mine->item_id.'"');
    }

    public function test_a_linerless_label_has_no_liner_colour_and_is_drawn_without_a_liner(): void
    {
        $liner = $this->attr('liner');
        $linerless = $liner->options->first(fn ($o) => $o->t('value', 'en') === 'Linerless');
        $this->assertNotNull($linerless);
        $this->assertTrue($liner->is_required); // no empty "—" choice: a label without a liner is "Linerless"
        $color = $this->attr('liner_color');

        $listing = $this->batch($this->seller, [$liner->id => $linerless->id, $color->id => $color->options[0]->id] + $this->labelValues());
        $this->assertSame((string) $linerless->id, $listing->item->values['liner']);
        $this->assertArrayNotHasKey('liner_color', $listing->item->values);
        $this->assertNull($listing->values()->where('attribute_id', $color->id)->first());

        $drawing = app(\App\Support\ListingPresenter::class)->layout($listing->load('category'));
        $this->assertTrue($drawing['liner']['none']);
        $this->assertSame(58.0, $drawing['linerWidth']);
        $this->assertStringContainsString(__('Linerless'), $drawing['caption']);
    }

    public function test_only_an_item_without_batches_can_be_deleted(): void
    {
        $listing = $this->batch($this->seller, $this->labelValues());
        $page = Livewire::actingAs($this->super)->test(\App\Livewire\Admin\Super\Items::class)->call('delete', $listing->item_id);
        $this->assertNotNull(Item::find($listing->item_id));

        $listing->delete();
        $page->call('delete', $listing->item_id);
        $this->assertNull(Item::find($listing->item_id));
    }
}

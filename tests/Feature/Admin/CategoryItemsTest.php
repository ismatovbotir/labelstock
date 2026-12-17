<?php

namespace Tests\Feature\Admin;

use App\Enums\ListingStatus;
use App\Livewire\Admin\CategoryItems;
use App\Models\Listing;
use App\Models\Seller;
use App\Models\User;
use App\Services\ListingService;
use Livewire\Livewire;

class CategoryItemsTest extends AdminTestCase
{
    private User $otherSeller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->otherSeller = User::factory()->forSeller(Seller::factory()->create(['name' => 'Other Co']))->create();
    }

    private function listingFor(User $owner, string $suffix): Listing
    {
        return app(ListingService::class)->save($owner->seller, [
            'category_id' => $this->labels->id, 'name_suffix' => $suffix, 'quantity' => 50,
            'unit' => 'rolls', 'price_on_request' => true,
        ], $this->labelValues());
    }

    private function fillForm($page)
    {
        foreach ($this->labelValues() as $attributeId => $value) {
            $page->set("values.{$attributeId}", $value);
        }

        return $page->set('name_suffix', 'Side form')->set('quantity', 30)->set('price', 1000);
    }

    public function test_super_admin_sees_every_sellers_items(): void
    {
        $this->listingFor($this->seller, 'Mine');
        $this->listingFor($this->otherSeller, 'Theirs');

        Livewire::actingAs($this->super)->test(CategoryItems::class, ['category' => $this->labels])
            ->assertSee('Mine')->assertSee('Theirs')->assertSee('Other Co');
    }

    public function test_seller_sees_only_own_items(): void
    {
        $this->listingFor($this->seller, 'Mine');
        $this->listingFor($this->otherSeller, 'Theirs');

        Livewire::actingAs($this->seller)->test(CategoryItems::class, ['category' => $this->labels])
            ->assertSee('Mine')->assertDontSee('Theirs');
    }

    public function test_seller_adds_item_from_side_form_and_sends_for_review(): void
    {
        $page = $this->fillForm(Livewire::actingAs($this->seller)->test(CategoryItems::class, ['category' => $this->labels]));
        $page->call('saveAndPublish')->assertHasNoErrors();

        $listing = Listing::where('name_suffix', 'Side form')->sole();
        $this->assertSame($this->seller->seller_id, $listing->seller_id);
        $this->assertSame($this->labels->id, $listing->category_id);
        $this->assertSame(ListingStatus::Pending, $listing->status);
    }

    public function test_super_admin_reviews_but_never_adds_or_edits_items(): void
    {
        $theirs = $this->listingFor($this->seller, 'Theirs');
        $page = fn () => Livewire::actingAs($this->super)->test(CategoryItems::class, ['category' => $this->labels]);

        $page()->assertSee('Theirs')->assertDontSee(__('New item'))->assertDontSee(__('Save draft'));
        $this->fillForm($page())->call('saveAndPublish')->assertForbidden();
        $page()->call('edit', $theirs->id)->assertForbidden();
        $page()->call('newItem')->assertForbidden();
        $this->assertSame(1, Listing::count());
    }

    public function test_seller_cannot_edit_other_sellers_or_live_items(): void
    {
        $theirs = $this->listingFor($this->otherSeller, 'Theirs');
        $live = $this->listingFor($this->seller, 'Live');
        app(ListingService::class)->approve($live);

        $page = fn () => Livewire::actingAs($this->seller)->test(CategoryItems::class, ['category' => $this->labels]);
        $page()->call('edit', $theirs->id)->assertNotFound();
        $page()->call('edit', $live->id)->assertForbidden();
    }

    public function test_edit_loads_item_and_saves_changes(): void
    {
        $mine = $this->listingFor($this->seller, 'Old');

        Livewire::actingAs($this->seller)->test(CategoryItems::class, ['category' => $this->labels])
            ->call('edit', $mine->id)
            ->assertSet('name_suffix', 'Old')
            ->set('name_suffix', 'New')->set('price', 500)
            ->call('save')->assertHasNoErrors();

        $this->assertSame('New', $mine->fresh()->name_suffix);
        $this->assertSame(1, Listing::count());
    }

    public function test_sidebar_lists_categories_for_sellers_too(): void
    {
        $this->listingFor($this->seller, 'Mine');

        $this->actingAs($this->seller)->withSession(['locale' => 'en'])->get('/admin')
            ->assertSee(route('admin.categories.show', 'labels'))->assertSee('Labels');
        $this->actingAs($this->seller)->get('/admin/categories/labels/attributes')->assertForbidden();
    }
}

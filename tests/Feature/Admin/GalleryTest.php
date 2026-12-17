<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\CategoryItems;
use App\Livewire\Admin\Super\Gallery;
use App\Models\Category;
use App\Models\GalleryImage;
use App\Models\Listing;
use App\Services\ListingService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/** Sale-mode items get photos only from the site gallery, assigned by the super admin. */
class GalleryTest extends AdminTestCase
{
    private Category $printers;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->printers = Category::where('slug', 'printers')->firstOrFail();
    }

    private function printerListing(): Listing
    {
        $l = (new Listing)->forceFill([
            'seller_id' => $this->seller->seller_id, 'category_id' => $this->printers->id, 'name' => 'Zebra ZT230', 'slug' => 'zebra-zt230-'.uniqid(),
            'quantity' => 3, 'unit' => 'pcs', 'price_on_request' => true, 'status' => 'pending',
        ]);
        $l->save();
        app(ListingService::class)->approve($l);

        return $l->fresh();
    }

    public function test_super_admin_uploads_photos_and_assigns_them_to_an_item(): void
    {
        Livewire::actingAs($this->super)->test(Gallery::class)
            ->set('title', 'Zebra ZT230')->set('category_id', (string) $this->printers->id)
            ->set('photos', [UploadedFile::fake()->image('a.jpg', 800, 600), UploadedFile::fake()->image('b.jpg', 800, 600)])
            ->call('upload')->assertHasNoErrors();
        $this->assertSame(2, GalleryImage::count());
        Storage::disk('public')->assertExists(GalleryImage::first()->path);

        $listing = $this->printerListing();
        [$a, $b] = GalleryImage::orderBy('id')->get()->all();
        Livewire::actingAs($this->super)->test(CategoryItems::class, ['category' => $this->printers])
            ->call('openImages', $listing->id)->assertSee('Zebra ZT230')
            ->call('toggleImage', $b->id)->call('toggleImage', $a->id);

        $this->assertSame([$b->id, $a->id], $listing->images()->pluck('gallery_images.id')->all()); // order of picking
        $this->get('/listings/'.$listing->slug)->assertOk()->assertSee($b->url(), false);

        // The same photo serves another reseller's item of the same model.
        $other = $this->printerListing();
        Livewire::actingAs($this->super)->test(CategoryItems::class, ['category' => $this->printers])
            ->call('openImages', $other->id)->call('toggleImage', $b->id);
        $this->assertSame(2, $b->listings()->count());

        // Deleting the photo removes it everywhere.
        Livewire::actingAs($this->super)->test(Gallery::class)->call('delete', $b->id);
        $this->assertSame([$a->id], $listing->images()->pluck('gallery_images.id')->all());
    }

    public function test_sellers_cannot_manage_photos_and_labels_have_none(): void
    {
        $listing = $this->printerListing();
        $image = GalleryImage::create(['path' => 'gallery/x.jpg', 'title' => 'X']);

        Livewire::actingAs($this->seller)->test(Gallery::class)->assertForbidden();
        Livewire::actingAs($this->seller)->test(CategoryItems::class, ['category' => $this->printers])
            ->call('openImages', $listing->id)->assertForbidden();

        Livewire::actingAs($this->super)->test(CategoryItems::class, ['category' => $this->labels])
            ->call('openImages', $listing->id)->assertNotFound();
        $this->assertSame(0, $image->listings()->count());
    }
}

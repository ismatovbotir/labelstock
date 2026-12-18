<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\CategoryItems;
use App\Livewire\Admin\Super\Categories;
use App\Livewire\Admin\Super\CategoryAttributes;
use App\Models\Category;
use App\Models\Listing;
use App\Services\ListingService;
use Livewire\Livewire;

/** Sub-categories (RFID labels, seal labels) inherit every Labels field and add their own. */
class SubCategoryTest extends AdminTestCase
{
    private Category $rfid;

    protected function setUp(): void
    {
        parent::setUp();
        $this->rfid = Category::where('slug', 'rfid-labels')->firstOrFail();
    }

    public function test_rfid_and_seals_sit_under_labels(): void
    {
        $this->assertSame($this->labels->id, $this->rfid->parent_id);
        $this->assertSame($this->labels->id, Category::where('slug', 'security-seal-labels-void')->value('parent_id'));
    }

    public function test_fields_are_inherited_then_own(): void
    {
        $codes = $this->rfid->fieldAttributes()->pluck('code')->all();

        $this->assertSame(['shape', 'size', 'labels_across', 'gap'], array_slice($codes, 0, 4)); // shape first, then size
        $this->assertContains('origin_country', $codes);
        $this->assertSame(['rfid_frequency', 'rfid_chip', 'rfid_inlay', 'rfid_memory', 'rfid_encoding'], array_slice($codes, -5));
    }

    public function test_rfid_listing_uses_label_and_rfid_fields_in_its_name(): void
    {
        $a = fn (string $code) => $this->rfid->fieldAttributes()->firstWhere('code', $code);
        $values = $this->labelValues() + [
            $a('rfid_frequency')->id => $a('rfid_frequency')->options[0]->id,
            $a('rfid_chip')->id => $a('rfid_chip')->options->firstWhere('value', 'Impinj M730')->id,
            $a('rfid_inlay')->id => ['w' => 50, 'h' => 30],
        ];

        $listing = app(ListingService::class)->save($this->seller->seller, [
            'category_id' => $this->rfid->id, 'quantity' => 10, 'unit' => 'rolls', 'price_on_request' => true,
        ], $values);

        $this->assertSame('RFID label 58×40 mm · Direct thermal · 3″ (76 mm) · UHF (860–960 MHz) · Impinj M730', $listing->t('name', 'en'));
        $this->assertCount(11, $listing->values); // 8 inherited + 3 RFID
    }

    public function test_inherited_required_fields_are_validated(): void
    {
        $frequency = $this->rfid->fieldAttributes()->firstWhere('code', 'rfid_frequency');
        $material = $this->rfid->fieldAttributes()->firstWhere('code', 'material');

        Livewire::actingAs($this->seller)->test(CategoryItems::class, ['category' => $this->rfid])
            ->set('quantity', 10)->set('price', 1000)
            ->call('save')
            ->assertHasErrors(["values.{$frequency->id}", "values.{$material->id}"]);
        $this->assertSame(0, Listing::count());
    }

    public function test_attribute_codes_stay_unique_along_the_branch(): void
    {
        Livewire::actingAs($this->super)->test(CategoryAttributes::class, ['category' => $this->rfid])
            ->set('names.uz', 'Material')->set('code', 'material')->set('type', 'text')
            ->call('save')->assertHasErrors('code');
    }

    public function test_parameters_page_shows_inherited_fields(): void
    {
        $this->actingAs($this->super)->withSession(['locale' => 'en'])->get('/admin/categories/rfid-labels/attributes')
            ->assertOk()->assertSee('Inherited from Labels')->assertSee('Country of origin');
    }

    public function test_super_admin_creates_a_sub_category_one_level_deep(): void
    {
        Livewire::actingAs($this->super)->test(Categories::class)
            ->set('names.uz', 'Termo etiketkalar')->set('parent_id', $this->labels->id)
            ->call('save')->assertHasNoErrors();
        $this->assertSame($this->labels->id, Category::where('slug', 'termo-etiketkalar')->value('parent_id'));

        // No grandchildren.
        Livewire::actingAs($this->super)->test(Categories::class)
            ->set('names.uz', 'Juda chuqur')->set('parent_id', $this->rfid->id)
            ->call('save')->assertHasErrors('parent_id');
    }

    public function test_parent_with_sub_categories_cannot_be_deleted(): void
    {
        Livewire::actingAs($this->super)->test(Categories::class)
            ->call('delete', $this->labels->id)->assertHasErrors('delete');
        $this->assertNotNull($this->labels->fresh());
    }

    public function test_sidebar_nests_sub_categories(): void
    {
        $this->actingAs($this->seller)->withSession(['locale' => 'en'])->get('/admin')
            ->assertSeeInOrder(['Labels', 'RFID labels', 'Security seal labels (VOID)', 'Ribbons']);
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Super\Banners;
use App\Models\AttributeOption;
use App\Models\Banner;
use App\Models\Seller;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

class BannersTest extends AdminTestCase
{
    use RefreshDatabase;

    public function test_super_admin_designs_a_promo_banner_that_shows_on_home_and_counts_clicks(): void
    {
        $this->actingAs($this->super);
        Livewire::test(Banners::class)->call('create', 'promo')
            ->set('theme', 'custom')->set('bg_color', '#112233')
            ->set('title.uz', 'Bepul joylang')->set('title.en', 'List for free')
            ->set('button.uz', 'Joylash')->set('url', '/sell')
            ->call('save')->assertHasNoErrors()->assertSee('Bepul joylang');

        $banner = Banner::sole();
        $this->assertSame('#112233', $banner->palette()['bg']);
        $this->assertSame('List for free', $banner->t('title', 'en'));

        auth()->logout();
        $this->get('/')->assertOk()->assertSee('Bepul joylang')->assertSee(route('banner.go', $banner), false)->assertSee('--bn-bg: #112233', false);
        $this->assertSame(1, $banner->fresh()->views);

        $this->get(route('banner.go', $banner))->assertRedirect('/sell');
        $this->assertSame(1, $banner->fresh()->clicks);
    }

    public function test_only_live_banners_show(): void
    {
        $make = function (string $title, array $attrs) {
            $b = new Banner($attrs + ['kind' => 'promo', 'url' => '/sell']);
            $b->setTranslations('title', ['uz' => $title])->save();

            return $b;
        };
        $make('Running now', []);
        $off = $make('Switched off', ['is_active' => false]);
        $make('Not yet', ['starts_at' => now()->addDay()]);
        $make('Over', ['ends_at' => now()->subMinute()]);
        $pending = Seller::factory()->create(['status' => 'pending']);
        $make('Pending company', ['kind' => 'seller', 'seller_id' => $pending->id, 'url' => null]);

        $this->get('/')->assertSee('Running now')->assertDontSee('Switched off')->assertDontSee('Not yet')
            ->assertDontSee('Over')->assertDontSee('Pending company');
        $this->get(route('banner.go', $off))->assertNotFound();
    }

    public function test_brand_and_seller_banners_lead_to_the_filtered_catalog(): void
    {
        $option = AttributeOption::whereHas('attribute', fn ($q) => $q->where('code', 'ribbon_brand'))->firstOrFail();
        $this->actingAs($this->super);
        Livewire::test(Banners::class)->call('create', 'brand')
            ->set('brand_option_id', $option->id)->assertSet('title.uz', $option->value)
            ->call('save')->assertHasNoErrors();
        $brand = Banner::sole();
        $this->assertStringContainsString('/c/ribbons?'.http_build_query(['f' => ['ribbon_brand' => [$option->id]]]), $brand->target());

        $company = $this->seller->seller;
        Livewire::test(Banners::class)->call('create', 'seller')
            ->call('save')->assertHasErrors(['seller_id'])
            ->set('seller_id', $company->id)->assertSet('title.uz', $company->name)
            ->call('save')->assertHasNoErrors();
        $seller = Banner::where('kind', 'seller')->sole();
        $this->assertStringContainsString('company='.$company->ulid, $seller->target());
        auth()->logout();
        $this->get('/en')->assertSee('Verified company');
    }

    public function test_own_picture_banner_needs_a_picture(): void
    {
        Storage::fake('public');
        $this->actingAs($this->super);
        $test = Livewire::test(Banners::class)->call('create', 'promo')->set('design', 'image')->set('title.uz', 'Aksiya')
            ->call('save')->assertHasErrors(['image'])
            ->set('image', UploadedFile::fake()->image('wide.png', 1200, 400))
            ->set('imageMobile', UploadedFile::fake()->image('phone.png', 800, 600))
            ->call('save')->assertHasNoErrors();

        $banner = Banner::sole();
        Storage::disk('public')->assertExists([$banner->image_path, $banner->image_mobile_path]);
        $this->get('/')->assertSee('bnr-image', false)->assertSee($banner->mobileUrl(), false);

        $test->call('delete', $banner->id);
        Storage::disk('public')->assertMissing($banner->image_path);
    }

    public function test_sellers_cannot_manage_banners(): void
    {
        $this->actingAs($this->seller)->get(route('admin.banners'))->assertForbidden();
    }
}

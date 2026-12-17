<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Category;
use App\Models\Item;
use App\Models\LabelShape;
use App\Models\Listing;
use App\Models\News;
use App\Models\Seller;
use App\Models\User;
use App\Services\ItemCatalog;
use Database\Seeders\StandardItemsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionSeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_seeds_master_data_and_no_demo_companies(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        $this->artisan('db:seed', ['--force' => true])->assertSuccessful(); // what the server runs

        $this->assertSame(0, User::count());
        $this->assertSame(0, Seller::count());
        $this->assertSame(0, Listing::count());
        $this->assertTrue(Category::where('slug', 'labels')->exists());
        $this->assertTrue(LabelShape::where('slug', 'rounded-rectangle')->exists());
        $this->assertGreaterThan(0, News::count());

        $count = collect(StandardItemsSeeder::ITEMS)->flatten(1)->count();
        $this->assertSame($count, Item::where('status', Item::APPROVED)->whereNull('created_by_seller_id')->count());
        $item = Item::where('values->size', '58x40')->get()->first(fn (Item $i) => $i->t('name', 'en') === 'Label 58×40 mm · Direct thermal');
        $this->assertNotNull($item);

        // Starting home banners: the promo, then Zebra and Godex printers.
        $banners = \App\Models\Banner::orderBy('sort')->get();
        $this->assertSame(['promo', 'brand', 'brand'], $banners->pluck('kind')->all());
        $this->assertSame(['Zebra', 'Godex'], $banners->where('kind', 'brand')->map(fn ($b) => $b->brand->value)->values()->all());
        $this->assertStringContainsString('/c/printers?', $banners[1]->target());
        $this->seed(\Database\Seeders\BannersSeeder::class);
        $this->assertSame(3, \App\Models\Banner::count());

        // Again: nothing is duplicated.
        $this->seed(StandardItemsSeeder::class);
        $this->assertSame($count, Item::count());

        // A seller who fills the same item values in step 1 finds the ready item.
        $category = Category::where('slug', 'labels')->firstOrFail();
        $values = app(ItemCatalog::class)->formValues($item);
        $this->assertSame($item->id, app(ItemCatalog::class)->matches($category, $values)->first()?->id);
    }

    public function test_make_admin_creates_a_super_admin_and_asks_for_the_password(): void
    {
        $this->artisan('labelstock:make-admin', ['email' => 'Owner@Example.com'])
            ->expectsQuestion('Password (at least 10 characters)', 'long-enough-1')
            ->expectsQuestion('Repeat the password', 'long-enough-1')
            ->assertSuccessful();

        $user = User::firstWhere('email', 'owner@example.com');
        $this->assertSame(Role::SuperAdmin, $user->role);
        $this->assertTrue(password_verify('long-enough-1', $user->password));

        $this->artisan('labelstock:make-admin', ['email' => 'short@example.com'])
            ->expectsQuestion('Password (at least 10 characters)', 'short')
            ->assertFailed();
        $this->assertFalse(User::where('email', 'short@example.com')->exists());
    }
}

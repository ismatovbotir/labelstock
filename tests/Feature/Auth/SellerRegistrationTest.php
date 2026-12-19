<?php

namespace Tests\Feature\Auth;

use App\Contracts\CompanyRegistry;
use App\Enums\Role;
use App\Livewire\Admin\Seller\CompanyProfile;
use App\Livewire\Auth\Register;
use App\Models\Seller;
use App\Models\User;
use App\Support\Company\CompanyInfo;
use App\Support\Company\CompanyRegistryUnavailable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Sign-up in two steps: login (language, email, password), then the company by INN on the Company page. */
class SellerRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['labelstock.demo_role_switcher' => false]);
        $this->seed(\Database\Seeders\PlacesSeeder::class);
    }

    /** A register that knows one INN (or is down). */
    private function fakeRegistry(bool $down = false): void
    {
        $this->app->instance(CompanyRegistry::class, new class($down) implements CompanyRegistry
        {
            public function __construct(private bool $down) {}

            public function isConfigured(): bool
            {
                return true;
            }

            public function find(string $inn): ?CompanyInfo
            {
                if ($this->down) {
                    throw new CompanyRegistryUnavailable('down');
                }

                return $inn === '303414502' ? new CompanyInfo('"REGISTER NAME" MCHJ', 'Aliyev A.', 'Toshkent, Chilonzor 9', 'Toshkent', true) : null;
            }
        });
    }

    private function signUp(string $email = 'aziz@yangi.test', string $language = 'ru'): User
    {
        Livewire::test(Register::class)->set('language', $language)->set('email', $email)
            ->set('password', 'secret123')->set('password_confirmation', 'secret123')
            ->call('register')->assertHasNoErrors()->assertRedirect(route('admin.company'));

        return User::where('email', $email)->firstOrFail();
    }

    private function profile($component)
    {
        $region = \App\Models\Region::where('code', '27')->first();

        return $component->set('first_name', 'Aziz')->set('last_name', 'Karimov')->set('mobile_phone', '93 111 22 33')->set('region_id', $region->id)
            ->set('city_id', (string) $region->cities()->where('name', 'Chirchiq')->value('id'))->set('address', 'Chilonzor 9')
            ->set('about', 'We print thermal labels and resell surplus rolls.');
    }

    public function test_the_profile_asks_the_persons_first_name_and_surname(): void
    {
        $this->seed(\Database\Seeders\PlacesSeeder::class);
        $user = User::factory()->create(['name' => 'Old Name', 'role' => \App\Enums\Role::Seller, 'seller_id' => null]);

        $page = Livewire::actingAs($user)->test(CompanyProfile::class)
            ->assertSet('first_name', 'Old')->assertSet('last_name', 'Name') // an older login's name is split once
            ->set('first_name', '')->set('last_name', 'K')->call('saveProfile')->assertHasErrors(['first_name', 'last_name']);
        $this->profile($page->set('inn', '305123456')->set('company', 'Aziz Labels'))->set('first_name', ' Aziz ')->set('last_name', 'Karimov')
            ->call('saveProfile')->assertHasNoErrors();

        $user->refresh();
        $this->assertSame(['Aziz', 'Karimov', 'Aziz Karimov'], [$user->first_name, $user->last_name, $user->name]);
    }

    public function test_sign_up_asks_only_language_email_and_password(): void
    {
        $user = $this->signUp();

        $this->assertSame(Role::Seller, $user->role);
        $this->assertNull($user->seller_id);
        $this->assertSame('ru', $user->locale);
        $this->assertAuthenticatedAs($user);

        // Only the Company page opens until the company is saved.
        $this->get('/admin/company')->assertOk()->assertSee(__('Get info', [], 'ru'));
        $this->get('/admin')->assertRedirect(route('admin.company'));
        $this->get('/admin/welcome')->assertRedirect(route('admin.company'));
        $this->get('/admin/listings/create')->assertRedirect(route('admin.company'));
    }

    public function test_company_comes_from_the_register_by_inn(): void
    {
        $this->fakeRegistry();
        $user = $this->signUp();

        $page = Livewire::actingAs($user)->test(CompanyProfile::class)
            ->set('inn', '303 414 502')->call('getInfo')->assertHasNoErrors()
            ->assertSet('company', '"REGISTER NAME" MCHJ')->assertSet('found', true)->assertSet('address', 'Toshkent, Chilonzor 9')
            ->set('company', 'Typed Over Name'); // ignored: the server takes the name from the register
        $this->profile($page)->call('saveProfile')->assertHasNoErrors()->assertRedirect(route('admin.welcome'));

        $seller = $user->fresh()->seller;
        $this->assertSame('"REGISTER NAME" MCHJ', $seller->name);
        $this->assertSame('303414502', $seller->inn);
        $this->assertTrue($seller->vat_payer);
        $this->assertSame('verified', $seller->status); // found in the register: no manual check
        $this->assertNotNull($seller->verified_at);
        $this->assertNull($seller->verified_by);
        $this->assertSame('hippo.uz', $seller->verification_note);
        $this->assertSame('+998931112233', $seller->mobile_phone);
        $this->assertNull($seller->paid_until); // free period starts with the first approved paid-category batch
        $this->assertSame('not_started', $seller->subscriptionState());
        $this->assertTrue($seller->hasCompleteProfile());

        $this->actingAs($user->fresh())->get('/admin')->assertOk();
    }

    public function test_unknown_or_taken_inn_is_refused(): void
    {
        $this->fakeRegistry();
        Seller::factory()->create(['inn' => '303414502']);
        $user = $this->signUp();

        Livewire::actingAs($user)->test(CompanyProfile::class)
            ->set('inn', '123')->call('getInfo')->assertHasErrors('inn')
            ->set('inn', '300000001')->call('getInfo')->assertHasErrors('inn')
            ->set('inn', '303414502')->call('getInfo')->assertHasErrors(['inn' => 'unique']);
    }

    public function test_register_down_lets_the_seller_type_the_name(): void
    {
        $this->fakeRegistry(down: true);
        $user = $this->signUp();

        $page = Livewire::actingAs($user)->test(CompanyProfile::class)
            ->set('inn', '305123456')->call('getInfo')->assertHasNoErrors()->assertSet('registryDown', true)
            ->set('company', 'Yangi Etiketka MChJ');
        $this->profile($page)->call('saveProfile')->assertHasNoErrors();

        $this->assertSame('Yangi Etiketka MChJ', $user->fresh()->seller->name);
        $this->assertNull($user->fresh()->seller->vat_payer); // the admin sets it
        $this->assertSame('pending', $user->fresh()->seller->status); // not checked by the register: the admin verifies
    }

    public function test_without_a_register_the_name_is_typed(): void
    {
        $user = $this->signUp(); // NullCompanyRegistry-like: hippo not configured in tests
        config(['services.hippo' => ['url' => null, 'username' => null, 'password' => null]]);

        $page = Livewire::actingAs($user)->test(CompanyProfile::class)->set('inn', '305123456')->set('company', '');
        $this->profile($page)->call('saveProfile')->assertHasErrors('company')
            ->set('company', 'Yangi Etiketka MChJ')->call('saveProfile')->assertHasNoErrors();
    }

    public function test_validation_duplicates_password_and_honeypot(): void
    {
        User::factory()->create(['email' => 'taken@test.uz']);

        Livewire::test(Register::class)->set('email', 'taken@test.uz')->set('password', 'short')->set('password_confirmation', 'other')
            ->call('register')->assertHasErrors(['email', 'password']);
        Livewire::test(Register::class)->set('email', 'bot@spam.test')->set('password', 'secret123')->set('password_confirmation', 'secret123')
            ->set('website', 'http://spam')->call('register');

        $this->assertDatabaseMissing('users', ['email' => 'bot@spam.test']);
    }

    public function test_choosing_a_language_switches_the_page(): void
    {
        Livewire::test(Register::class)->set('language', 'ru')->assertSee('Пароль');
        $this->assertSame('ru', session('locale'));
    }

    public function test_company_needs_country_region_and_city(): void
    {
        $user = $this->signUp();
        $this->fakeRegistry();
        $page = Livewire::actingAs($user)->test(CompanyProfile::class)->set('inn', '303414502')->call('getInfo');

        // hippo.uz says "Toshkent": Uzbekistan, Tashkent city, and its only city picked.
        $tashkent = \App\Models\Region::where('code', '26')->first();
        $page->assertSet('country_id', \App\Models\Country::default()->id)->assertSet('region_id', $tashkent->id)
            ->assertSet('city_id', (string) $tashkent->cities()->value('id'));

        // A town not in the list is typed.
        $samarqand = \App\Models\Region::where('code', '18')->first();
        $page->set('first_name', 'Aziz')->set('last_name', 'Karimov')->set('mobile_phone', '93 111 22 33')->set('address', 'Mustaqillik 1')->set('about', 'We print thermal labels and resell surplus rolls.')
            ->set('region_id', $samarqand->id)->assertSet('city_id', '')
            ->call('saveProfile')->assertHasErrors(['city_id'])
            ->set('city_id', 'other')->call('saveProfile')->assertHasErrors(['city_other'])
            ->set('city_other', 'Daxbet')->call('saveProfile')->assertHasNoErrors();

        $seller = $user->fresh()->seller;
        $this->assertSame($samarqand->id, $seller->region_id);
        $this->assertNull($seller->city_id);
        $this->assertSame('Daxbet, Samarqand viloyati', $seller->location('uz'));
        $this->assertSame('Daxbet, Самаркандская область', $seller->location('ru'));

        // A listed city; a region's centre stands alone.
        $centre = $samarqand->cities()->first();
        $seller->forceFill(['city_id' => $centre->id, 'city_other' => null])->save();
        $this->assertSame('Samarkand', $seller->fresh()->location('en'));
        $this->assertSame('撒马尔罕', $seller->fresh()->cityName('zh'));
    }
}

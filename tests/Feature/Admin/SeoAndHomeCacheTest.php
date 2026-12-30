<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Super\SeoManager;
use App\Models\Category;
use App\Support\HomePageCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

class SeoAndHomeCacheTest extends AdminTestCase
{
    use RefreshDatabase;

    public function test_super_admin_sets_page_texts_per_language_and_empty_ones_stay_automatic(): void
    {
        $this->actingAs($this->super);
        Livewire::test(SeoManager::class)->call('edit', 'about')
            ->set('title.uz', 'LabelStock haqida: ortiqcha etiketkalar')
            ->set('description.uz', 'Ortiqcha etiketkalar bozori.')
            ->call('save')->assertHasNoErrors();
        auth()->logout();

        $this->get('/about')->assertSee('<title>LabelStock haqida: ortiqcha etiketkalar</title>', false)
            ->assertSee('content="Ortiqcha etiketkalar bozori."', false);
        // No English text: the automatic English title stays (never the Uzbek one).
        $this->get('/en/about')->assertDontSee('LabelStock haqida')->assertSee('<title>About LabelStock', false);
    }

    public function test_category_seo_title_description_and_intro(): void
    {
        $labels = Category::where('slug', 'labels')->firstOrFail();
        $this->actingAs($this->super);
        Livewire::test(SeoManager::class)->set('tab', 'categories')->call('edit', (string) $labels->id)
            ->set('title.en', 'Surplus labels in Tashkent | LabelStock')
            ->set('intro.en', "Rolls of every size.\nAsk the seller directly.")
            ->call('save')->assertHasNoErrors();
        auth()->logout();

        $this->get('/en/c/labels')->assertSee('<title>Surplus labels in Tashkent | LabelStock</title>', false)
            ->assertSee('Rolls of every size.<br />', false);
    }

    public function test_google_and_yandex_keys_come_from_env_and_never_from_the_database(): void
    {
        config(['services.seo' => ['google_verification' => 'AbC_123-xyz987654', 'yandex_verification' => null,
            'google_analytics' => 'G-AB12CD34', 'google_tag_manager' => 'GTM-AB12CD3', 'yandex_metrica' => "1');alert(1)//"]]);
        \App\Models\Setting::put('seo.site', ['yandex_verification' => 'fromdatabase1', 'og_image' => '']);

        $this->get('/')->assertSee('<meta name="google-site-verification" content="AbC_123-xyz987654">', false)
            ->assertSee('gtag/js?id=G-AB12CD34', false)->assertSee('gtm.js?id=GTM-AB12CD3', false)
            ->assertDontSee('fromdatabase1')->assertDontSee('alert(1)', false)->assertDontSee('mc.yandex.ru', false);

        $this->actingAs($this->super);
        Livewire::test(SeoManager::class)->set('tab', 'site')
            ->assertSee('GOOGLE_ANALYTICS_ID')->assertSee('G-AB12CD34')->assertSee('GOOGLE_TAG_MANAGER_ID')->assertSee(__('Wrong format, not used'))->assertSee(__('Not set'))
            ->call('saveSite')->assertHasNoErrors();
        $this->assertSame(['og_image' => ''], \App\Models\Setting::get('seo.site')); // old keys are gone
    }

    public function test_sellers_cannot_open_seo(): void
    {
        $this->actingAs($this->seller)->get(route('admin.seo'))->assertForbidden();
    }

    public function test_home_page_is_served_from_cache_with_each_visitors_token_and_rebuilt_after_a_change(): void
    {
        $this->get('/en')->assertOk()->assertHeader('X-Page-Cache', 'miss');
        $hit = $this->get('/en')->assertOk()->assertHeader('X-Page-Cache', 'hit')->assertSee('class="stk"', false);
        $this->assertStringNotContainsString(HomePageCache::TOKEN, $hit->getContent());
        $this->assertStringContainsString(csrf_token(), $hit->getContent());
        $this->assertFalse($hit->headers->has('X-Stock-Word-Done'));

        Category::where('slug', 'labels')->first()->update(['sort' => 5]); // any change on the home page
        $this->get('/en')->assertHeader('X-Page-Cache', 'miss');

        // Signed-in users and query strings are built fresh.
        $this->get('/en?utm_source=x')->assertHeaderMissing('X-Page-Cache');
        $this->actingAs($this->seller)->get('/en')->assertHeaderMissing('X-Page-Cache');
    }

    public function test_a_changed_key_rebuilds_the_home_page_copy(): void
    {
        config(['services.seo.yandex_verification' => null, 'services.seo.yandex_metrica' => null]);
        $this->get('/')->assertHeader('X-Page-Cache', 'miss');
        $this->get('/')->assertHeader('X-Page-Cache', 'hit')->assertDontSee('yandex-verification', false);

        config(['services.seo.yandex_verification' => 'abcdef0123456789', 'services.seo.yandex_metrica' => '12345678']);
        $this->get('/')->assertHeader('X-Page-Cache', 'miss')->assertSee('content="abcdef0123456789"', false)
            ->assertSee('ym(12345678', false)->assertSee('webvisor:true', false);
        $this->get('/')->assertHeader('X-Page-Cache', 'hit')->assertSee('ym(12345678', false);
    }

    public function test_pages_with_a_secret_link_load_no_analytics(): void
    {
        config(['services.seo.google_analytics' => 'G-AB12CD34', 'services.seo.google_tag_manager' => 'GTM-AB12CD3',
            'services.seo.yandex_metrica' => '12345678']);
        $this->get(route('password.reset', 'secret-token'))->assertOk()->assertSee('content="no-referrer"', false)
            ->assertDontSee('googletagmanager.com', false)->assertDontSee('mc.yandex.ru', false);
        $this->get('/login')->assertOk()->assertSee('mc.yandex.ru', false)->assertSee('ym-hide-content', false)
            ->assertDontSee('no-referrer', false);
    }

    public function test_warm_command_builds_every_language(): void
    {
        $this->artisan('storefront:warm-home')->assertSuccessful();
        foreach (array_keys(config('labelstock.locales')) as $locale) {
            $this->assertTrue(cache()->has(HomePageCache::key($locale)), $locale);
            // The menus need Livewire's script in every language, not only the first one built.
            $this->assertStringContainsString('data-csrf', cache()->get(HomePageCache::key($locale))['html'], $locale);
        }
    }

    public function test_write_with_claude_fills_only_empty_fields_from_the_category_facts(): void
    {
        $fake = new class implements \App\Contracts\SeoWriter
        {
            public array $calls = [];

            public function write(array $brief, array $fields, string $focus = ''): array
            {
                $this->calls[] = compact('brief', 'fields', 'focus');
                $out = [];
                foreach ($fields as $f) {
                    foreach (['uz', 'en', 'ru', 'zh'] as $l) {
                        $out[$f][$l] = "AI $f $l";
                    }
                }

                return $out;
            }
        };
        $this->app->instance(\App\Contracts\SeoWriter::class, $fake);
        $labels = Category::where('slug', 'labels')->firstOrFail();

        $this->actingAs($this->super);
        $c = Livewire::test(SeoManager::class)->set('tab', 'categories')->call('edit', (string) $labels->id)
            ->set('title.uz', 'Mening sarlavham')->set('focus', 'termo 58x40')
            ->call('write')->assertHasNoErrors()
            ->assertSet('title.uz', 'Mening sarlavham')->assertSet('title.en', 'AI title en')
            ->assertSet('intro.zh', 'AI intro zh');

        $call = $fake->calls[0];
        $this->assertSame(['title', 'description', 'intro'], $call['fields']);
        $this->assertSame('termo 58x40', $call['focus']);
        $this->assertSame('Labels', $call['brief']['category']['en']);
        $this->assertContains('Size', array_column($call['brief']['parameters'], 'name'));

        // Everything filled: nothing is sent.
        $c->call('write');
        $this->assertCount(1, $fake->calls);
    }

    public function test_claude_seo_writer_parses_and_trims_its_json(): void
    {
        $json = json_encode(['title' => ['uz' => ' A ', 'en' => str_repeat('x', 200), 'ru' => '', 'zh' => 'Z']]);
        $out = \App\Services\ClaudeSeoWriter::parse($json, ['title'], ['uz', 'en', 'ru', 'zh']);
        $this->assertSame('A', $out['title']['uz']);
        $this->assertSame(120, mb_strlen($out['title']['en']));
        $this->assertArrayNotHasKey('ru', $out['title']);
    }
}

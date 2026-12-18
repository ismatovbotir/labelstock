<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

class HelpPanelTest extends AdminTestCase
{
    public function test_sellers_get_help_for_the_page_they_are_on_in_every_language(): void
    {
        // Every language has the same structure as English.
        $en = require lang_path('en/help.php');
        foreach (['uz', 'ru', 'zh'] as $locale) {
            $t = require lang_path("$locale/help.php");
            $this->assertSame(array_keys($en['pages']), array_keys($t['pages']), $locale);
            $this->assertCount(count($en['why']), $t['why'], $locale);
            $this->assertCount(count($en['terms']), $t['terms'], $locale);
            foreach ($en['pages'] as $key => $page) {
                $this->assertCount(count($page['p']), $t['pages'][$key]['p'], "$locale $key");
            }
        }

        $this->actingAs($this->seller)->get(route('admin.company'))->assertOk()
            ->assertSee('help-btn', false)
            ->assertSee(trans('help.pages.company.t'))
            ->assertSee(trans('help.why.4.t'))                                 // own wholesale shop
            ->assertSee('500 000')                                             // the monthly price from the config
            ->assertDontSee(':price');

        $this->actingAs($this->seller)->get(route('admin.quotes'))->assertOk()->assertSee(trans('help.pages.quotes.t'));
        $this->actingAs($this->seller)->get(route('admin.listings.create'))->assertOk()->assertSee(trans('help.pages.form.t'));

        // Uzbek: the panel follows the session language.
        $this->actingAs($this->seller)->withSession(['locale' => 'uz'])->get(route('admin.quotes'))->assertOk()->assertSee('Yordam');
    }

    public function test_the_super_admin_has_no_seller_help(): void
    {
        $this->actingAs($this->super)->get(route('admin.dashboard'))->assertOk()->assertDontSee('help-btn', false);
    }

    public function test_help_never_describes_the_super_admin_side(): void
    {
        foreach (['en', 'uz', 'ru', 'zh'] as $locale) {
            $text = mb_strtolower(json_encode(require lang_path("$locale/help.php"), JSON_UNESCAPED_UNICODE));
            foreach (['super admin', 'moderation', 'claude', 'модерац', 'суперадмин'] as $word) {
                $this->assertStringNotContainsString($word, $text, "$locale: $word");
            }
        }
    }
}

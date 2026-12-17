<?php

namespace Tests\Feature\Storefront;

use App\Livewire\Admin\Super\NewsManager;
use App\Models\News;
use Livewire\Livewire;
use Tests\Feature\Admin\AdminTestCase;

/** Main menu, About, Contacts and News (public pages and the super admin editor). */
class PagesAndNewsTest extends AdminTestCase
{
    public function test_menu_has_home_catalog_dropdown_news_about_contacts(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('class="nav-drop"', false)
            ->assertSee(lroute('catalog.category', $this->labels), false)
            ->assertSee(route('news.index'), false)->assertSee(route('about'), false)->assertSee(route('contacts'), false);
    }

    public function test_about_and_contacts_in_every_language(): void
    {
        config(['labelstock.contacts' => ['phone' => '+998 71 200 00 00', 'email' => 'info@labelstock.test', 'telegram' => null, 'address' => null, 'hours' => null]]);

        $this->get('/about')->assertOk()->assertSee('<html lang="uz">', false);
        $this->get('/ru/about')->assertOk()->assertSee('<html lang="ru">', false);
        $this->get('/contacts')->assertOk()->assertSee('info@labelstock.test')->assertSee('tel:+998712000000', false)
            ->assertSee('"@type":"Organization"', false);
    }

    public function test_only_published_news_is_public(): void
    {
        $live = News::create(['title' => 'Yangi kategoriya', 'body' => 'Matn', 'is_active' => true, 'published_at' => now()->subHour()]);
        $live->setTranslations('title', ['uz' => 'Yangi kategoriya', 'ru' => 'Новая категория'])->save();
        $later = News::create(['title' => 'Keyinroq', 'body' => 'Matn', 'is_active' => true, 'published_at' => now()->addDay()]);
        $hidden = News::create(['title' => 'Yashirin', 'body' => 'Matn', 'is_active' => false, 'published_at' => now()->subDay()]);

        $this->get('/news')->assertOk()->assertSee('Yangi kategoriya')->assertDontSee('Keyinroq')->assertDontSee('Yashirin');
        $this->get('/ru/news/'.$live->slug)->assertOk()->assertSee('Новая категория')->assertSee('"@type":"NewsArticle"', false);
        $this->get('/news/'.$later->slug)->assertNotFound();
        $this->get('/news/'.$hidden->slug)->assertNotFound();
        $this->get('/sitemap.xml')->assertSee(url('/ru/news/'.$live->slug), false)->assertDontSee($hidden->slug);
    }

    public function test_super_admin_writes_news_and_sellers_cannot(): void
    {
        $this->actingAs($this->super);
        Livewire::test(NewsManager::class)->call('create')
            ->set('title.uz', '')->call('save')->assertHasErrors('title.uz')
            ->set('title.uz', 'LabelStock ishga tushdi')->set('body.uz', 'Bugun sayt ochildi.')->set('title.ru', 'LabelStock запущен')
            ->call('save')->assertHasNoErrors();

        $news = News::sole();
        $this->assertTrue($news->isPublished());
        $this->assertSame('LabelStock запущен', $news->t('title', 'ru'));
        $this->assertSame('labelstock-ishga-tushdi', $news->slug);

        $this->actingAs($this->seller)->get(route('admin.news'))->assertForbidden();
    }
}

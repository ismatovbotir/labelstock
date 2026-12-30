<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\ListingStatus;
use App\Livewire\Admin\Super\Statistics;
use App\Mcp\Servers\LabelStockServer;
use App\Mcp\Tools;
use App\Models\Listing;
use App\Models\News;
use App\Models\PageView;
use App\Models\SiteSearch;
use App\Support\HomePageCache;
use App\Support\SiteStats;
use App\Support\Visits;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;

class StatisticsAndMcpTest extends AdminTestCase
{
    private const PHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) Mobile Safari/604.1';

    protected function setUp(): void
    {
        parent::setUp();
        File::deleteDirectory(HomePageCache::dir());
        config(['app.url' => 'http://localhost', 'labelstock.mcp_admin_email' => $this->super->email]);
    }

    private function listing(): Listing
    {
        $this->seller->seller->forceFill(['status' => 'verified', 'verified_at' => now(), 'paid_until' => now()->addMonth()])->save();

        return Listing::forceCreate(['seller_id' => $this->seller->seller_id, 'category_id' => $this->labels->id,
            'status' => ListingStatus::Approved, 'approved_at' => now(), 'active_until' => now()->addMonth(), 'name' => 'Etiketka 58×40', 'slug' => 'etiketka-58x40', 'quantity' => 100, 'price' => 10]);
    }

    public function test_people_are_counted_but_not_bots_the_super_admin_or_the_owner_of_the_batch(): void
    {
        $listing = $this->listing();
        $url = '/ru/listings/'.$listing->slug;
        $this->withHeaders(['User-Agent' => self::PHONE, 'Referer' => 'https://www.google.com/'])->get($url)->assertOk();
        $view = PageView::sole();
        $this->assertSame(['listing', $listing->id, $this->labels->id, 'ru', 'google', 'phone', 'web'],
            [$view->page, $view->subject_id, $view->category_id, $view->locale, $view->source, $view->device, $view->channel]);
        $this->assertStringNotContainsString('127.0.0.1', $view->toJson());

        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; YandexBot/3.0)'])->get($url)->assertOk();
        $this->withHeaders(['User-Agent' => self::PHONE])->get('/listings/no-such')->assertNotFound();
        $this->actingAs($this->super)->get($url)->assertOk();
        $this->actingAs($this->seller)->get($url)->assertOk();
        $this->assertSame(1, PageView::count());

        $this->withHeaders(['Referer' => 'http://localhost/ru'])->get('/c/labels')->assertOk(); // from our own page
        $this->assertNull(PageView::latest('id')->first()->source);
        $this->assertSame($this->labels->id, PageView::latest('id')->first()->category_id);
    }

    public function test_typing_in_the_search_box_is_one_search(): void
    {
        $this->listing();
        $request = \Illuminate\Http\Request::create('/catalog', server: ['HTTP_USER_AGENT' => self::PHONE]);
        foreach (['5', '58', '58×', '58×40', '58×40'] as $typed) {
            Visits::search($request, $typed, 3);
        }
        $this->assertSame('58×40', SiteSearch::sole()->term);

        $this->withHeaders(['User-Agent' => self::PHONE])->get('/catalog?q=Etiketka')->assertOk();
        $this->assertSame(['etiketka', 1], [SiteSearch::latest('id')->first()->term, SiteSearch::latest('id')->first()->results]);
        $this->get('/catalog?q=zebra+zd421')->assertOk();
        $this->assertSame(0, SiteSearch::latest('id')->first()->results);
        $this->assertSame('zebra zd421', SiteStats::forDays(7)['searches_without_results'][0]['term']);
    }

    public function test_statistics_page_shows_interest_to_the_super_admin_only(): void
    {
        $listing = $this->listing();
        foreach ([now(), now()->subDays(2), now()->subDays(60)] as $at) {
            Visits::record(['page' => 'listing', 'locale' => 'uz', 'ip' => '1.1.1.1', 'agent' => self::PHONE, 'subject_id' => $listing->id, 'category_id' => $this->labels->id, 'at' => $at]);
        }
        $stats = SiteStats::forDays(7);
        $this->assertSame([2, 2], [$stats['totals']['visitors'], $stats['totals']['views']]);
        $this->assertCount(7, $stats['days']);
        $this->assertSame(1, end($stats['days'])['visitors']);

        $this->actingAs($this->seller)->get(route('admin.statistics'))->assertForbidden();
        $this->actingAs($this->super)->get(route('admin.statistics'))->assertOk()->assertSee('Etiketka 58×40');
        foreach (SiteStats::PERIODS as $days) {
            Livewire::test(Statistics::class)->set('days', $days)->assertOk()->assertSee('vbar', false);
        }
    }

    public function test_home_page_is_served_before_laravel_and_its_visits_are_counted_later(): void
    {
        $fast = require base_path('bootstrap/fast-home.php');
        $server = ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/ru', 'HTTP_USER_AGENT' => self::PHONE, 'HTTP_SEC_FETCH_SITE' => 'none', 'REMOTE_ADDR' => '1.1.1.1', 'HTTPS' => 'on'];
        $dir = HomePageCache::dir();
        $this->assertNull($fast($server, [], $dir)); // no copy yet

        $this->artisan('storefront:warm-home', ['--force' => true])->assertSuccessful();
        $this->assertSame(0, PageView::count()); // building the copies isn't a visit
        $page = $fast($server, [], $dir);
        $this->assertStringContainsString('<html lang="ru">', $page['html']);
        $this->assertStringNotContainsString(HomePageCache::TOKEN, $page['html']);
        $this->assertStringContainsString('ls_lang=ru', implode("\n", $page['headers']));
        $this->assertNotNull($fast(['REQUEST_URI' => '/'] + $server, [], $dir));

        // These need Laravel.
        $this->assertNull($fast($server, ['ls_in' => '1'], $dir));
        $this->assertNull($fast(['REQUEST_URI' => '/ru?x=1'] + $server, [], $dir));
        $this->assertNull($fast(['REQUEST_URI' => '/../x'] + $server, [], $dir));
        $this->assertNull($fast(['REQUEST_METHOD' => 'POST'] + $server, [], $dir));
        $this->assertNull($fast(array_diff_key($server, ['HTTP_SEC_FETCH_SITE' => 1]), [], $dir)); // an old browser
        $file = $dir.'/ru.html';
        File::put($file, preg_replace('/"built":\d+/', '"built":'.(time() - 1000), File::get($file), 1));
        $this->assertNull($fast($server, [], $dir)); // too old

        $this->assertSame(2, Visits::import());
        $this->assertSame(['ru', 'uz'], PageView::where('page', 'home')->orderBy('id')->pluck('locale')->all());
        $this->assertSame(0, Visits::import());
    }

    public function test_language_of_the_ready_home_page_is_remembered_and_signed_in_people_are_marked(): void
    {
        $this->withUnencryptedCookie('ls_lang', 'ru')->get('/login')->assertOk()->assertSee('<html lang="ru">', false)->assertCookieExpired('ls_lang');
        $this->assertSame('ru', session('locale'));
        $this->get('/about')->assertCookieMissing('ls_in');
        $this->actingAs($this->seller)->get('/about')->assertPlainCookie('ls_in', '1');
        $this->withUnencryptedCookie('ls_in', '1')->post('/logout')->assertCookieExpired('ls_in');
    }

    public function test_mcp_reads_statistics_only_as_a_super_admin(): void
    {
        LabelStockServer::tool(Tools\SiteStatisticsTool::class, ['days' => 7])->assertOk()->assertSee('visitors');
        LabelStockServer::tool(Tools\MarketplaceOverviewTool::class)->assertOk()->assertSee('visible_to_buyers');
        config(['labelstock.mcp_admin_email' => $this->seller->email]);
        LabelStockServer::tool(Tools\SiteStatisticsTool::class)->assertHasErrors();
        config(['labelstock.mcp_admin_email' => null]);
        LabelStockServer::tool(Tools\SiteStatisticsTool::class)->assertHasErrors();
    }

    public function test_mcp_manages_articles(): void
    {
        LabelStockServer::tool(Tools\CreateArticleTool::class, ['title_uz' => 'Yangi maqola'])->assertHasErrors();
        LabelStockServer::tool(Tools\CreateArticleTool::class, ['title_uz' => 'Yangi maqola', 'title_ru' => 'Новая статья',
            'body_uz' => "## Matn\n\n[[image:rulon|Rulon]]", 'body_ru' => 'Текст'])->assertOk()->assertSee('yangi-maqola')->assertSee('rulon');
        $news = News::where('slug', 'yangi-maqola')->sole();
        $this->assertSame([false, $this->super->id], [$news->is_active, $news->author_id]);
        $this->get('/news/yangi-maqola')->assertNotFound();

        LabelStockServer::tool(Tools\SetArticleVisibilityTool::class, ['id' => $news->id, 'visible' => true])->assertOk()->assertSee('public');
        $this->get('/ru/news/yangi-maqola')->assertOk()->assertSee('Новая статья');

        LabelStockServer::tool(Tools\UpdateArticleTool::class, ['slug' => 'yangi-maqola', 'title_en' => 'New article', 'body_ru' => ''])->assertOk();
        $news->refresh();
        $this->assertSame(['uz' => 'Yangi maqola', 'en' => 'New article', 'ru' => 'Новая статья', 'zh' => ''], $news->translationsOf('title'));
        $this->assertSame('', $news->translationsOf('body')['ru']);
        $this->assertStringContainsString('## Matn', $news->body);
        LabelStockServer::tool(Tools\UpdateArticleTool::class, ['id' => $news->id, 'body_uz' => ''])->assertHasErrors();
        LabelStockServer::tool(Tools\UpdateArticleTool::class, ['id' => $news->id])->assertHasErrors();

        LabelStockServer::tool(Tools\ListArticlesTool::class, ['search' => 'новая'])->assertOk()->assertSee('yangi-maqola');
        LabelStockServer::tool(Tools\GetArticleTool::class, ['id' => $news->id])->assertOk()->assertSee('views_30_days');

        LabelStockServer::tool(Tools\DeleteArticleTool::class, ['id' => $news->id])->assertHasErrors(); // public: hide it first
        LabelStockServer::tool(Tools\SetArticleVisibilityTool::class, ['id' => $news->id, 'visible' => false])->assertOk();
        LabelStockServer::tool(Tools\DeleteArticleTool::class, ['id' => $news->id])->assertOk();
        $this->assertNull($news->fresh());
    }
}

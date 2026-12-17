<?php

namespace Tests\Feature\Storefront;

use App\Models\News;
use Database\Seeders\KnowledgeArticlesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KnowledgeArticlesTest extends TestCase
{
    use RefreshDatabase;

    public function test_articles_are_seeded_once_in_four_languages_and_render_markdown(): void
    {
        $this->seed(KnowledgeArticlesSeeder::class);
        $this->seed(KnowledgeArticlesSeeder::class);

        $this->assertGreaterThanOrEqual(15, News::published()->count());
        $this->assertSame(News::count(), News::query()->distinct()->count('slug'));

        $article = News::where('slug', 'first-barcode-scan-1974')->firstOrFail();
        foreach (['uz', 'en', 'ru', 'zh'] as $locale) {
            $this->assertNotEmpty($article->t('title', $locale));
            $this->assertNotEmpty($article->t('body', $locale));
        }

        $this->get('/ru/news/first-barcode-scan-1974')->assertOk()
            ->assertSee($article->t('title', 'ru'))
            ->assertSee('<h2>', false)
            ->assertDontSee('## ', false);
    }

    public function test_markdown_body_strips_raw_html(): void
    {
        $news = News::create(['title' => 'T', 'body' => "## Hi\n\n<script>alert(1)</script>\n\nText **ok**", 'is_active' => true, 'published_at' => now()->subMinute()]);
        $html = $news->bodyHtml();
        $this->assertStringContainsString('<h2>Hi</h2>', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('<strong>ok</strong>', $html);
    }
}

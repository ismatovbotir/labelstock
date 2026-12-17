<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Super\NewsManager;
use App\Models\News;
use App\Models\User;
use App\Support\ImagePlaceholders;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class NewsImagesTest extends TestCase
{
    use RefreshDatabase;

    private function body(string $caption): string
    {
        return "## Notch\n\nText before.\n\n[[image:ribbon-notch|{$caption}]]\n\nText after.";
    }

    public function test_placeholders_render_as_figures_only_when_a_picture_exists(): void
    {
        $md = $this->body('Cores <b>&</b> notches');
        $this->assertSame(['ribbon-notch' => 'Cores <b>&</b> notches'], ImagePlaceholders::find($md));

        $without = ImagePlaceholders::toHtml($md, []);
        $this->assertStringNotContainsString('ribbon-notch', $without);
        $this->assertStringContainsString('<p>Text after.</p>', $without);

        $with = ImagePlaceholders::toHtml($md, ['ribbon-notch' => '/storage/news/1/a.jpg']);
        $this->assertStringContainsString('<figure class="article-figure"><img src="/storage/news/1/a.jpg" alt="Cores &lt;b&gt;&amp;&lt;/b&gt; notches"', $with);
        $this->assertStringContainsString('<figcaption>Cores &lt;b&gt;&amp;&lt;/b&gt; notches</figcaption>', $with);
        $this->assertStringNotContainsString('<p><figure', $with);
    }

    public function test_one_picture_serves_every_language_and_leaves_with_its_placeholder(): void
    {
        $this->seed(DatabaseSeeder::class);
        Storage::fake('public');
        $admin = User::where('role', 'super_admin')->firstOrFail();

        $page = Livewire::actingAs($admin)->test(NewsManager::class)->call('create')
            ->set('title.uz', 'Ribbon vtulkasi')->set('body.uz', $this->body('Kesiklar'))
            ->set('body.ru', $this->body('Пазы'));
        $this->assertSame(['uz', 'ru'], $page->instance()->placeholders()['ribbon-notch']['locales']);
        $page->assertSee(__('Missing in:'))
            ->set('photos.ribbon-notch', UploadedFile::fake()->image('notch.jpg', 800, 500))
            ->call('save')->assertHasNoErrors();

        $news = News::where('title', 'Ribbon vtulkasi')->firstOrFail();
        $image = $news->images()->sole();
        Storage::disk('public')->assertExists($image->path);
        $this->assertStringContainsString('<figcaption>Kesiklar</figcaption>', $news->bodyHtml('uz'));
        $this->assertStringContainsString('<figcaption>Пазы</figcaption>', $news->fresh()->bodyHtml('ru'));
        $this->assertStringContainsString($image->url(), $news->fresh()->bodyHtml('ru'));

        // Placeholder removed from the text: the picture goes too.
        Livewire::actingAs($admin)->test(NewsManager::class)->call('edit', $news->id)
            ->set('body.uz', 'Matn.')->set('body.ru', 'Текст.')->call('save')->assertHasNoErrors();
        $this->assertSame(0, $news->images()->count());
        Storage::disk('public')->assertMissing($image->path);
    }

    public function test_ai_draws_the_cover_and_a_placeholder_picture_from_the_article(): void
    {
        $this->seed(DatabaseSeeder::class);
        Storage::fake('public');
        $admin = User::where('role', 'super_admin')->firstOrFail();

        $prompter = new class implements \App\Contracts\ImagePrompter
        {
            public array $calls = [];

            public function prompt(string $purpose, string $title, string $context, ?string $caption = null): string
            {
                $this->calls[] = compact('purpose', 'title', 'context', 'caption');

                return "photo for {$purpose}";
            }
        };
        $this->app->instance(\App\Contracts\ImagePrompter::class, $prompter);
        $this->app->instance(\App\Contracts\ImageGenerator::class, new class implements \App\Contracts\ImageGenerator
        {
            public function generate(string $prompt, string $size = '1536x1024'): string
            {
                return 'JPEG:'.$prompt;
            }
        });

        $body = "## Intro\n\nAbout liners.\n\n## Notch\n\nNotch text.\n\n[[image:ribbon-notch|Kesiklar]]";
        Livewire::actingAs($admin)->test(NewsManager::class)->call('create')
            ->set('title.uz', 'Vtulkalar')->set('body.uz', $body)
            ->set('body.en', str_replace('Kesiklar', 'Ribbon core notches', $body))
            ->call('generateCover')->assertHasNoErrors()
            ->call('generatePhoto', 'ribbon-notch')->assertHasNoErrors()
            ->call('save')->assertHasNoErrors();

        // Claude got the English article; the figure got its caption and only its own section.
        $this->assertSame('cover', $prompter->calls[0]['purpose']);
        $this->assertStringContainsString('About liners.', $prompter->calls[0]['context']);
        $this->assertSame('Ribbon core notches', $prompter->calls[1]['caption']);
        $this->assertStringNotContainsString('About liners.', $prompter->calls[1]['context']);

        $news = News::where('title', 'Vtulkalar')->firstOrFail();
        Storage::disk('public')->assertExists($news->image_path);
        $this->assertSame('JPEG:photo for cover', Storage::disk('public')->get($news->image_path));
        $picture = $news->images()->sole();
        $this->assertSame('JPEG:photo for figure', Storage::disk('public')->get($picture->path));
        $this->assertStringStartsWith("news/{$news->id}/", $picture->path);
        $this->assertSame([], Storage::disk('public')->files('news/ai'));
    }

    public function test_ai_buttons_explain_a_missing_key(): void
    {
        $this->seed(DatabaseSeeder::class);
        config(['services.openai.key' => null]);
        $this->app->instance(\App\Contracts\ImagePrompter::class, new class implements \App\Contracts\ImagePrompter
        {
            public function prompt(string $purpose, string $title, string $context, ?string $caption = null): string
            {
                return 'p';
            }
        });

        Livewire::actingAs(User::where('role', 'super_admin')->firstOrFail())->test(NewsManager::class)->call('create')
            ->set('title.uz', 'T')->set('body.uz', 'Matn')
            ->call('generateCover')->assertHasErrors('ai')->assertSee(__('AI pictures are off: set OPENAI_API_KEY in .env.'));
    }
}

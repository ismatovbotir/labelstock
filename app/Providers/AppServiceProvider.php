<?php

declare(strict_types=1);

namespace App\Providers;

use Anthropic\Client;
use App\Contracts\CatalogTranslator;
use App\Models\User;
use App\Services\ClaudeCatalogTranslator;
use App\Services\Telegram\TelegramClient;
use App\View\Composers\AdminSidebarComposer;
use Carbon\Carbon;
use Illuminate\Foundation\Events\LocaleUpdated;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(\App\Contracts\CompanyRegistry::class, fn () => new \App\Support\Company\HippoCompanyRegistry(
            config('services.hippo.url'), config('services.hippo.username'), config('services.hippo.password'),
            config('services.hippo.token'),
        ));
        $this->app->singleton(Client::class, fn () => config('services.anthropic.key')
            ? new Client(apiKey: config('services.anthropic.key'))
            : new Client);

        $this->app->bind(CatalogTranslator::class, ClaudeCatalogTranslator::class);
        $this->app->bind(\App\Contracts\BotAssistant::class, \App\Services\Bot\ClaudeBotAssistant::class);
        $this->app->bind(\App\Contracts\SeoWriter::class, \App\Services\ClaudeSeoWriter::class);
        $this->app->bind(\App\Contracts\ImagePrompter::class, \App\Services\ClaudeImagePrompter::class);
        $this->app->bind(\App\Contracts\ImageGenerator::class, \App\Services\OpenAiImageGenerator::class);

        $this->app->singleton(TelegramClient::class, fn () => new TelegramClient(config('services.telegram.bot_token')));
    }

    public function boot(): void
    {
        \App\Support\Monitor::listen();
        // Livewire updates keep the page's URL language (/ru/c/labels stays Russian).
        \Livewire\Livewire::addPersistentMiddleware([\App\Http\Middleware\UrlLocale::class, \App\Http\Middleware\TelegramCabinetGuard::class]);
        // "Stock" in bold orange inside Livewire components too (their updates skip the page middleware).
        \Livewire\on('render', fn () => fn (string $html) => \App\Support\StockWord::highlight($html));
        // The cached home page is rebuilt after any change it shows (see HomePageCache).
        foreach ([\App\Models\Listing::class, \App\Models\Banner::class, \App\Models\News::class, \App\Models\Category::class,
            \App\Models\Seller::class, \App\Models\Setting::class, \App\Models\AttributeOption::class, \App\Models\Item::class] as $model) {
            $model::saved(fn () => \App\Support\HomePageCache::bump());
            $model::deleted(fn () => \App\Support\HomePageCache::bump());
        }

        // Super admin: categories, attributes, label shapes, moderation, sellers.
        Gate::define('manage-catalog', fn (User $user): bool => $user->isSuperAdmin());

        // Stock owners: create and manage their own listings.
        Gate::define('sell', fn (User $user): bool => $user->isSeller());

        View::composer('components.layouts.admin', AdminSidebarComposer::class);
        View::composer('components.layouts.storefront', \App\View\Composers\StorefrontComposer::class);

        // Carbon's "uz" is Cyrillic; the site writes Uzbek in Latin ("1 kun oldin").
        $carbonLocale = fn (string $locale) => Carbon::setLocale($locale === 'uz' ? 'uz_Latn' : $locale);
        $carbonLocale($this->app->getLocale());
        Event::listen(LocaleUpdated::class, fn (LocaleUpdated $e) => $carbonLocale($e->locale));
    }
}

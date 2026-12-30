<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\HomePageCache;
use Illuminate\Console\Command;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/** Builds the cached home page in every language that has no fresh copy (scheduled every minute). */
class WarmHomePage extends Command
{
    protected $signature = 'storefront:warm-home {--force : Rebuild every language}';

    protected $description = 'Pre-build the cached home page in every language';

    public function handle(Kernel $kernel): int
    {
        if ($this->option('force')) {
            HomePageCache::bump();
        }
        $default = array_key_first(config('labelstock.locales'));
        foreach (array_keys(config('labelstock.locales')) as $locale) {
            if (Cache::has(HomePageCache::key($locale))) {
                continue;
            }
            // Livewire adds its script and styles once per process; without this only the first language would get them.
            \Livewire\Livewire::flushState();
            $path = $locale === $default ? '/' : '/'.$locale;
            $request = Request::create(rtrim((string) config('app.url'), '/').$path, 'GET');
            $response = $kernel->handle($request);
            $kernel->terminate($request, $response);
            $this->line($locale.': '.$response->getStatusCode().' '.($response->headers->get('X-Page-Cache') ?? ''));
        }

        return self::SUCCESS;
    }
}

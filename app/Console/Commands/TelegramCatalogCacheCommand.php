<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Seller;
use App\Support\TelegramCatalogCache;
use Illuminate\Console\Command;

/** Daily: build the Telegram web app cache again for the LabelStock app and every seller with their own bot. */
class TelegramCatalogCacheCommand extends Command
{
    protected $signature = 'telegram:catalog-cache';

    protected $description = 'Rebuild the cached Telegram web app catalogs (LabelStock app and sellers\' bots)';

    public function handle(): int
    {
        TelegramCatalogCache::forgetAll();
        $views = TelegramCatalogCache::warm(null);
        $shops = 0;
        Seller::query()->whereNotNull('tg_bot_username')->get()
            ->filter(fn (Seller $s) => $s->isVerified() && $s->hasOwnBot())
            ->each(function (Seller $s) use (&$views, &$shops): void {
                $views += TelegramCatalogCache::warm($s->id);
                $shops++;
            });

        $this->info("Built {$views} views (LabelStock app + {$shops} seller bots).");

        return self::SUCCESS;
    }
}

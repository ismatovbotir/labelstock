<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Support\TelegramCatalogCache;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Rebuild the Telegram web app cache after a change: the LabelStock app and the seller's shop.
 * One waiting job per seller is enough (later changes are picked up when it runs).
 */
class RefreshTelegramCatalog implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $uniqueFor = 300;

    public function __construct(public ?int $sellerId = null) {}

    public function uniqueId(): string
    {
        return 'seller-'.($this->sellerId ?? 'all');
    }

    public function handle(): void
    {
        TelegramCatalogCache::refresh($this->sellerId);
    }

    /** Stale at once (visitors never see old data), rebuilt shortly in the background. */
    public static function after(?int $sellerId): void
    {
        TelegramCatalogCache::forget(null);
        if ($sellerId !== null) {
            TelegramCatalogCache::forget($sellerId);
        }
        // Without a queue worker (sync: tests, simple local setups) stale is enough: the next visit builds the view.
        if (config('queue.default') !== 'sync') {
            static::dispatch($sellerId)->delay(now()->addSeconds(10))->afterCommit();
        }
    }
}

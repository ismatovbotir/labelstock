<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Telegram\TelegramClient;
use Illuminate\Console\Command;

class TelegramSetWebhook extends Command
{
    protected $signature = 'telegram:set-webhook {url? : Public HTTPS base URL; defaults to APP_URL}';

    protected $description = 'Point the Telegram bot at this app (run once per deploy / tunnel URL)';

    public function handle(TelegramClient $telegram): int
    {
        if (! $telegram->isConfigured()) {
            $this->error('Set TELEGRAM_BOT_TOKEN in .env first.');

            return self::FAILURE;
        }

        $base = rtrim((string) ($this->argument('url') ?? config('app.url')), '/');
        if (! str_starts_with($base, 'https://')) {
            $this->error('Telegram needs a public HTTPS URL (e.g. from a tunnel). Got: '.$base);

            return self::FAILURE;
        }

        $url = \App\Support\TelegramWebhook::url($base);
        $telegram->setWebhook($url, (string) \App\Support\TelegramWebhook::key());
        $this->info("Webhook set to {$url}");

        return self::SUCCESS;
    }
}

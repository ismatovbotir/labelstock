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
        $secret = (string) config('services.telegram.webhook_secret');
        if (! $telegram->isConfigured() || $secret === '') {
            $this->error('Set TELEGRAM_BOT_TOKEN and TELEGRAM_WEBHOOK_SECRET in .env first.');

            return self::FAILURE;
        }

        $base = rtrim((string) ($this->argument('url') ?? config('app.url')), '/');
        if (! str_starts_with($base, 'https://')) {
            $this->error('Telegram needs a public HTTPS URL (e.g. from a tunnel). Got: '.$base);

            return self::FAILURE;
        }

        $telegram->setWebhook($base.'/telegram/webhook', $secret);
        $this->info("Webhook set to {$base}/telegram/webhook");

        return self::SUCCESS;
    }
}

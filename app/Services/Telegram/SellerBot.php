<?php

declare(strict_types=1);

namespace App\Services\Telegram;

use App\Models\Seller;
use App\Models\TelegramBot;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * A seller's own Telegram bot that opens their web app (only their products). It never sends
 * notifications: those come from the LabelStock bot and say which bot the request came from.
 */
final class SellerBot
{
    /**
     * Check the token, save it encrypted, and point the bot's menu button and /start reply at the
     * seller's web app. Returns warnings (e.g. the site isn't on https yet, so Telegram can't open it).
     *
     * @return list<string>
     *
     * @throws InvalidArgumentException with a message for the seller
     */
    public function connect(Seller $seller, string $token): array
    {
        $token = trim($token);
        if (! preg_match('/^\d{5,16}:[A-Za-z0-9_-]{30,64}$/', $token)) {
            throw new InvalidArgumentException(__('This does not look like a bot token. Copy it from @BotFather: digits, a colon, then letters.'));
        }
        if ($token === config('services.telegram.bot_token')) {
            throw new InvalidArgumentException(__('This is the LabelStock bot. Create your own bot in @BotFather.'));
        }

        try {
            $me = (new TelegramClient($token))->getMe();
        } catch (RequestException) {
            throw new InvalidArgumentException(__('Telegram did not accept this token. Check it in @BotFather.'));
        }
        $username = (string) ($me['username'] ?? '');
        if (! ($me['is_bot'] ?? false) || $username === '') {
            throw new InvalidArgumentException(__('Telegram did not accept this token. Check it in @BotFather.'));
        }
        // One row per bot (its username): reconnecting the same bot keeps its audience and history.
        $bot = TelegramBot::firstOrNew(['username' => $username]);
        if ($bot->exists && ($bot->isMain() || ($bot->seller_id !== $seller->id && $bot->disconnected_at === null))) {
            throw new InvalidArgumentException(__('This bot is already connected to another company.'));
        }
        // A company has one connected bot: a new one replaces the old.
        if (($old = $seller->bot) && $old->id !== $bot->id) {
            $this->disconnect($seller);
        }

        $bot->forceFill([
            'kind' => TelegramBot::SELLER,
            'seller_id' => $seller->id,
            'telegram_id' => isset($me['id']) ? (int) $me['id'] : null,
            'token' => $token,
            'secret' => Str::random(48),
            'connected_at' => now(),
            'disconnected_at' => null,
        ])->save();
        $seller->unsetRelation('bot');

        return $this->sync($seller);
    }

    /**
     * Set the bot's webhook (for /start) and the menu button that opens the web app.
     *
     * @return list<string> warnings
     */
    public function sync(Seller $seller): array
    {
        $appUrl = route('tg.shop', $seller);
        $hookUrl = route('telegram.seller-webhook', $seller);
        if (! str_starts_with($appUrl, 'https://')) {
            return [__('The bot is saved. Telegram opens web apps only over https, so the menu button is set once the site runs on https (press “Update the bot” then).')];
        }

        $bot = $seller->bot->client();
        try {
            $bot->setWebhook($hookUrl, (string) $seller->bot->secret);
            $bot->setMenuButton(__('Catalog'), $appUrl);
            $bot->setMyCommands([['command' => 'start', 'description' => __('Open the catalog')]]);
        } catch (RequestException $e) {
            return [__('Telegram refused the update: :error', ['error' => (string) $e->response->json('description', $e->getMessage())])];
        }

        return [];
    }

    public function disconnect(Seller $seller): void
    {
        $row = $seller->bot;
        if ($row?->token) {
            $bot = $row->client();
            try {
                $bot->deleteWebhook();
                $bot->setMenuButton(null, null);
            } catch (RequestException) {
                // The token may already be revoked; forget it anyway.
            }
        }

        // The row stays (audience and history); the token is forgotten.
        $row?->forceFill(['token' => null, 'secret' => null, 'disconnected_at' => now()])->save();
        $seller->unsetRelation('bot');
    }
}

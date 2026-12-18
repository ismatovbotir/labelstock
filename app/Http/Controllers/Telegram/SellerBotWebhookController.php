<?php

declare(strict_types=1);

namespace App\Http\Controllers\Telegram;

use App\Http\Controllers\Controller;
use App\Models\Seller;
use App\Services\Telegram\TelegramAudience;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/** Updates from a seller's own bot: any message gets a button that opens the seller's web app. */
class SellerBotWebhookController extends Controller
{
    public function __invoke(Request $request, Seller $seller): Response
    {
        $bot = $seller->bot;
        $secret = (string) $bot?->secret;
        abort_if(! $seller->hasOwnBot() || $secret === '' || ! hash_equals($secret, (string) $request->header('X-Telegram-Bot-Api-Secret-Token')), 403);

        // Who uses this seller's bot: started, blocked, from which link (2026-12-18).
        if ($member = $request->input('my_chat_member')) {
            TelegramAudience::chatMember($bot, (array) $member);

            return response()->noContent(200);
        }
        $message = $request->input('message');
        if ($callback = $request->input('callback_query')) {
            TelegramAudience::message($bot, (array) data_get($callback, 'from', []));
        }
        $chatId = (string) data_get($message, 'chat.id', '');
        if ($chatId === '' || data_get($message, 'chat.type') !== 'private') {
            return response()->noContent(200);
        }

        TelegramAudience::message($bot, (array) data_get($message, 'from', []), (string) data_get($message, 'text', ''));
        $lang = substr((string) data_get($message, 'from.language_code', ''), 0, 2);
        $locale = array_key_exists($lang, config('labelstock.locales')) ? $lang : config('app.locale');

        App::setLocale($locale);
        $url = route('tg.shop', ['seller' => $seller, 'lang' => $locale]);
        $text = '👋 '.__(':company on LabelStock. Open the catalog to see what is in stock and ask for a price.', ['company' => '<b>'.e($seller->name).'</b>']);
        $markup = str_starts_with($url, 'https://')
            ? ['inline_keyboard' => [[['text' => '🛒 '.__('Open the catalog'), 'web_app' => ['url' => $url]]]]]
            : null;

        try {
            $bot->client()->sendMessage($chatId, $text, $markup);
        } catch (RequestException $e) {
            if ($e->response->status() === 403) {
                TelegramAudience::blocked($bot, $chatId);
            }
        }

        // Always 200 so Telegram doesn't redeliver the update.
        return response()->noContent(200);
    }
}

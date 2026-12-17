<?php

declare(strict_types=1);

namespace App\Http\Controllers\Telegram;

use App\Http\Controllers\Controller;
use App\Models\Seller;
use App\Services\Telegram\TelegramClient;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/** Updates from a seller's own bot: any message gets a button that opens the seller's web app. */
class SellerBotWebhookController extends Controller
{
    public function __invoke(Request $request, Seller $seller): Response
    {
        $secret = (string) $seller->tg_bot_secret;
        abort_if(! $seller->hasOwnBot() || $secret === '' || ! hash_equals($secret, (string) $request->header('X-Telegram-Bot-Api-Secret-Token')), 403);

        $message = $request->input('message');
        $chatId = (string) data_get($message, 'chat.id', '');
        if ($chatId === '' || data_get($message, 'chat.type') !== 'private') {
            return response()->noContent(200);
        }

        $lang = substr((string) data_get($message, 'from.language_code', ''), 0, 2);
        $locale = array_key_exists($lang, config('labelstock.locales')) ? $lang : config('app.locale');

        App::setLocale($locale);
        $url = route('tg.shop', ['seller' => $seller, 'lang' => $locale]);
        $text = '👋 '.__(':company on LabelStock. Open the catalog to see what is in stock and ask for a price.', ['company' => '<b>'.e($seller->name).'</b>']);
        $markup = str_starts_with($url, 'https://')
            ? ['inline_keyboard' => [[['text' => '🛒 '.__('Open the catalog'), 'web_app' => ['url' => $url]]]]]
            : null;

        try {
            (new TelegramClient($seller->tg_bot_token))->sendMessage($chatId, $text, $markup);
        } catch (RequestException) {
            // The user may have blocked the bot; nothing to do.
        }

        // Always 200 so Telegram doesn't redeliver the update.
        return response()->noContent(200);
    }
}

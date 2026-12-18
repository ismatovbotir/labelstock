<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\QuoteRequest;
use App\Services\ListingService;
use App\Enums\QuoteStatus;
use App\Models\Listing;
use App\Models\TelegramBuyer;
use App\Models\User;
use App\Support\OfferSummary;
use App\Services\Telegram\TelegramClient;
use App\Services\Telegram\TelegramLinker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Response;
use Illuminate\Support\Traits\Localizable;

/** Receives bot updates: "/start <token>" links a login, "/stop" unlinks, button presses mark quotes answered. */
class TelegramWebhookController extends Controller
{
    use Localizable;

    public function __construct(private readonly TelegramClient $telegram, private readonly TelegramLinker $linker) {}

    public function __invoke(Request $request): Response
    {
        $secret = (string) config('services.telegram.webhook_secret');
        abort_if($secret === '' || ! hash_equals($secret, (string) $request->header('X-Telegram-Bot-Api-Secret-Token')), 403);

        if ($callback = $request->input('callback_query')) {
            $this->handleCallback($callback);
        } elseif ($message = $request->input('message')) {
            $this->handleMessage($message);
        }

        // Always 200 so Telegram doesn't redeliver the update.
        return response()->noContent(200);
    }

    private function handleMessage(array $message): void
    {
        $chatId = (string) data_get($message, 'chat.id');
        $text = trim((string) data_get($message, 'text', ''));

        if ($chatId === '' || data_get($message, 'chat.type') !== 'private') {
            return;
        }

        // A shared contact: link the chat to the company with that phone (only the sender's own number).
        if ($contact = data_get($message, 'contact')) {
            $own = (string) data_get($contact, 'user_id') === (string) data_get($message, 'from.id');
            $user = $own ? $this->linker->linkByPhone((string) data_get($contact, 'phone_number'), $chatId) : null;
            if ($user && ($lang = self::chosenLanguage($chatId))) {
                $user->forceFill(['locale' => $lang])->save(); // the language picked in the bot
            }
            // No company with this phone, and the person didn't say they sell: register them as a buyer.
            if (! $user && $own && Cache::get(self::roleKey($chatId)) !== 'seller') {
                $this->registerBuyer($message, $contact);

                return;
            }
            $this->inChatLocale($chatId, $user, fn () => $this->telegram->sendMessage($chatId, $user
                ? e(__('Your phone matches :seller. Buyers’ requests and status changes will come here. /offers shows your items.', ['seller' => $user->seller->name]))."\n\n".OfferSummary::telegram($user->seller)
                : e($own ? __('No offer on LabelStock uses this phone number. Use the number you gave in the form, or open the link from your email.') : __('Please share your own phone number with the button below.')),
                ['remove_keyboard' => true]));

            return;
        }

        if ($text === '/offers') {
            $user = User::where('telegram_chat_id', $chatId)->first();
            $this->inUserLocale($user, fn () => $this->telegram->sendMessage($chatId, $user?->seller
                ? OfferSummary::telegram($user->seller)
                : e(__('Share your phone number to see your offer.')), $user?->seller ? null : self::contactKeyboard()));

            return;
        }

        // From the QR code / "Follow in the bot": pick a language, then share the phone number.
        if ($text === '/start seller' || $text === '/language') {
            $this->telegram->sendMessage($chatId, "🌐 Tilni tanlang · Choose your language\nВыберите язык · 选择语言", self::languageKeyboard());

            return;
        }

        if (preg_match('~^/start(?:\s+([A-Za-z0-9]{40}))?$~', $text, $m)) {
            $user = isset($m[1]) ? $this->linker->complete($m[1], $chatId) : null;
            if ($user) {
                $this->inUserLocale($user, fn () => $this->telegram->sendMessage($chatId, e(
                    __('Telegram connected. New quote requests for :seller will arrive here.', ['seller' => $user->seller?->name ?? 'LabelStock']))));
                // Linked from the sell page's QR: let them pick the bot's language.
                if ($user->seller?->quick_offer) {
                    $this->telegram->sendMessage($chatId, "🌐 Tilni tanlang · Choose your language\nВыберите язык · 选择语言", self::languageKeyboard());
                }

                return;
            }

            // One bot for both (2026-12-18): a linked seller gets their Stock, a registered buyer the catalog and their
            // requests, anyone new chooses: buying or selling.
            $known = User::where('telegram_chat_id', $chatId)->first();
            if ($known?->isSeller()) {
                $this->inUserLocale($known, fn () => $this->telegram->sendMessage($chatId,
                    e(__(':seller on LabelStock. Open your Stock: batches, time left, requests, add items.', ['seller' => $known->seller->name])),
                    $this->appButtons([['🏷 '.__('My Stock'), 'tg.seller'], ['🛒 '.__('Catalog'), 'tg.home']])));

                return;
            }
            if ($buyer = TelegramBuyer::where('telegram_id', (int) data_get($message, 'from.id'))->first()) {
                $this->withLocale($buyer->locale, fn () => $this->telegram->sendMessage($chatId,
                    e(__('Welcome back, :name! Pick a batch in the catalog and send a request: your phone is already filled in.', ['name' => $buyer->name])),
                    $this->appButtons([['🛒 '.__('Catalog'), 'tg.home'], ['📋 '.__('My requests'), 'tg.requests']])));

                return;
            }
            if (! $known) {
                $lang = substr((string) data_get($message, 'from.language_code', ''), 0, 2);
                $this->withLocale(array_key_exists($lang, config('labelstock.locales')) ? $lang : config('app.locale'), fn () => $this->telegram->sendMessage($chatId,
                    e(__('LabelStock: surplus labels, ribbons and equipment from verified companies in Uzbekistan.'))."\n\n".e(__('Are you buying or selling?')),
                    ['inline_keyboard' => [[['text' => '🛒 '.__('I’m buying'), 'callback_data' => 'role:buyer'], ['text' => '🏷 '.__('I’m selling'), 'callback_data' => 'role:seller']]]]));

                return;
            }
            $this->inUserLocale($known, function () use ($chatId, $message, $known) {
                $lang = substr((string) data_get($message, 'from.language_code', ''), 0, 2);
                $url = route('tg.home', array_key_exists($lang, config('labelstock.locales')) && ! $known ? ['lang' => $lang] : []);
                $text = __('LabelStock: surplus labels, ribbons and equipment from verified companies in Uzbekistan. Open the catalog, filter by size and material and request a quote.')
                    ."\n\n".__('Sellers: open the admin panel, go to Quote requests and press “Connect Telegram” to get quote requests here.');
                $this->telegram->sendMessage($chatId, e($text), str_starts_with($url, 'https://')
                    ? ['inline_keyboard' => [[['text' => '🛒 '.__('Open the catalog'), 'web_app' => ['url' => $url]]]]]
                    : null);
                if (! $known) {
                    // Someone who placed an offer on the site: the same phone number opens it here.
                    $this->telegram->sendMessage($chatId, e(__('Sold labels on LabelStock? Share your phone number: if it matches your offer, you’ll see its status here.')), self::contactKeyboard());
                } elseif ($known->seller) {
                    $this->telegram->sendMessage($chatId, OfferSummary::telegram($known->seller));
                }
            });

            return;
        }

        if ($text === '/help') {
            $user = User::where('telegram_chat_id', $chatId)->first();
            $this->inUserLocale($user, fn () => $this->telegram->sendMessage($chatId, e($user
                ? __('This chat gets new quote requests for :seller. Press “Mark as answered” after you call the buyer. /stop disconnects.', ['seller' => $user->seller?->name ?? 'LabelStock'])
                : __('Open the admin panel, go to Quote requests and press “Connect Telegram” to get a link.'))));

            return;
        }

        if ($text === '/stop' && $user = User::where('telegram_chat_id', $chatId)->first()) {
            $this->linker->unlink($user);
            $this->inUserLocale($user, fn () => $this->telegram->sendMessage($chatId, e(__('Telegram disconnected. You will not get quote requests here any more.'))));

            return;
        }

        // Anything else written in words: the AI answers from LabelStock's knowledge (2026-12-18).
        if ($text !== '' && ! str_starts_with($text, '/')) {
            $user = User::where('telegram_chat_id', $chatId)->first();
            $buyer = TelegramBuyer::where('telegram_id', (int) data_get($message, 'from.id'))->first();
            $lang = substr((string) data_get($message, 'from.language_code', ''), 0, 2);
            $locale = $user?->preferredLocale() ?? $buyer?->locale ?? self::chosenLanguage($chatId)
                ?? (array_key_exists($lang, config('labelstock.locales')) ? $lang : config('app.locale'));
            $role = $user?->isSeller() ? 'seller' : ($buyer ? 'buyer' : 'guest');
            $this->withLocale($locale, fn () => app(\App\Services\Bot\BotConversation::class)->reply($chatId, $text, $locale, $role));
        }
    }

    private function handleCallback(array $callback): void
    {
        $chatId = (string) data_get($callback, 'message.chat.id');
        $user = User::where('telegram_chat_id', $chatId)->first();

        if (preg_match('~^lang:([a-z]{2})$~', (string) data_get($callback, 'data'), $m) && array_key_exists($m[1], config('labelstock.locales'))) {
            Cache::put(self::langKey($chatId), $m[1], now()->addDays(30));
            $user?->forceFill(['locale' => $m[1]])->save();
            $this->withLocale($m[1], function () use ($callback, $chatId, $user) {
                $this->telegram->answerCallbackQuery((string) $callback['id'], '✓ '.config('labelstock.locales.'.app()->getLocale()));
                $user?->seller
                    ? $this->telegram->sendMessage($chatId, OfferSummary::telegram($user->seller))
                    : $this->telegram->sendMessage($chatId, e(__('Now share your mobile number with the button below. If it is the number you gave with your offer, you will see its status here and get buyers’ requests.')), self::contactKeyboard());
            });

            return;
        }

        if (preg_match('~^role:(buyer|seller)$~', (string) data_get($callback, 'data'), $m)) {
            Cache::put(self::roleKey($chatId), $m[1], now()->addDays(30));
            $lang = substr((string) data_get($callback, 'from.language_code', ''), 0, 2);
            $this->withLocale(self::chosenLanguage($chatId) ?? (array_key_exists($lang, config('labelstock.locales')) ? $lang : config('app.locale')), function () use ($callback, $chatId, $m) {
                $this->telegram->answerCallbackQuery((string) $callback['id']);
                if ($m[1] === 'buyer') {
                    $this->telegram->sendMessage($chatId, e(__('Share your mobile number once: sellers call you back on it, and every request then takes one tap.')), self::contactKeyboard());
                    $this->telegram->sendMessage($chatId, e(__('Or just look around first:')), $this->appButtons([['🛒 '.__('Open the catalog'), 'tg.home']]));
                } else {
                    $this->telegram->sendMessage($chatId, e(__('Already selling on LabelStock? Share your phone number: if it matches your company, your Stock opens here.')), self::contactKeyboard());
                    $sell = lroute('sell');
                    $this->telegram->sendMessage($chatId, e(__('New here? List your labels in 2 minutes, no password:')).(str_starts_with($sell, 'https://') ? '' : ' '.$sell),
                        str_starts_with($sell, 'https://') ? ['inline_keyboard' => [[['text' => '🏷 '.__('Sell labels'), 'url' => $sell]]]] : null);
                }
            });

            return;
        }

        // "quote:status:<id>:<status>" (and the older "quote:answered:<id>" from messages already sent).
        $data = (string) data_get($callback, 'data');
        if (preg_match('~^quote:(?:status:(\d+):([a-z_]+)|answered:(\d+))$~', $data, $m)
            && $user?->isSeller()
            && $quote = QuoteRequest::where('seller_id', $user->seller_id)->find((int) ($m[1] ?: $m[3]))) {
            $status = $m[1] !== '' ? QuoteStatus::tryFrom($m[2]) : QuoteStatus::InProgress;
            if ($status) {
                auth()->setUser($user);
                $quote->moveTo($status);
                $this->inUserLocale($user, function () use ($callback, $chatId, $quote, $status) {
                    $this->telegram->answerCallbackQuery((string) $callback['id'], $status->icon().' '.$status->label());
                    $this->telegram->editReplyMarkup($chatId, (int) data_get($callback, 'message.message_id'), $quote->statusButtons());
                });

                return;
            }
        }

        if (preg_match('~^listing:prolong:(\d+)$~', (string) data_get($callback, 'data'), $m)
            && $user?->isSeller()
            && $listing = Listing::where('seller_id', $user->seller_id)->find((int) $m[1])) {
            if ($listing->canBeProlonged()) {
                auth()->setUser($user);
                app(ListingService::class)->prolong($listing);
                $reply = '✅ '.__('Prolonged until :date', ['date' => $listing->active_until->format('d.m.Y')]);
            } else {
                $reply = __('This batch can no longer be prolonged.');
            }
            $this->inUserLocale($user, fn () => $this->telegram->answerCallbackQuery((string) $callback['id'], $reply));
            $this->telegram->editReplyMarkup($chatId, (int) data_get($callback, 'message.message_id'), []);

            return;
        }

        $this->telegram->answerCallbackQuery((string) data_get($callback, 'id'));
    }

    /** The user's language, else the one picked in the bot before linking. */
    private function inChatLocale(string $chatId, ?User $user, callable $fn): void
    {
        $this->withLocale($user?->preferredLocale() ?? self::chosenLanguage($chatId) ?? config('app.locale'), $fn);
    }

    private static function langKey(string $chatId): string
    {
        return 'tg:lang:'.$chatId;
    }

    private static function chosenLanguage(string $chatId): ?string
    {
        return Cache::get(self::langKey($chatId));
    }

    /** uz / en / ru / zh as buttons, each in its own language. */
    private static function languageKeyboard(): array
    {
        $flags = ['uz' => '🇺🇿', 'en' => '🇬🇧', 'ru' => '🇷🇺', 'zh' => '🇨🇳'];
        $buttons = collect(config('labelstock.locales'))
            ->map(fn ($name, $code) => ['text' => ($flags[$code] ?? '').' '.$name, 'callback_data' => 'lang:'.$code])->values();

        return ['inline_keyboard' => $buttons->chunk(2)->map(fn ($row) => $row->values()->all())->values()->all()];
    }

    private function inUserLocale(?User $user, callable $fn): void
    {
        $this->withLocale($user?->preferredLocale() ?? config('app.locale'), $fn);
    }

    private static function roleKey(string $chatId): string
    {
        return 'tg:role:'.$chatId;
    }

    /** A buyer shared their own number: register (or update) them and open the catalog. */
    private function registerBuyer(array $message, array $contact): void
    {
        $chatId = (string) data_get($message, 'chat.id');
        $lang = self::chosenLanguage($chatId) ?? substr((string) data_get($message, 'from.language_code', ''), 0, 2);
        $lang = array_key_exists($lang, config('labelstock.locales')) ? $lang : config('app.locale');
        $buyer = TelegramBuyer::updateOrCreate(['telegram_id' => (int) data_get($message, 'from.id')], [
            'username' => data_get($message, 'from.username'),
            'name' => mb_substr(trim(data_get($contact, 'first_name', '').' '.data_get($contact, 'last_name', '')) ?: 'Telegram', 0, 100),
            'phone' => '+'.ltrim(preg_replace('/[^0-9]/', '', (string) data_get($contact, 'phone_number')), '+'),
            'locale' => $lang,
        ]);
        $this->withLocale($lang, function () use ($chatId, $buyer) {
            $this->telegram->sendMessage($chatId, e(__('✅ You are registered, :name. Your phone :phone goes with every request.', ['name' => $buyer->name, 'phone' => $buyer->phone])), ['remove_keyboard' => true]);
            $this->telegram->sendMessage($chatId, e(__('Pick a batch in the catalog and press “Send a request”. Status changes come here.')),
                $this->appButtons([['🛒 '.__('Open the catalog'), 'tg.home'], ['📋 '.__('My requests'), 'tg.requests']]));
        });
    }

    /**
     * Buttons that open web app pages, one per row. Telegram needs https, so locally (http) no buttons are sent.
     *
     * @param  list<array{0: string, 1: string}>  $buttons  [text, route name]
     */
    private function appButtons(array $buttons): ?array
    {
        $rows = [];
        foreach ($buttons as [$text, $route]) {
            $url = route($route);
            if (! str_starts_with($url, 'https://')) {
                return null;
            }
            $rows[] = [['text' => $text, 'web_app' => ['url' => $url]]];
        }

        return ['inline_keyboard' => $rows];
    }

    /** A one-tap button that sends the user's own phone number. */
    private static function contactKeyboard(): array
    {
        return ['keyboard' => [[['text' => '📱 '.__('Share my phone number'), 'request_contact' => true]]], 'resize_keyboard' => true, 'one_time_keyboard' => true];
    }
}

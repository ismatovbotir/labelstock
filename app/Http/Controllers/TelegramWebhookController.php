<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\QuoteRequest;
use App\Services\ListingService;
use App\Enums\QuoteStatus;
use App\Models\Listing;
use App\Models\TelegramBot;
use App\Models\TelegramUser;
use App\Services\Telegram\TelegramAudience;
use App\Models\User;
use App\Support\OfferSummary;
use App\Services\Telegram\TelegramClient;
use App\Services\Telegram\TelegramLinker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Response;
use Illuminate\Support\Traits\Localizable;

/** Receives bot updates: a shared phone links a seller, "/stop" unlinks, button presses mark quotes answered. */
class TelegramWebhookController extends Controller
{
    use Localizable;

    public function __construct(private readonly TelegramClient $telegram, private readonly TelegramLinker $linker) {}

    public function __invoke(Request $request): Response
    {
        abort_unless(\App\Support\TelegramWebhook::valid($request->route('key'), $request->header('X-Telegram-Bot-Api-Secret-Token')), 403);

        // Who uses the bot (2026-12-18): analytics, and messages only to people who started it.
        $bot = TelegramBot::main();
        if ($member = $request->input('my_chat_member')) {
            TelegramAudience::chatMember($bot, (array) $member);
        } elseif ($callback = $request->input('callback_query')) {
            TelegramAudience::message($bot, (array) data_get($callback, 'from', []));
            $this->handleCallback($callback);
        } elseif ($message = $request->input('message')) {
            if (data_get($message, 'chat.type', 'private') === 'private') {
                TelegramAudience::message($bot, (array) data_get($message, 'from', []), (string) data_get($message, 'text', ''));
            }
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

        // Support chat (2026-12-18): an admin's Reply to a forwarded message goes to that person; the person's Reply to an
        // admin's answer goes back to the admins (text too, not to the AI).
        if ($replyTo = data_get($message, 'reply_to_message.message_id')) {
            if (self::isAdmin($message, User::where('telegram_chat_id', $chatId)->first())
                && $userChat = Cache::get(self::relayKey($chatId, (int) $replyTo))) {
                $this->replyFromAdmin($message, $chatId, (string) $userChat);

                return;
            }
            if (Cache::get(self::answerKey($chatId, (int) $replyTo))) {
                $this->forwardToAdmins($message, $chatId, thank: false);

                return;
            }
        }

        // A shared contact: link the chat to the company with that phone (only the sender's own number).
        if ($contact = data_get($message, 'contact')) {
            $own = (string) data_get($contact, 'user_id') === (string) data_get($message, 'from.id');
            $user = $own ? $this->linker->linkByPhone((string) data_get($contact, 'phone_number'), $chatId) : null;
            if ($user && ($lang = self::chosenLanguage($chatId))) {
                $user->forceFill(['locale' => $lang])->save(); // the language picked in the bot
            }
            // No company with this phone: register them as a buyer (a "Sell labels" button comes with it).
            if (! $user && $own) {
                $this->registerBuyer($message, $contact);

                return;
            }
            $this->inChatLocale($chatId, $user, fn () => $this->telegram->sendMessage($chatId, $user
                ? e(__('Your phone matches :seller. Buyers’ requests and status changes will come here. /offers shows your items.', ['seller' => $user->seller->name]))."\n\n".OfferSummary::telegram($user->seller)
                : e($own ? __('No offer on LabelStock uses this phone number. Use the number you gave in the form, or open the link from your email.') : __('Please share your own phone number with the button below.')),
                ['remove_keyboard' => true]));

            return;
        }

        // Not text (photo, file, voice, video, sticker, location…): forward it to the admins (2026-12-18).
        if ($text === '' && ! data_get($message, 'contact')) {
            $this->forwardToAdmins($message, $chatId);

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

        if ($text === '/start' || str_starts_with($text, '/start ')) {
            // One bot for both (2026-12-18): a linked seller gets their Stock, a registered buyer the catalog and their
            // requests, anyone new chooses: buying or selling.
            $known = User::where('telegram_chat_id', $chatId)->first();
            // An admin (TELEGRAM_ADMIN_IDS or a linked super admin) is recognised by their Telegram id, not asked to register.
            if (self::isAdmin($message, $known)) {
                $admin = str_starts_with(route('admin.dashboard'), 'https://') ? route('admin.dashboard') : null; // buttons need https
                $this->withLocale($known?->preferredLocale() ?? self::chosenLanguage($chatId) ?? config('app.locale'), fn () => $this->telegram->sendMessage($chatId,
                    e(__('👋 You are a LabelStock admin. Alerts come to this chat, and photos, files and voice messages people send to the bot are forwarded here.')),
                    $admin ? ['inline_keyboard' => [[['text' => '⚙️ '.__('Admin panel'), 'url' => $admin]], [['text' => '🛒 '.__('Catalog'), 'web_app' => ['url' => route('tg.home')]]]]] : null));

                return;
            }
            if ($known?->isSeller()) {
                $this->inUserLocale($known, fn () => $this->telegram->sendMessage($chatId,
                    e(__(':seller on LabelStock. Open your Stock: batches, time left, requests, add items.', ['seller' => $known->seller->name])),
                    $this->appButtons([['🏷 '.__('My Stock'), 'tg.seller'], ['🛒 '.__('Catalog'), 'tg.home']])));

                return;
            }
            if ($buyer = TelegramUser::buyers()->where('telegram_id', (int) data_get($message, 'from.id'))->first()) {
                $this->withLocale($buyer->locale, fn () => $this->telegram->sendMessage($chatId,
                    e(__('Welcome back, :name! Pick a batch in the catalog and send a request: your phone is already filled in.', ['name' => $buyer->name])),
                    $this->appButtons([['🛒 '.__('Catalog'), 'tg.home'], ['📋 '.__('My requests'), 'tg.requests']])));

                return;
            }
            // Someone new (2026-12-18): 1) language, 2) mobile number → a seller when it is a company's number, else a buyer.
            if (! $known) {
                $this->telegram->sendMessage($chatId, "🌐 Tilni tanlang · Choose your language\nВыберите язык · 选择语言", self::languageKeyboard());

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
            $buyer = TelegramUser::buyers()->where('telegram_id', (int) data_get($message, 'from.id'))->first();
            $lang = substr((string) data_get($message, 'from.language_code', ''), 0, 2);
            $locale = $user?->preferredLocale() ?? $buyer?->locale ?? self::chosenLanguage($chatId)
                ?? (array_key_exists($lang, config('labelstock.locales')) ? $lang : config('app.locale'));
            $locale = \App\Support\TextLanguage::detect($text) ?? $locale; // answer in the language they typed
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
                    : $this->telegram->sendMessage($chatId, e(__('LabelStock: surplus labels, ribbons and equipment from verified companies in Uzbekistan.'))."\n\n"
                        .e(__('To register, share your mobile number with the button below. If it is your company’s number on LabelStock, your Stock and buyers’ requests open here; otherwise you are registered as a buyer.')), self::contactKeyboard());
            });

            return;
        }

        // Older "I'm buying / I'm selling" buttons: start again with the language.
        if (preg_match('~^role:(buyer|seller)$~', (string) data_get($callback, 'data'))) {
            $this->telegram->answerCallbackQuery((string) $callback['id']);
            $this->telegram->sendMessage($chatId, "🌐 Tilni tanlang · Choose your language\nВыберите язык · 选择语言", self::languageKeyboard());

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

        // "Confirm" under a new seller alert (admins only): verifies the company, the message shows who did it.
        if (preg_match('~^seller:verify:(\d+):(keep|yes|no)$~', $data, $m)) {
            $this->verifySeller($callback, $chatId, $user, (int) $m[1], $m[2]);

            return;
        }

        // "Box labels PDF" under an approval message: queued, made on the server, sent here within a minute or two.
        if (preg_match('~^boxpdf:(\d+)$~', $data, $m) && $user?->isSeller()
            && $listing = Listing::where('seller_id', $user->seller_id)->find((int) $m[1])) {
            $this->inUserLocale($user, function () use ($callback, $chatId, $listing) {
                if (! \App\Support\BoxLabels::applies($listing)) {
                    $this->telegram->answerCallbackQuery((string) $callback['id'], __('Box labels are for labels, thermal paper and ribbons.'));

                    return;
                }
                // One press at a time per batch and chat (a second press while it is being made does nothing).
                if (Cache::add('tg:boxpdf:'.$listing->id.':'.$chatId, 1, now()->addMinutes(3))) {
                    \App\Jobs\MakeBoxLabelsPdf::start($listing, $chatId, app()->getLocale());
                }
                $this->telegram->answerCallbackQuery((string) $callback['id'], '⏳ '.__('Making the PDF: it comes here within a minute or two.'));
            });

            return;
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

    private function verifySeller(array $callback, string $chatId, ?User $user, int $sellerId, string $vat): void
    {
        $this->inChatLocale($chatId, $user, function () use ($callback, $chatId, $user, $sellerId, $vat) {
            $seller = \App\Models\Seller::find($sellerId);
            if (! self::isAdmin($callback, $user) || ! $seller) {
                $this->telegram->answerCallbackQuery((string) $callback['id'], ! $seller ? __('This company no longer exists.') : __('Only LabelStock admins can do this.'));

                return;
            }
            $admin = $user?->role === \App\Enums\Role::SuperAdmin ? $user : null;
            $actor = $admin?->name ?? trim(data_get($callback, 'from.first_name', '').' '.data_get($callback, 'from.last_name', '')) ?: 'Telegram admin';
            if ($admin) {
                auth()->setUser($admin); // the admin who confirmed isn't told about it again
            }
            $done = $seller->verifyByAdmin($admin, $actor, $vat === 'keep' ? null : $vat === 'yes', 'Telegram: '.$actor);

            $this->telegram->answerCallbackQuery((string) $callback['id'], $done ? '✅ '.__(':seller verified.', ['seller' => $seller->name]) : __('Already verified'));
            $messageId = (int) data_get($callback, 'message.message_id');
            $text = '🏢 '.e(__('New seller waiting for verification: :seller', ['seller' => $seller->name]))."\n\n".\App\Support\SellerCard::telegram($seller->fresh())
                .($done ? "\n\n".e(__('Confirmed by :name', ['name' => $actor])) : '');
            try {
                $this->telegram->editMessageText($chatId, $messageId, $text);
            } catch (\Throwable) {
                $this->telegram->editReplyMarkup($chatId, $messageId, []);
            }
        });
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


    /** A buyer shared their own number: register (or update) them and open the catalog. */
    private function registerBuyer(array $message, array $contact): void
    {
        $chatId = (string) data_get($message, 'chat.id');
        $lang = self::chosenLanguage($chatId) ?? substr((string) data_get($message, 'from.language_code', ''), 0, 2);
        $lang = array_key_exists($lang, config('labelstock.locales')) ? $lang : config('app.locale');
        $buyer = TelegramUser::updateOrCreate(['telegram_id' => (int) data_get($message, 'from.id')], [
            'username' => data_get($message, 'from.username'),
            'registered_at' => now(),
            'name' => mb_substr(trim(data_get($contact, 'first_name', '').' '.data_get($contact, 'last_name', '')) ?: 'Telegram', 0, 100),
            'phone' => '+'.ltrim(preg_replace('/[^0-9]/', '', (string) data_get($contact, 'phone_number')), '+'),
            'locale' => $lang,
        ]);
        $this->withLocale($lang, function () use ($chatId, $buyer) {
            $this->telegram->sendMessage($chatId, e(__('✅ You are registered, :name. Your phone :phone goes with every request.', ['name' => $buyer->name, 'phone' => $buyer->phone])), ['remove_keyboard' => true]);
            $this->telegram->sendMessage($chatId, e(__('Pick a batch in the catalog and press “Send a request”. Status changes come here.')),
                $this->appButtons([['🛒 '.__('Open the catalog'), 'tg.home'], ['📋 '.__('My requests'), 'tg.requests']]));
            // Came to sell? The quick form needs no password; once its phone matches, the Stock opens here.
            $sell = lroute('sell');
            $this->telegram->sendMessage($chatId, e(__('Want to sell your labels? List them in 2 minutes, no password:')).(str_starts_with($sell, 'https://') ? '' : ' '.$sell),
                str_starts_with($sell, 'https://') ? ['inline_keyboard' => [[['text' => '🏷 '.__('Sell labels'), 'url' => $sell]]]] : null);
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

    /** Admins = TELEGRAM_ADMIN_IDS plus any super admin login linked to this chat. */
    private static function isAdmin(array $message, ?User $known): bool
    {
        return \App\Services\AdminAlerts::envIds()->contains((string) data_get($message, 'from.id'))
            || $known?->role === \App\Enums\Role::SuperAdmin;
    }

    /** Forward a non-text message to every admin with a line saying who sent it; tell the sender it was passed on. */
    private function forwardToAdmins(array $message, string $chatId, bool $thank = true): void
    {
        $known = User::where('telegram_chat_id', $chatId)->first();
        if (self::isAdmin($message, $known)) {
            return; // an admin's own photo or file stays with them
        }
        $from = (array) data_get($message, 'from', []);
        $person = TelegramUser::where('telegram_id', (int) ($from['id'] ?? 0))->first();
        $who = $known?->seller?->name ?? $person?->displayName() ?? trim(($from['first_name'] ?? '').' '.($from['last_name'] ?? ''));
        $kind = collect(['photo', 'document', 'voice', 'audio', 'video', 'video_note', 'sticker', 'animation', 'location', 'venue', 'poll'])
            ->first(fn ($k) => data_get($message, $k) !== null) ?? 'message';
        $head = '📨 '.e($who ?: '?').(isset($from['username']) ? ' @'.e($from['username']) : '')
            .' · <code>'.e((string) ($from['id'] ?? $chatId)).'</code>'.($known?->seller ? ' · '.e(__('seller')) : ($person?->isBuyer() ? ' · '.e(__('buyer')) : ''))
            .' · '.e($kind).($person?->phone ? ' · '.e($person->phone) : '');

        foreach (\App\Services\AdminAlerts::envIds() as $adminChat) {
            try {
                // Both the "who" line and the forwarded message can be replied to: remember whose they are.
                foreach ([$this->telegram->sendMessage($adminChat, $head."\n<i>".e(__('Reply to this message to answer them.')).'</i>'),
                    $this->telegram->forwardMessage($adminChat, $chatId, (int) data_get($message, 'message_id'))] as $sent) {
                    if (isset($sent['message_id'])) {
                        Cache::put(self::relayKey($adminChat, (int) $sent['message_id']), $chatId, now()->addDays(30));
                    }
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }
        if (! $thank) {
            return;
        }
        $lang = substr((string) ($from['language_code'] ?? ''), 0, 2);
        $this->withLocale($known?->preferredLocale() ?? $person?->locale ?? self::chosenLanguage($chatId)
            ?? (array_key_exists($lang, config('labelstock.locales')) ? $lang : config('app.locale')),
            fn () => $this->telegram->sendMessage($chatId, e(__('Thank you! We passed it to the LabelStock team; they will answer here. For questions you can also just write text.'))));
    }


    /** An admin answered a forwarded message: send the answer (text, photo, file, voice…) to that person. */
    private function replyFromAdmin(array $message, string $adminChat, string $userChat): void
    {
        $person = TelegramUser::where('telegram_id', (int) $userChat)->first();
        $seller = User::where('telegram_chat_id', $userChat)->first();
        $locale = $seller?->preferredLocale() ?? $person?->locale ?? self::chosenLanguage($userChat) ?? config('app.locale');
        try {
            $text = (string) data_get($message, 'text', '');
            $sent = $this->withLocale($locale, fn () => $text !== ''
                ? $this->telegram->sendMessage($userChat, '💬 <b>'.e(__('LabelStock team')).':</b>'."\n".e($text))
                : $this->telegram->copyMessage($userChat, $adminChat, (int) data_get($message, 'message_id')));
            if (isset($sent['message_id'])) {
                Cache::put(self::answerKey($userChat, (int) $sent['message_id']), true, now()->addDays(30));
            }
            if ($text !== '') {
                $this->withLocale($locale, fn () => $this->telegram->sendMessage($userChat, '<i>'.e(__('Reply to this message to write back to the team.')).'</i>'));
            }
            $this->telegram->sendMessage($adminChat, '✓ '.e(__('Sent to :name.', ['name' => $seller?->seller?->name ?? $person?->displayName() ?? $userChat])));
        } catch (\Illuminate\Http\Client\RequestException $e) {
            $this->telegram->sendMessage($adminChat, '⚠ '.e(__('Not delivered: :error', ['error' => (string) $e->response->json('description', $e->getMessage())])));
        }
    }

    private static function relayKey(string $adminChat, int $messageId): string
    {
        return "tg:relay:{$adminChat}:{$messageId}";
    }

    private static function answerKey(string $userChat, int $messageId): string
    {
        return "tg:answer:{$userChat}:{$messageId}";
    }

}

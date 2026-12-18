<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Super;

use App\Contracts\CatalogTranslator;
use App\Enums\Role;
use App\Livewire\Concerns\TranslatesWithClaude;
use App\Models\Seller;
use App\Models\User;
use App\Notifications\TelegramAnnouncement;
use App\Services\Telegram\BotProfile;
use App\Services\Telegram\TelegramClient;
use App\Services\Telegram\TelegramLinker;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Notification;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Super admin: Telegram bot status, webhook, public texts, linked users and announcements. */
#[Layout('components.layouts.admin')]
class TelegramBot extends Component
{
    use TranslatesWithClaude;

    /** getMe result, loaded after the page renders (wire:init). */
    public ?array $bot = null;

    public ?array $webhook = null;

    public bool $loaded = false;

    public string $webhookUrl = '';

    /** @var array<string, string> */
    public array $description = [];

    /** @var array<string, string> */
    public array $shortDescription = [];

    public string $audience = 'paid';

    public string $announcement = '';


    public ?string $notice = null;

    public ?string $translateNotice = null;

    public function mount(BotProfile $profile): void
    {
        $this->authorize('manage-catalog');
        $texts = $profile->texts();
        $this->description = $texts['description'];
        $this->shortDescription = $texts['short_description'];
        $this->webhookUrl = rtrim((string) config('app.url'), '/');
    }

    /** Ask Telegram for the bot and webhook status. */
    public function loadStatus(TelegramClient $telegram): void
    {
        $this->loaded = true;
        $this->resetErrorBag('telegram');
        if (! $telegram->isConfigured()) {
            return;
        }

        $this->callTelegram(function () use ($telegram) {
            $this->bot = $telegram->getMe();
            $this->webhook = $telegram->getWebhookInfo();
        });
    }

    public function setWebhook(TelegramClient $telegram): void
    {
        $this->validate(['webhookUrl' => ['required', 'url', 'starts_with:https://']], [
            'webhookUrl.starts_with' => __('Telegram needs a public HTTPS address.'),
        ]);
        $url = \App\Support\TelegramWebhook::url($this->webhookUrl);
        if ($url === null) {
            $this->addError('webhookUrl', __('Set TELEGRAM_BOT_TOKEN in .env first.'));

            return;
        }
        $appUrl = rtrim($this->webhookUrl, '/').'/tg';
        if ($this->callTelegram(function () use ($telegram, $url, $appUrl) {
            $telegram->setWebhook($url, (string) \App\Support\TelegramWebhook::key());
            $telegram->setMenuButton(__('Catalog'), $appUrl); // the button next to the message field opens the web app
        })) {
            $this->notice = __('Webhook set: :url', ['url' => $url]).' '.__('The menu button opens the catalog: :url', ['url' => $appUrl]);
            $this->loadStatus($telegram);
        }
    }

    public function deleteWebhook(TelegramClient $telegram): void
    {
        if ($this->callTelegram(fn () => $telegram->deleteWebhook())) {
            $this->notice = __('Webhook removed. The bot no longer receives messages.');
            $this->loadStatus($telegram);
        }
    }

    public function translate(CatalogTranslator $translator): void
    {
        $filled = $this->fillMissingTranslations($translator, [
            'description' => ['values' => $this->description, 'context' => 'Telegram bot description shown on the empty chat screen (max 512 chars)'],
            'short' => ['values' => $this->shortDescription, 'context' => 'Telegram bot short description on its profile (max 120 chars)'],
        ]);
        $this->description = $filled['description'];
        $this->shortDescription = $filled['short'];
    }

    public function saveProfile(BotProfile $profile, TelegramClient $telegram): void
    {
        $rules = [];
        foreach (array_keys(config('labelstock.locales')) as $locale) {
            $rules["description.{$locale}"] = ['nullable', 'string', 'max:512'];
            $rules["shortDescription.{$locale}"] = ['nullable', 'string', 'max:120'];
        }
        $this->validate($rules);

        $profile->save($this->description, $this->shortDescription);

        if (! $telegram->isConfigured()) {
            $this->notice = __('Saved. Telegram will get the texts once the bot token is set.');

            return;
        }

        if ($this->callTelegram(fn () => $profile->publish())) {
            $this->notice = __('Saved and sent to Telegram: description, short description and command menu in every language.');
        }
    }

    /** Test message to the admin ids from .env (TELEGRAM_ADMIN_IDS); each must have pressed Start in the bot once. */
    public function sendTest(): void
    {
        $ids = (array) config('services.telegram.admin_ids');
        abort_if($ids === [], 422);

        foreach ($ids as $id) {
            Notification::route('telegram', (string) $id)->notifyNow(new TelegramAnnouncement(__('Test message from the admin panel. The bot works.')));
        }
        $this->notice = __('Test message sent to the admin Telegram ids.');
    }

    public function disconnect(int $userId, TelegramLinker $linker): void
    {
        $linker->unlink(User::findOrFail($userId));
        $this->notice = __('Disconnected.');
    }

    public function sendAnnouncement(): void
    {
        $this->validate([
            'announcement' => ['required', 'string', 'max:3500'],
            'audience' => ['required', 'in:paid,sellers,buyers,all'],
        ]);

        $recipients = $this->audienceQuery()->get();
        Notification::send($recipients, new TelegramAnnouncement(trim($this->announcement)));

        $this->notice = trans_choice('Announcement queued for :count person.|Announcement queued for :count people.', $recipients->count(), ['count' => $recipients->count()]);
        $this->announcement = '';
    }

    /**
     * Who the announcement goes to: sellers (linked logins) or, for buyers / everyone, the people who started the
     * LabelStock bot and haven't blocked it (a bot can't write to anyone else).
     */
    private function audienceQuery(): Builder
    {
        if (in_array($this->audience, ['buyers', 'all'], true)) {
            return \App\Models\TelegramUser::query()
                ->whereHas('bots', fn ($q) => $q->where('telegram_bots.id', \App\Models\TelegramBot::main()->id)
                    ->whereNotNull('telegram_bot_users.started_at')->whereNull('telegram_bot_users.blocked_at'))
                ->when($this->audience === 'buyers', fn ($q) => $q->buyers());
        }

        return User::query()
            ->whereNotNull('telegram_chat_id')
            ->when($this->audience !== 'all', fn (Builder $q) => $q->where('role', Role::Seller->value))
            ->when($this->audience === 'paid', fn (Builder $q) => $q->whereHas('seller', fn (Builder $s) => $s->visibleOnStorefront()));
    }

    /** Run a Telegram call; show its error on the page instead of failing. */
    private function callTelegram(callable $call): bool
    {
        try {
            $call();

            return true;
        } catch (RequestException $e) {
            $this->addError('telegram', __('Telegram error: :message', ['message' => $e->response->json('description') ?? $e->response->status()]));
        } catch (ConnectionException) {
            $this->addError('telegram', __('Could not reach Telegram. Check the internet connection.'));
        }

        return false;
    }

    public function render(): View
    {
        return view('livewire.admin.super.telegram-bot', [
            'configured' => filled(config('services.telegram.bot_token')),
            'usernameSet' => filled(config('services.telegram.bot_username')),
            'webhookPath' => \App\Support\TelegramWebhook::path(),
            'me' => auth()->user()->fresh(),
            'linked' => User::whereNotNull('telegram_chat_id')->with('seller')->latest('telegram_linked_at')->get(),
            'sellersWithout' => Seller::visibleOnStorefront()
                ->whereDoesntHave('users', fn (Builder $q) => $q->whereNotNull('telegram_chat_id'))
                ->orderBy('name')->pluck('name'),
            'audienceCount' => $this->audienceQuery()->count(),
            // Every bot with its audience: the LabelStock bot first, then sellers' bots (connected ones first).
            'bots' => \App\Models\TelegramBot::query()->with('seller')
                ->orderByRaw("case when kind = 'main' then 0 else 1 end")->orderByRaw('disconnected_at is not null')->orderBy('id')
                ->get()->map(fn ($b) => ['bot' => $b, 'stats' => \App\Support\BotStats::forBot($b), 'sources' => \App\Support\BotStats::sources($b)]),
            'commands' => app(BotProfile::class)->commands(app()->getLocale()),
        ])->title(__('Telegram bot'));
    }
}

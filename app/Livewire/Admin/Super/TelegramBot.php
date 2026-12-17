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

    public ?string $telegramLink = null;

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
        if (blank(config('services.telegram.webhook_secret'))) {
            $this->addError('webhookUrl', __('Set TELEGRAM_WEBHOOK_SECRET in .env first.'));

            return;
        }

        $url = rtrim($this->webhookUrl, '/').'/telegram/webhook';
        $appUrl = rtrim($this->webhookUrl, '/').'/tg';
        if ($this->callTelegram(function () use ($telegram, $url, $appUrl) {
            $telegram->setWebhook($url, (string) config('services.telegram.webhook_secret'));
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

    public function connectTelegram(TelegramLinker $linker): void
    {
        $this->telegramLink = $linker->linkUrl(auth()->user());
    }

    public function sendTest(): void
    {
        $me = auth()->user()->fresh();
        abort_unless($me->hasTelegram(), 422);

        Notification::sendNow($me, new TelegramAnnouncement(__('Test message from the admin panel. The bot works.')));
        $this->notice = __('Test message sent to your Telegram.');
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
            'audience' => ['required', 'in:paid,sellers,all'],
        ]);

        $recipients = $this->audienceQuery()->get();
        Notification::send($recipients, new TelegramAnnouncement(trim($this->announcement)));

        $this->notice = trans_choice('Announcement queued for :count person.|Announcement queued for :count people.', $recipients->count(), ['count' => $recipients->count()]);
        $this->announcement = '';
    }

    /** Linked users the announcement goes to. */
    private function audienceQuery(): Builder
    {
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
            'secretSet' => filled(config('services.telegram.webhook_secret')),
            'me' => auth()->user()->fresh(),
            'linked' => User::whereNotNull('telegram_chat_id')->with('seller')->latest('telegram_linked_at')->get(),
            'sellersWithout' => Seller::visibleOnStorefront()
                ->whereDoesntHave('users', fn (Builder $q) => $q->whereNotNull('telegram_chat_id'))
                ->orderBy('name')->pluck('name'),
            'audienceCount' => $this->audienceQuery()->count(),
            'commands' => app(BotProfile::class)->commands(app()->getLocale()),
        ])->title(__('Telegram bot'));
    }
}

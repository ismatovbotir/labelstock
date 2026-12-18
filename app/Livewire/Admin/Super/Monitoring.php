<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Super;

use App\Models\TelegramBot;
use App\Models\TelegramMessage;
use App\Models\TelegramUser;
use App\Support\Monitor;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Tools → Monitoring (2026-12-18): is cron running, the scheduled tasks and their last result, the queue (waiting,
 * delayed, failed with retry / delete) and every message the bots sent (sent / failed / blocked). Refreshes itself.
 */
#[Layout('components.layouts.admin')]
class Monitoring extends Component
{
    use WithPagination;

    #[Url]
    public string $tab = 'overview';

    #[Url]
    public string $status = '';

    #[Url]
    public string $bot = '';

    #[Url]
    public string $q = '';

    public ?string $notice = null;

    public function updating(string $name): void
    {
        if (in_array($name, ['status', 'bot', 'q', 'tab'], true)) {
            $this->resetPage();
        }
    }

    public function retry(string $uuid): void
    {
        Artisan::call('queue:retry', ['id' => [$uuid]]);
        $this->notice = __('Sent back to the queue. It goes out within a minute.');
    }

    public function retryAll(): void
    {
        Artisan::call('queue:retry', ['id' => ['all']]);
        $this->notice = __('All failed jobs are back in the queue.');
    }

    public function forget(string $uuid): void
    {
        Artisan::call('queue:forget', ['id' => $uuid]);
        $this->notice = __('Deleted.');
    }

    public function render(): View
    {
        $today = TelegramMessage::where('created_at', '>=', today());
        $cron = Monitor::lastCron();

        $data = [
            'cron' => $cron,
            'cronOk' => $cron !== null && $cron->gt(now()->subMinutes(3)),
            'queue' => Monitor::queue(),
            'messages' => [
                'sent' => (clone $today)->where('status', 'sent')->count(),
                'failed' => (clone $today)->where('status', 'failed')->count(),
                'blocked' => (clone $today)->where('status', 'blocked')->count(),
            ],
            'tasks' => $this->tab === 'overview' ? Monitor::tasks() : [],
            'jobs' => collect(), 'failed' => collect(), 'log' => null, 'bots' => collect(), 'people' => collect(),
        ];

        if ($this->tab === 'queue') {
            $data['jobs'] = DB::table('jobs')->orderBy('available_at')->limit(100)->get();
            $data['failed'] = DB::table('failed_jobs')->latest('failed_at')->limit(100)->get();
        }
        if ($this->tab === 'messages') {
            $data['log'] = TelegramMessage::query()->with('bot')
                ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
                ->when($this->bot !== '', fn ($q) => $q->where('telegram_bot_id', (int) $this->bot))
                ->when(trim($this->q) !== '', fn ($q) => $q->where(fn ($w) => $w->where('chat_id', trim($this->q))->orWhere('text', 'like', '%'.trim($this->q).'%')))
                ->latest('id')->paginate(50);
            $data['bots'] = TelegramBot::orderBy('id')->get();
            // Who each chat is (a private chat id = the Telegram user id).
            $data['people'] = TelegramUser::whereIn('telegram_id', $data['log']->pluck('chat_id')->filter(fn ($c) => ctype_digit((string) $c))->map(fn ($c) => (int) $c))
                ->get()->keyBy('telegram_id');
        }

        return view('livewire.admin.super.monitoring', $data)->title(__('Monitoring'));
    }
}

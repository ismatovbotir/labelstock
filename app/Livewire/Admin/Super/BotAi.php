<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Super;

use App\Models\BotQuestion;
use App\Models\Setting;
use App\Services\Bot\BotConversation;
use App\Support\BotKnowledge;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Tools → Bot AI (2026-12-18): switch the bot's AI answers on/off, teach it with notes, see every question and answer,
 * what it searched and what it cost. Questions it couldn't answer are what to add to the notes next.
 */
#[Layout('components.layouts.admin')]
class BotAi extends Component
{
    use WithPagination;

    public bool $enabled = true;

    public string $notes = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $q = '';

    public ?string $notice = null;

    public bool $showKnowledge = false;

    public function mount(): void
    {
        $this->enabled = (bool) Setting::get(BotConversation::ENABLED_KEY, true);
        $this->notes = (string) Setting::get(BotKnowledge::NOTES_KEY, '');
    }

    public function updatedEnabled(): void
    {
        Setting::put(BotConversation::ENABLED_KEY, $this->enabled);
        $this->notice = $this->enabled ? __('AI answers are on.') : __('AI answers are off.');
    }

    public function saveNotes(): void
    {
        $this->validate(['notes' => ['nullable', 'string', 'max:20000']]);
        Setting::put(BotKnowledge::NOTES_KEY, trim($this->notes));
        BotKnowledge::forget();
        $this->notice = __('Saved. The bot uses the new notes from the next question.');
    }

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function updatingQ(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $today = BotQuestion::where('created_at', '>=', today());
        $model = (string) config('labelstock.ai.model');
        $price = config('labelstock.ai.prices.'.$model, ['in' => 0.10, 'out' => 0.50, 'cached' => 0.01]); // $ per 1M tokens
        $month = BotQuestion::where('created_at', '>=', now()->startOfMonth())
            ->selectRaw('count(*) as n, sum(input_tokens) as i, sum(output_tokens) as o, sum(cached_tokens) as c')->first();
        $cost = ((int) $month->i * $price['in'] + (int) $month->c * $price['cached'] + (int) $month->o * $price['out']) / 1_000_000;

        $questions = BotQuestion::query()
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->when(trim($this->q) !== '', fn ($q) => $q->where(fn ($w) => $w->where('question', 'like', '%'.trim($this->q).'%')->orWhere('answer', 'like', '%'.trim($this->q).'%')))
            ->latest()->paginate(30);

        return view('livewire.admin.super.bot-ai', [
            'questions' => $questions,
            'model' => $model,
            'stats' => [
                'today' => (clone $today)->count(),
                'chats' => (clone $today)->distinct('chat_id')->count('chat_id'),
                'failed' => (clone $today)->whereIn('status', ['failed', 'limited'])->count(),
                'month' => (int) $month->n,
                'cost' => $cost,
            ],
            'knowledge' => $this->showKnowledge ? BotKnowledge::text() : null,
            'knowledgeSize' => mb_strlen(BotKnowledge::text()),
        ])->title(__('Bot AI'));
    }
}

<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\QuoteRequest;
use App\Notifications\LeadFollowUp;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

/**
 * Runs hourly: every N days (default 5) since the lead's last change or last follow-up, asks the
 * seller in Telegram for a status update, until the lead is agreed or cancelled.
 */
class LeadFollowUps extends Command
{
    protected $signature = 'leads:follow-up';

    protected $description = 'Ask sellers in Telegram for a status update on open leads';

    public function handle(): int
    {
        $due = now()->subDays((int) config('labelstock.leads.follow_up_days', 5));
        $sent = 0;

        QuoteRequest::query()->open()->with(['listing', 'seller.users'])
            ->whereRaw('coalesce(followed_up_at, status_changed_at, created_at) <= ?', [$due])
            ->chunkById(100, function ($leads) use (&$sent) {
                foreach ($leads as $lead) {
                    $recipients = $lead->seller?->users->whereNotNull('telegram_chat_id') ?? collect();
                    if ($recipients->isNotEmpty()) {
                        Notification::send($recipients, new LeadFollowUp($lead));
                        $sent++;
                    }
                    // Marked even without Telegram, so the cabinet shows it and the next ask is N days later.
                    $lead->forceFill(['followed_up_at' => now()])->save();
                }
            });

        $this->info("Follow-ups sent: {$sent}.");

        return self::SUCCESS;
    }
}

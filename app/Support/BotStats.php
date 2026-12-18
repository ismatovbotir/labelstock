<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\QuoteSource;
use App\Models\QuoteRequest;
use App\Models\TelegramBot;
use App\Models\TelegramBotUser;

/** Audience numbers per bot (2026-12-18): people, active and new this week, blocked, reachable, requests sent from it. */
final class BotStats
{
    /** @return array{users: int, reachable: int, active: int, new: int, blocked: int, app: int, requests: int} */
    public static function forBot(TelegramBot $bot): array
    {
        $week = now()->subDays(7);
        $row = TelegramBotUser::where('telegram_bot_id', $bot->id)->selectRaw(
            'count(*) as users,
             sum(case when started_at is not null and blocked_at is null then 1 else 0 end) as reachable,
             sum(case when last_seen_at >= ? or app_opened_at >= ? then 1 else 0 end) as active,
             sum(case when created_at >= ? then 1 else 0 end) as new_users,
             sum(case when blocked_at is not null then 1 else 0 end) as blocked,
             sum(case when app_opened_at is not null then 1 else 0 end) as app',
            [$week, $week, $week],
        )->first();

        $requests = QuoteRequest::query()
            ->when($bot->isMain(), fn ($q) => $q->where('source', QuoteSource::LabelStockBot->value),
                fn ($q) => $q->where('source', QuoteSource::SellerBot->value)->where('source_ref', $bot->username))
            ->count();

        return [
            'users' => (int) $row->users, 'reachable' => (int) $row->reachable, 'active' => (int) $row->active,
            'new' => (int) $row->new_users, 'blocked' => (int) $row->blocked, 'app' => (int) $row->app, 'requests' => $requests,
        ];
    }

    /** Where people came from: the first /start parameter and how many (top 8). */
    public static function sources(TelegramBot $bot): array
    {
        return TelegramBotUser::where('telegram_bot_id', $bot->id)->whereNotNull('start_param')
            ->selectRaw('start_param, count(*) as n')->groupBy('start_param')->orderByDesc('n')->limit(8)
            ->pluck('n', 'start_param')->all();
    }
}

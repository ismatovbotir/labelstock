<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonImmutable;
use Cron\CronExpression;
use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Console\Events\ScheduledTaskSkipped;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Super admin monitoring (2026-12-18): is cron running, what each scheduled task did last, what waits in the queue,
 * what failed. Task results come from the scheduler's own events, kept in the cache.
 */
final class Monitor
{
    private const HEARTBEAT = 'monitor:cron';

    public static function heartbeat(): void
    {
        Cache::put(self::HEARTBEAT, now()->toIso8601String(), now()->addDays(2));
    }

    public static function lastCron(): ?CarbonImmutable
    {
        $at = Cache::get(self::HEARTBEAT);

        return $at ? CarbonImmutable::parse($at) : null;
    }

    /** Registered in AppServiceProvider: remember each task's last finish / failure / skip. */
    public static function listen(): void
    {
        $remember = function (Event $task, string $state, ?float $runtime = null, ?string $error = null): void {
            Cache::put('monitor:task:'.self::key($task), [
                'at' => now()->toIso8601String(), 'state' => $state, 'runtime' => $runtime,
                'exit' => $task->exitCode, 'error' => $error ? Str::limit($error, 300) : null,
            ], now()->addDays(30));
        };
        \Illuminate\Support\Facades\Event::listen(ScheduledTaskFinished::class, fn ($e) => $remember($e->task, $e->task->exitCode ? 'failed' : 'ok', $e->runtime));
        \Illuminate\Support\Facades\Event::listen(ScheduledTaskFailed::class, fn ($e) => $remember($e->task, 'failed', null, $e->exception->getMessage()));
        \Illuminate\Support\Facades\Event::listen(ScheduledTaskSkipped::class, fn ($e) => $remember($e->task, 'skipped'));
    }

    /** @return list<array{name: string, expression: string, next: CarbonImmutable, last: ?array}> */
    public static function tasks(): array
    {
        app(Kernel::class)->all(); // loads routes/console.php, where the schedule is defined

        return collect(app(Schedule::class)->events())->map(function (Event $task) {
            $last = Cache::get('monitor:task:'.self::key($task));
            if ($last) {
                $last['at'] = CarbonImmutable::parse($last['at']);
            }

            return [
                'name' => self::name($task),
                'expression' => $task->expression,
                'next' => CarbonImmutable::instance((new CronExpression($task->expression))->getNextRunDate(now(), 0, false, $task->timezone ?? config('app.timezone'))),
                'last' => $last,
            ];
        })->values()->all();
    }

    /** @return array{waiting: int, delayed: int, running: int, oldest: ?CarbonImmutable, failed: int} */
    public static function queue(): array
    {
        $now = now()->getTimestamp();
        $jobs = DB::table('jobs');

        return [
            'waiting' => (clone $jobs)->whereNull('reserved_at')->where('available_at', '<=', $now)->count(),
            'delayed' => (clone $jobs)->where('available_at', '>', $now)->count(),
            'running' => (clone $jobs)->whereNotNull('reserved_at')->count(),
            'oldest' => ($t = (clone $jobs)->whereNull('reserved_at')->where('available_at', '<=', $now)->min('available_at')) ? CarbonImmutable::createFromTimestamp($t) : null,
            'failed' => DB::table('failed_jobs')->count(),
        ];
    }

    /** "Notification: Quote request → …" from a queued job's payload. */
    public static function jobName(string $payload): string
    {
        $data = json_decode($payload, true) ?: [];
        $name = class_basename((string) ($data['displayName'] ?? '?'));
        $command = (string) data_get($data, 'data.command', '');
        if (str_contains($command, 'Notifications') && preg_match('/App\\\\Notifications\\\\(\w+)/', $command, $m)) {
            $name .= ': '.$m[1];
        }

        return $name;
    }

    private static function key(Event $task): string
    {
        return sha1(self::name($task).'|'.$task->expression);
    }

    private static function name(Event $task): string
    {
        $command = (string) ($task->command ?? '');
        if ($command !== '' && preg_match("/artisan'?\\s+(.+)$/", $command, $m)) {
            return trim(str_replace("'", '', $m[1]));
        }

        return (string) ($task->description ?: $task->getSummaryForDisplay());
    }
}

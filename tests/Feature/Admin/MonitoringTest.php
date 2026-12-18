<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Super\Monitoring;
use App\Models\TelegramMessage;
use App\Services\Telegram\TelegramClient;
use App\Support\Monitor;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/** Tools → Monitoring: cron heartbeat, scheduled tasks, queue, and every message the bots send (2026-12-18). */
class MonitoringTest extends AdminTestCase
{
    public function test_every_sent_message_is_logged_with_its_result(): void
    {
        config(['services.telegram.bot_token' => '123:MAIN']);
        Http::fakeSequence('api.telegram.org/*')
            ->push(['ok' => true, 'result' => ['message_id' => 7]])
            ->push(['ok' => false, 'description' => 'Forbidden: bot was blocked by the user'], 403);
        $client = new TelegramClient('123:MAIN');

        $client->sendMessage('501', '<b>New request</b> &amp; more');
        try {
            $client->sendMessage('502', 'Hello');
        } catch (RequestException) {
        }

        [$ok, $blocked] = TelegramMessage::orderBy('id')->get()->all();
        $this->assertSame(['sent', 'New request & more', 7], [$ok->status, $ok->text, (int) $ok->message_id]);
        $this->assertSame(\App\Models\TelegramBot::main()->id, $ok->telegram_bot_id);
        $this->assertSame('blocked', $blocked->status);
        $this->assertStringContainsString('blocked by the user', $blocked->error);
    }

    public function test_the_page_shows_cron_tasks_queue_and_messages(): void
    {
        $this->actingAs($this->seller)->get(route('admin.monitoring'))->assertForbidden();

        // No heartbeat yet: cron is reported as not running.
        Livewire::actingAs($this->super)->test(Monitoring::class)->assertViewHas('cronOk', false)
            ->assertViewHas('tasks', fn ($tasks) => collect($tasks)->pluck('name')->contains('listings:lifetime'));

        Monitor::heartbeat();
        DB::table('jobs')->insert(['queue' => 'default', 'payload' => json_encode(['displayName' => 'App\\Notifications\\NewQuoteRequest']),
            'attempts' => 0, 'available_at' => now()->subMinutes(10)->getTimestamp(), 'created_at' => now()->subMinutes(10)->getTimestamp()]);
        DB::table('failed_jobs')->insert(['uuid' => 'f-1', 'connection' => 'database', 'queue' => 'default',
            'payload' => json_encode(['displayName' => 'App\\Notifications\\AdminAlert']), 'exception' => "RuntimeException: boom\n#0 …", 'failed_at' => now()]);
        TelegramMessage::create(['chat_id' => '501', 'text' => 'Yangi so‘rov', 'status' => 'sent']);

        $page = Livewire::actingAs($this->super)->test(Monitoring::class)
            ->assertViewHas('cronOk', true)
            ->assertViewHas('queue', fn ($q) => $q['waiting'] === 1 && $q['failed'] === 1 && $q['oldest'] !== null);
        $page->set('tab', 'queue')->assertSee('NewQuoteRequest')->assertSee('RuntimeException: boom')
            ->call('forget', 'f-1');
        $this->assertSame(0, DB::table('failed_jobs')->count());
        $page->set('tab', 'messages')->assertSee('Yangi so‘rov')->set('status', 'failed')->assertDontSee('Yangi so‘rov');
    }

    public function test_task_results_are_remembered_from_scheduler_events(): void
    {
        $this->artisan('schedule:run')->assertSuccessful();
        $hb = collect(Monitor::tasks())->firstWhere('name', 'monitor:heartbeat');
        $this->assertSame('ok', $hb['last']['state']);
        $this->assertNotNull(Monitor::lastCron());
    }
}

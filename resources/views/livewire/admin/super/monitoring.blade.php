<div class="mon" wire:poll.15s>
  @if ($notice)<div class="flash" style="margin-bottom:14px">{{ $notice }}</div>@endif

  <div class="mon-health">
    <div @class(['ok' => $cronOk, 'bad' => ! $cronOk])>
      <span>{{ __('Cron (scheduler)') }}</span>
      <b>{{ $cron ? $cron->diffForHumans() : __('never ran') }}</b>
      <small>{{ $cronOk ? __('Runs every minute.') : __('Not running: check the cron line on the server.') }}</small>
    </div>
    @php $stuck = $queue['oldest'] && $queue['oldest']->lt(now()->subMinutes(5)); @endphp
    <div @class(['ok' => ! $stuck, 'bad' => $stuck])>
      <span>{{ __('Queue: waiting') }}</span>
      <b>{{ $queue['waiting'] }}@if ($queue['delayed']) <small>+ {{ $queue['delayed'] }} {{ __('scheduled') }}</small>@endif</b>
      <small>{{ $queue['oldest'] ? __('Oldest waits since :time.', ['time' => $queue['oldest']->diffForHumans()]) : __('Nothing waiting.') }}</small>
    </div>
    <div @class(['ok' => ! $queue['failed'], 'bad' => $queue['failed']])>
      <span>{{ __('Failed jobs') }}</span><b>{{ $queue['failed'] }}</b>
      <small>{{ $queue['failed'] ? __('Open the Queue tab to retry or delete.') : __('None.') }}</small>
    </div>
    <div @class(['ok' => ! $messages['failed'], 'bad' => $messages['failed']])>
      <span>{{ __('Telegram messages today') }}</span>
      <b>{{ $messages['sent'] }}</b>
      <small>{{ __(':failed failed · :blocked blocked the bot', ['failed' => $messages['failed'], 'blocked' => $messages['blocked']]) }}</small>
    </div>
  </div>

  <div class="tabs" style="margin:16px 0">
    @foreach (['overview' => __('Schedule'), 'queue' => __('Queue'), 'messages' => __('Messages')] as $key => $label)
      <a href="#" wire:click.prevent="$set('tab', '{{ $key }}')" @class(['on' => $tab === $key])>{{ $label }}</a>
    @endforeach
  </div>

  @if ($tab === 'overview')
    <div class="tcard">
      <div class="tcard-head"><div><h2>{{ __('Scheduled tasks') }}</h2><p>{{ __('What cron runs, when it runs next and how its last run went.') }}</p></div></div>
      <table class="adm">
        <thead><tr><th>{{ __('Task') }}</th><th>{{ __('When') }}</th><th>{{ __('Next run') }}</th><th>{{ __('Last run') }}</th></tr></thead>
        <tbody>
          @foreach ($tasks as $t)
            <tr>
              <td class="mono">{{ $t['name'] }}</td>
              <td class="mono">{{ $t['expression'] }}</td>
              <td>{{ $t['next']->format('d.m H:i') }} <small class="hint">{{ $t['next']->diffForHumans() }}</small></td>
              <td>
                @if ($t['last'])
                  <span @class(['mon-st', 'st-'.$t['last']['state']])>{{ ['ok' => __('OK'), 'failed' => __('Failed'), 'skipped' => __('Skipped (still running)')][$t['last']['state']] ?? $t['last']['state'] }}</span>
                  {{ $t['last']['at']->diffForHumans() }}@if ($t['last']['runtime'] !== null) · {{ number_format($t['last']['runtime'], 1) }} s @endif
                  @if ($t['last']['error'])<small class="hint" style="display:block">{{ $t['last']['error'] }}</small>@endif
                @else
                  <span class="hint">{{ __('not yet') }}</span>
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif

  @if ($tab === 'queue')
    <div class="tcard" style="margin-bottom:16px">
      <div class="tcard-head"><div><h2>{{ __('Waiting in the queue') }}</h2><p>{{ __('Telegram messages and other background work. Cron sends them every minute.') }}</p></div></div>
      <table class="adm">
        <thead><tr><th>{{ __('Job') }}</th><th>{{ __('Queued') }}</th><th>{{ __('Goes out') }}</th><th>{{ __('Attempts') }}</th></tr></thead>
        <tbody>
          @forelse ($jobs as $job)
            <tr>
              <td>{{ \App\Support\Monitor::jobName($job->payload) }}@if ($job->reserved_at) <span class="mon-st st-running">{{ __('running') }}</span>@endif</td>
              <td>{{ \Illuminate\Support\Carbon::createFromTimestamp($job->created_at)->format('d.m H:i:s') }}</td>
              <td>@php $at = \Illuminate\Support\Carbon::createFromTimestamp($job->available_at); @endphp
                {{ $at->isFuture() ? $at->format('d.m H:i') . ' · ' . $at->diffForHumans() : __('now') }}</td>
              <td>{{ $job->attempts }}</td>
            </tr>
          @empty
            <tr><td colspan="4" class="hint">{{ __('Nothing waiting.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div class="tcard">
      <div class="tcard-head"><div><h2>{{ __('Failed jobs') }}</h2><p>{{ __('Tried 3 times and gave up. Retry after fixing the cause (bot token, network…).') }}</p></div>
        @if ($failed->isNotEmpty())<button class="btn btn-ghost btn-sm" wire:click="retryAll">{{ __('Retry all') }}</button>@endif</div>
      @forelse ($failed as $f)
        <div class="mon-row" wire:key="f-{{ $f->uuid }}">
          <div><b>{{ \App\Support\Monitor::jobName($f->payload) }}</b> <small class="hint">{{ \Illuminate\Support\Carbon::parse($f->failed_at)->format('d.m H:i') }}</small>
            <div class="hint mono" style="font-size:12px">{{ \Illuminate\Support\Str::limit(strtok($f->exception, "\n"), 240) }}</div></div>
          <div class="btn-row">
            <button class="btn btn-ghost btn-sm" wire:click="retry('{{ $f->uuid }}')">{{ __('Retry') }}</button>
            <button class="btn btn-ghost btn-sm" wire:click="forget('{{ $f->uuid }}')" wire:confirm="{{ __('Delete this failed job?') }}">{{ __('Delete') }}</button>
          </div>
        </div>
      @empty
        <p class="pad hint">{{ __('None.') }}</p>
      @endforelse
    </div>
  @endif

  @if ($tab === 'messages')
    <div class="tcard">
      <div class="tcard-head"><div><h2>{{ __('Messages sent by the bots') }}</h2><p>{{ __('Every message, kept 30 days. “Blocked” means the person blocked the bot.') }}</p></div>
        <div class="btn-row">
          <input class="input" style="height:34px;width:180px" wire:model.live.debounce.400ms="q" placeholder="{{ __('Chat id or text') }}">
          <select class="input" style="height:34px;width:auto" wire:model.live="bot">
            <option value="">{{ __('All bots') }}</option>
            @foreach ($bots as $b)<option value="{{ $b->id }}">{{ $b->username ? '@'.$b->username : 'LabelStock' }}</option>@endforeach
          </select>
          <select class="input" style="height:34px;width:auto" wire:model.live="status">
            <option value="">{{ __('All') }}</option>
            <option value="sent">{{ __('Sent') }}</option><option value="failed">{{ __('Failed') }}</option><option value="blocked">{{ __('Blocked') }}</option>
          </select>
        </div></div>
      @forelse ($log as $m)
        <div class="mon-row" wire:key="m-{{ $m->id }}">
          <div style="min-width:0">
            <div class="hint" style="font-size:12px">
              <span @class(['mon-st', 'st-'.$m->status])>{{ ['sent' => __('Sent'), 'failed' => __('Failed'), 'blocked' => __('Blocked')][$m->status] ?? $m->status }}</span>
              {{ $m->created_at?->format('d.m H:i:s') }} · {{ $m->bot?->username ? '@'.$m->bot->username : 'LabelStock' }} →
              {{ ($p = $people->get((int) $m->chat_id)) ? $p->displayName() : '' }} <span class="mono">{{ $m->chat_id }}</span>
            </div>
            <div class="mon-text">{{ $m->text }}</div>
            @if ($m->error)<div class="hint" style="font-size:12px">⚠ {{ $m->error }}</div>@endif
          </div>
        </div>
      @empty
        <p class="pad hint">{{ __('No messages yet.') }}</p>
      @endforelse
      @if ($log)<div class="pad">{{ $log->links('admin.partials.pager') }}</div>@endif
    </div>
  @endif
</div>

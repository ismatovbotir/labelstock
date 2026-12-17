<div style="display:grid;gap:18px" wire:init="loadStatus">
  @if ($notice) <div class="flash">{{ $notice }}</div> @endif
  @error('telegram') <div class="tg-error">{{ $message }}</div> @enderror

  <div class="tg-grid">
    {{-- Status + webhook --}}
    <div class="tcard">
      <div class="tcard-head"><div><h2>{{ __('Bot status') }}</h2><p>{{ __('Keys live in .env. The bot talks to the site through the webhook.') }}</p></div>
        <button class="btn btn-ghost btn-sm" wire:click="loadStatus">{{ __('Refresh') }}</button></div>
      <div class="pad" style="display:grid;gap:10px">
        <div class="tg-row"><span>TELEGRAM_BOT_TOKEN</span>@if ($configured)<b class="ok">✓ {{ __('set') }}</b>@else<b class="bad">✗ {{ __('missing') }}</b>@endif</div>
        <div class="tg-row"><span>TELEGRAM_BOT_USERNAME</span>@if ($usernameSet)<b class="ok">@ {{ ltrim(config('services.telegram.bot_username'), '@') }}</b>@else<b class="bad">✗ {{ __('missing') }}</b>@endif</div>
        <div class="tg-row"><span>TELEGRAM_WEBHOOK_SECRET</span>@if ($secretSet)<b class="ok">✓ {{ __('set') }}</b>@else<b class="bad">✗ {{ __('missing') }}</b>@endif</div>

        @if (! $configured)
          <p class="tg-help">{{ __('Create a bot with @BotFather in Telegram, put its token and username in .env, then reload this page.') }}</p>
        @elseif (! $loaded)
          <p class="tg-help">{{ __('Checking Telegram…') }}</p>
        @elseif ($bot)
          <div class="tg-row"><span>{{ __('Bot') }}</span><b>{{ $bot['first_name'] ?? '' }} · @ {{ $bot['username'] ?? '' }}</b></div>
          @if ($usernameSet && strcasecmp(ltrim(config('services.telegram.bot_username'), '@'), $bot['username'] ?? '') !== 0)
            <div class="err">{{ __('TELEGRAM_BOT_USERNAME does not match the token’s bot (@:name).', ['name' => $bot['username'] ?? '?']) }}</div>
          @endif
          <div class="tg-row"><span>{{ __('Webhook') }}</span>
            @if (! empty($webhook['url']))<b class="ok mono" style="word-break:break-all">{{ $webhook['url'] }}</b>@else<b class="bad">{{ __('not set') }}</b>@endif</div>
          @if (! empty($webhook['pending_update_count']))<div class="tg-row"><span>{{ __('Waiting updates') }}</span><b>{{ $webhook['pending_update_count'] }}</b></div>@endif
          @if (! empty($webhook['last_error_message']))
            <div class="err">{{ __('Last error') }} ({{ \Illuminate\Support\Carbon::createFromTimestamp($webhook['last_error_date'] ?? 0)->format('d.m H:i') }}): {{ $webhook['last_error_message'] }}</div>
          @endif
        @endif

        @if ($configured)
          <label class="field" style="margin-top:6px"><span>{{ __('Public site address (HTTPS)') }}</span>
            <input class="input mono" wire:model="webhookUrl" placeholder="https://labelstock.uz">
            @error('webhookUrl')<div class="err">{{ $message }}</div>@enderror
          </label>
          <div class="btn-row">
            <button class="btn btn-primary btn-sm" wire:click="setWebhook">{{ __('Set webhook') }}</button>
            @if (! empty($webhook['url']))
              <button class="btn btn-ghost btn-sm" wire:click="deleteWebhook" wire:confirm="{{ __('Remove the webhook? The bot stops receiving messages and button presses.') }}">{{ __('Remove webhook') }}</button>
            @endif
          </div>
        @endif
      </div>
    </div>

    {{-- Admin's own chat --}}
    <div class="tcard">
      <div class="tcard-head"><div><h2>{{ __('Your Telegram') }}</h2><p>{{ __('Connect your own chat to check the bot with a test message.') }}</p></div></div>
      <div class="pad" style="display:grid;gap:10px">
        @if ($me->hasTelegram())
          <div class="flash">✓ {{ __('Connected') }} · {{ $me->telegram_linked_at?->format('d.m.Y H:i') }}</div>
          <div class="btn-row">
            <button class="btn btn-primary btn-sm" wire:click="sendTest">{{ __('Send test message') }}</button>
            <button class="btn btn-ghost btn-sm" wire:click="disconnect({{ $me->id }})">{{ __('Disconnect') }}</button>
          </div>
        @elseif ($telegramLink)
          <p class="tg-help">{{ __('Open the link, then press Start in Telegram. The link works for :minutes minutes.', ['minutes' => \App\Services\Telegram\TelegramLinker::TOKEN_MINUTES]) }}</p>
          <div class="btn-row">
            <a class="btn btn-primary btn-sm" href="{{ $telegramLink }}" target="_blank" rel="noopener">{{ __('Open Telegram') }} ↗</a>
            <button class="btn btn-ghost btn-sm" wire:click="$refresh">{{ __('I pressed Start: check') }}</button>
          </div>
        @elseif ($configured && $usernameSet)
          <button class="btn btn-primary btn-sm" wire:click="connectTelegram">{{ __('Connect Telegram') }}</button>
        @else
          <p class="tg-help">{{ __('Available once the bot token and username are set.') }}</p>
        @endif

        <div class="tg-cmds">
          <div class="lbl">{{ __('Command menu') }}</div>
          @foreach ($commands as $c)<div><code>/{{ $c['command'] }}</code> {{ $c['description'] }}</div>@endforeach
        </div>
      </div>
    </div>
  </div>

  {{-- Public texts --}}
  <div class="tcard">
    <div class="tcard-head"><div><h2>{{ __('Bot profile texts') }}</h2><p>{{ __('What people see before they press Start. Each Telegram user sees their own language; Uzbek is the fallback.') }}</p></div></div>
    <div class="pad" style="display:grid;gap:14px">
      <x-admin.i18n-input model="description" :label="__('Description (empty chat screen, max 512)')" placeholder="LabelStock: etiketka va jihozlarning ortiqcha zaxiralari bozori. Bu bot sotuvchilarga narx so'rovlarini yuboradi." />
      <x-admin.i18n-input model="shortDescription" :label="__('Short description (profile, max 120)')" placeholder="Sotuvchilar uchun narx so'rovlari" />
      <x-admin.translate-button :notice="$translateNotice" />
      <div class="btn-row">
        <button class="btn btn-primary" wire:click="saveProfile">
          <span wire:loading.remove wire:target="saveProfile">{{ $configured ? __('Save and send to Telegram') : __('Save') }}</span>
          <span wire:loading wire:target="saveProfile">{{ __('Sending…') }}</span>
        </button>
        <span class="tg-help">{{ __('The command menu is sent too, in every language.') }}</span>
      </div>
    </div>
  </div>

  {{-- Linked users --}}
  <div class="tcard">
    <div class="tcard-head"><div><h2>{{ __('Connected users') }}</h2><p>{{ trans_choice(':count login gets messages from the bot.|:count logins get messages from the bot.', $linked->count(), ['count' => $linked->count()]) }}</p></div></div>
    @php $envAdmins = \App\Services\AdminAlerts::envIds(); @endphp
    <div class="pad" style="padding-bottom:0"><div class="muted" style="font-size:13px">🛡 {{ __('Admin Telegram ids from .env (TELEGRAM_ADMIN_IDS), get every admin alert:') }}
      @forelse ($envAdmins as $id)<code>{{ $id }}</code>@if (! $loop->last), @endif @empty <b>{{ __('none set') }}</b>@endforelse
    </div></div>
    @if ($linked->isEmpty())
      <div class="empty">{{ __('Nobody has connected Telegram yet.') }}</div>
    @else
      <table class="adm">
        <thead><tr><th>{{ __('User') }}</th><th>{{ __('Company') }}</th><th>{{ __('Language') }}</th><th>{{ __('Connected') }}</th><th></th></tr></thead>
        <tbody>
        @foreach ($linked as $u)
          <tr wire:key="tg-{{ $u->id }}">
            <td><div style="font-weight:600">{{ $u->name }}</div><div class="mono" style="font-size:11px;color:var(--muted)">{{ $u->email }}</div></td>
            <td>{{ $u->seller?->name ?? __('Super admin') }}</td>
            <td class="mono">{{ strtoupper($u->locale ?? config('app.locale')) }}</td>
            <td class="mono" style="font-size:12px">{{ $u->telegram_linked_at?->format('d.m.Y H:i') ?? '—' }}</td>
            <td><div class="acts"><button class="act act-no" wire:click="disconnect({{ $u->id }})" wire:confirm="{{ __('Disconnect this user from the bot?') }}">{{ __('Disconnect') }}</button></div></td>
          </tr>
        @endforeach
        </tbody>
      </table>
    @endif
    @if ($sellersWithout->isNotEmpty())
      <div class="pad tg-help">⚠ {{ __('Paying sellers with nobody on Telegram (they only see requests in the admin panel):') }} <b>{{ $sellersWithout->join(', ') }}</b></div>
    @endif
  </div>

  {{-- Announcement --}}
  <div class="tcard">
    <div class="tcard-head"><div><h2>{{ __('Announcement') }}</h2><p>{{ __('A message from LabelStock to connected users: news, rule changes, maintenance.') }}</p></div></div>
    <div class="pad" style="display:grid;gap:12px">
      <label class="field"><span>{{ __('Who gets it') }}</span>
        <select class="select" wire:model.live="audience" style="max-width:360px">
          <option value="paid">{{ __('Sellers with an active subscription') }}</option>
          <option value="sellers">{{ __('All sellers') }}</option>
          <option value="all">{{ __('Everyone connected, admins included') }}</option>
        </select>
      </label>
      <label class="field"><span>{{ __('Message') }}</span>
        <textarea class="textarea" rows="4" wire:model="announcement" maxlength="3500"></textarea>
        @error('announcement')<div class="err">{{ $message }}</div>@enderror
      </label>
      <div class="btn-row">
        <button class="btn btn-primary" wire:click="sendAnnouncement" @disabled(! $configured || $audienceCount === 0)
          wire:confirm="{{ trans_choice('Send this message to :count person in Telegram?|Send this message to :count people in Telegram?', $audienceCount, ['count' => $audienceCount]) }}">
          {{ __('Send') }} · {{ $audienceCount }}</button>
        <span class="tg-help">{{ __('Written once, sent as is. Messages go out through the queue (php artisan queue:work).') }}</span>
      </div>
    </div>
  </div>
</div>

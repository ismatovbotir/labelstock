<div class="split">
@if (! $seller)
  <form class="tcard" wire:submit="saveProfile">
    <div class="tcard-head"><div><h2>{{ __('Your company') }}</h2>
      <p>{{ __('Enter your INN and press “Get info”: the company name and address come from the business register. Then add your contacts and a few words about the company.') }}</p></div>
      <span class="st st-pending">{{ __('Step 2 of 2') }}</span></div>
    @if ($notice) <div class="pad" style="padding-bottom:0"><div class="flash">{{ $notice }}</div></div> @endif
    <div class="pad form-grid">
      <div class="field full"><span>{{ __('INN') }} <em>*</em></span>
        <div class="inn-row">
          <input class="input mono" wire:model="inn" wire:keydown.enter.prevent="getInfo" inputmode="numeric" maxlength="20" placeholder="123456789" autocomplete="off" autofocus>
          <button class="btn btn-sm" type="button" wire:click="getInfo" wire:loading.attr="disabled" wire:target="getInfo">
            <span wire:loading.remove wire:target="getInfo">{{ __('Get info') }}</span><span wire:loading wire:target="getInfo">{{ __('Looking up…') }}</span></button>
        </div>
        <small class="hint">{{ __('9 digits for a company, 14 (PINFL) for an individual entrepreneur.') }}</small>
        @error('inn') <span class="err">{{ $message }}</span> @enderror
      </div>

      @if ($found)
        <div class="full register-box">
          <div><b>{{ $company }}</b> <small class="hint ok">✓ {{ __('Filled in from the business register by INN.') }}</small></div>
          <div class="mono" style="font-size:12px">
            @if ($director){{ __('Director') }}: {{ $director }} · @endif
            {{ __('VAT status') }}: {{ $vatPayer === null ? '—' : ($vatPayer ? __('VAT payer') : __('Not a VAT payer')) }}
          </div>
        </div>
      @elseif (! $registryOn)
        <label class="field full"><span>{{ __('Company name') }} <em>*</em></span>
          <input class="input" wire:model="company" maxlength="150" autocomplete="organization" placeholder="{{ __('e.g. Etiket Print LLC') }}">
          @if ($registryDown)<small class="hint">{{ __('The business register is not answering right now. Type the company name; we check it before approval.') }}</small>@endif
          @error('company') <span class="err">{{ $message }}</span> @enderror</label>
      @endif

      @if ($found || ! $registryOn)
        @include('livewire.admin.seller.partials.company-fields')
        <div class="btn-row full"><button class="btn btn-primary btn-sm" type="submit">{{ __('Save and continue') }}</button></div>
      @endif
    </div>
  </form>
  <aside class="tcard pad onboarding-note">
    <h3>{{ __('What happens next') }}</h3>
    <ol class="steps-mini">
      <li>{{ __('You save the company: the rest of the cabinet opens.') }}</li>
      <li>{{ __('The LabelStock admin checks your INN and VAT status, usually within one working day.') }}</li>
      <li>{{ __('You list your stock; approved batches go live for buyers.') }}</li>
    </ol>
  </aside>
@else

  <form class="tcard" wire:submit="saveProfile">
    <div class="tcard-head"><div><h2>{{ $seller->name }}</h2>
      <p>{{ __('Your company as buyers see it. The name and INN come from the business register; the VAT status is set by the LabelStock admin.') }}</p></div>
      <span @class(['st', 'st-approved' => $seller->status === 'verified', 'st-pending' => $seller->status === 'pending', 'st-rejected' => $seller->status === 'blocked'])>{{ __(ucfirst($seller->status)) }}</span></div>
    @if ($notice) <div class="pad" style="padding-bottom:0"><div class="flash">{{ $notice }}</div></div> @endif
    <table class="adm kv">
      <tr><th>{{ __('Company') }}</th><td>{{ $seller->name }}</td></tr>
      <tr><th>{{ __('INN') }}</th><td class="mono">{{ $seller->inn ?? '—' }}</td></tr>
      <tr><th>{{ __('VAT status') }}</th><td>{{ $seller->vat_payer === null ? '—' : ($seller->vat_payer ? __('VAT payer') : __('Not a VAT payer')) }}</td></tr>
      <tr><th>{{ __('Verified') }}</th><td>{{ $seller->verified_at?->translatedFormat('j F Y') ?? __('Not yet: the admin will check your INN and VAT status.') }}</td></tr>
    </table>
    <div class="pad form-grid">
      @include('livewire.admin.seller.partials.company-fields')
      <div class="btn-row full"><button class="btn btn-primary btn-sm" type="submit">{{ $seller->hasCompleteProfile() ? __('Save') : __('Save and continue') }}</button></div>
    </div>
  </form>

  <form class="tcard" wire:submit="saveLogo">
    <div class="tcard-head"><div><h2>{{ __('Logo') }}</h2><p>{{ __('PNG, JPG or WebP, up to 1 MB. A square or wide logo on a light background works best.') }}</p></div></div>
    <div class="pad form-grid">
      <div class="full logo-stage">
        @if ($logo && ! $errors->has('logo'))
          <img src="{{ $logo->temporaryUrl() }}" alt="{{ __('New logo preview') }}">
        @elseif ($seller->logoUrl())
          <img src="{{ $seller->logoUrl() }}" alt="{{ $seller->name }}">
        @else
          <span>{{ mb_strtoupper(mb_substr($seller->name, 0, 2)) }}</span>
        @endif
      </div>
      @if ($seller->isVerified())
        <label class="field full"><span>{{ __('Choose a file') }}</span>
          <input type="file" wire:model="logo" accept="image/png,image/jpeg,image/webp">
          <div wire:loading wire:target="logo" class="mono" style="font-size:12px">{{ __('Uploading…') }}</div>
          @error('logo') <span class="err">{{ $message }}</span> @enderror</label>
        <div class="btn-row full">
          <button class="btn btn-primary btn-sm" type="submit" @disabled(! $logo)>{{ __('Save logo') }}</button>
          @if ($seller->logo_path) <button class="btn btn-ghost btn-sm" type="button" wire:click="removeLogo" wire:confirm="{{ __('Remove the logo?') }}">{{ __('Remove') }}</button> @endif
        </div>
      @else
        <div class="full empty" style="padding:14px">{{ __('The logo can be uploaded once your company is verified.') }}</div>
      @endif
    </div>
  </form>

  <section class="tcard">
    <div class="tcard-head"><div><h2>{{ __('Telegram web app') }}</h2><p>{{ __('Buyers browse and request quotes right inside Telegram. Requests always reach you through the LabelStock bot and say where they came from.') }}</p></div></div>
    <div class="pad form-grid">
      <div class="full webapp-links">
        <div><b>{{ __('LabelStock bot') }}</b><small>{{ __('Every seller’s products, yours included.') }}</small></div>
        @if (config('services.telegram.bot_username'))<a class="mono" href="https://t.me/{{ config('services.telegram.bot_username') }}" target="_blank" rel="noopener">t.me/{{ config('services.telegram.bot_username') }}</a>@endif
        <div><b>{{ __('Your catalog page') }}</b><small>{{ __('Only your products. Opens from your own bot.') }}</small></div>
        <a class="mono" href="{{ route('tg.shop', $seller) }}" target="_blank" rel="noopener">{{ route('tg.shop', $seller) }}</a>
      </div>
      @foreach ($botWarnings as $w)<div class="full notice warn">{{ $w }}</div>@endforeach
      @if (! $seller->isVerified())
        <div class="full empty" style="padding:14px">{{ __('Your own bot can be connected once your company is verified.') }}</div>
      @elseif ($seller->hasOwnBot())
        <div class="full own-bot">
          <span class="dot ok"></span>
          <div><b>{{ '@'.$seller->bot->username }}</b><small>{{ __('Connected :date. Its menu button opens your catalog.', ['date' => $seller->bot->connected_at?->format('d.m.Y')]) }}</small>
            @php $aud = \App\Support\BotStats::forBot($seller->bot); @endphp
            <small>👥 {{ __(':users people · :active this week · :new new this week · :blocked blocked', $aud) }}</small></div>
          <a class="btn btn-ghost btn-sm" href="https://t.me/{{ $seller->bot->username }}" target="_blank" rel="noopener">{{ __('Open') }}</a>
          <button class="btn btn-ghost btn-sm" type="button" wire:click="syncBot">{{ __('Update the bot') }}</button>
          <button class="btn btn-ghost btn-sm" type="button" wire:click="disconnectBot" wire:confirm="{{ __('Disconnect your bot? Its menu button stops opening your catalog.') }}">{{ __('Disconnect') }}</button>
        </div>
      @else
        <ol class="full steps-mini">
          <li>{!! __('Open :botfather in Telegram, send /newbot and choose a name.', ['botfather' => '<a href="https://t.me/BotFather" target="_blank" rel="noopener">@BotFather</a>']) !!}</li>
          <li>{{ __('Copy the token it gives you and paste it here.') }}</li>
          <li>{{ __('We set the bot’s menu button to open a catalog of only your products.') }}</li>
        </ol>
        <form class="full own-bot-form" wire:submit="connectBot">
          <input class="input mono" type="password" wire:model="botToken" placeholder="123456789:AA…" autocomplete="off" aria-label="{{ __('Bot token') }}">
          <button class="btn btn-primary btn-sm" type="submit">{{ __('Connect my bot') }}</button>
        </form>
        @error('botToken')<span class="err full">{{ $message }}</span>@enderror
        <p class="full hint">{{ __('The token is stored encrypted and used only to set up your bot’s catalog button. Notifications still come from the LabelStock bot.') }}</p>
      @endif
    </div>
  </section>
@endif
</div>

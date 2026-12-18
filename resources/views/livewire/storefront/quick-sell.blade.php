<main class="container page quick-sell">
  <nav class="crumb"><a href="{{ lroute('home') }}" wire:navigate>{{ __('Home') }}</a><span>/</span>{{ __('Sell labels') }}</nav>
  <header class="page-head">
    <div class="eyebrow">{{ __('Free · no password') }}</div>
    <h1>{{ __('Sell labels you no longer need') }}</h1>
    <p class="lede">{{ __('Labels, RFID tags, security seals, receipt rolls or price tags you no longer need? Add each item on its own line, leave your contacts, and we put them in front of buyers. You get a private link to follow your offer; no account to set up.') }}</p>
  </header>

  <ol class="steps" aria-label="{{ __('Steps') }}">
    @foreach ([1 => __('Items'), 2 => __('Company'), 3 => __('Telegram')] as $n => $label)
      <li @class(['on' => $step === $n, 'done' => $step > $n]) @if ($step === $n) aria-current="step" @endif><b>{{ $step > $n ? '✓' : $n }}</b> {{ $label }}</li>
    @endforeach
  </ol>

  @if ($step === 1)
  <div class="tcard sell-form">
    <section>
      <h2><span class="n">1</span> {{ __('Your items') }}</h2>
      @include('livewire.storefront.partials.offer-lines')
    </section>
    <div class="sell-submit">
      <button class="btn btn-primary" type="button" wire:click="toCompany" wire:loading.attr="disabled" wire:target="toCompany">{{ __('Next: company') }} →</button>
      <small class="hint">{{ __('Add every item first; you can come back and change the list.') }}</small>
    </div>
  </div>
  @elseif ($step === 2)
  <form class="tcard sell-form" wire:submit="submit" novalidate>
    <section>
      <p class="hint step-sum">{{ trans_choice(':count item in the list|:count items in the list', count($lines), ['count' => count($lines)]) }} ·
        <button type="button" class="link-btn" wire:click="back">{{ __('change') }}</button></p>
      <h2><span class="n">2</span> {{ __('Company and contacts') }}</h2>
      <div class="sell-grid">
        <label class="field"><span>{{ __('INN') }} <em>*</em></span>
          <input class="input mono" wire:model.blur="inn" inputmode="numeric" maxlength="20" placeholder="123456789" autocomplete="off">
          <div wire:loading wire:target="inn" class="hint">{{ __('Looking up the INN…') }}</div>
          @error('inn') <span class="err">{{ $message }}</span> @enderror</label>
        <label class="field"><span>{{ __('Company name') }} <em>*</em></span>
          @if ($registryOn)
            <input class="input" value="{{ $company }}" readonly disabled placeholder="{{ __('Filled in automatically from your INN') }}">
            @if ($found)<small class="hint ok">✓ {{ __('Filled in from the business register by INN.') }}</small>@endif
          @else
            <input class="input" wire:model="company" maxlength="150" autocomplete="organization">
            @if ($registryDown)<small class="hint">{{ __('The business register is not answering right now. Type the company name; we check it before approval.') }}</small>@endif
          @endif
          @error('company') <span class="err">{{ $message }}</span> @enderror</label>
        <label class="field"><span>{{ __('Your name') }} <em>*</em></span>
          <input class="input" wire:model="name" maxlength="100" autocomplete="name">
          @error('name') <span class="err">{{ $message }}</span> @enderror</label>
        <label class="field"><span>{{ __('Phone') }} <em>*</em></span>
          <input class="input mono" wire:model="phone" type="tel" autocomplete="tel" placeholder="+998 90 123 45 67">
          <small class="hint">{{ __('Buyers call this number. Use the same one in Telegram to follow your offer in our bot.') }}</small>
          @error('phone') <span class="err">{{ $message }}</span> @enderror</label>
        <label class="field"><span>{{ __('Email') }} <em>*</em></span>
          <input class="input" wire:model="email" type="email" autocomplete="email">
          <small class="hint">{{ __('We send the link to your offer here.') }}</small>
          @error('email') <span class="err">{{ $message }}</span> @enderror</label>
      </div>
      <input type="text" wire:model="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
    </section>

    <div class="sell-submit">
      <button class="btn btn-ghost" type="button" wire:click="back">← {{ __('Back') }}</button>
      <button class="btn btn-primary" type="submit" wire:loading.attr="disabled" wire:target="submit">{{ __('Send for review') }}</button>
      <small class="hint">{{ __('We check the company and each item, usually within one working day. Listing labels is free.') }}</small>
    </div>
  </form>
  @else
  <div class="tcard sell-form sell-done" @unless ($telegramLinked) wire:poll.4s="checkTelegram" @endunless>
    <section>
      <h2><span class="n">✓</span> {{ __('Sent for review') }}</h2>
      <p>{{ __('We check the company and each item, usually within one working day. Your private link to follow the offer (we emailed it too):') }}</p>
      <p><a class="btn btn-ghost" href="{{ route('offer.show', $offerToken) }}">{{ __('Open my offer') }} →</a></p>
    </section>
    @php $boxItems = ($s = \App\Services\QuickOffer::find($offerToken)) ? \App\Http\Controllers\Storefront\OfferBoxLabelsController::listings($s->id) : collect(); @endphp
    @if ($boxItems->isNotEmpty())
      <section>
        <h2><span class="n">🏷</span> {{ __('Box labels') }}</h2>
        @include('livewire.storefront.partials.offer-box-labels', ['token' => $offerToken, 'items' => $boxItems])
      </section>
    @endif
    <section>
      <h2><span class="n">3</span> {{ __('Connect Telegram') }}</h2>
      @if ($telegramLinked)
        <p class="tg-ok">✓ {{ __('Telegram connected. Buyers’ requests and status changes will come to the LabelStock bot.') }}</p>
      @elseif ($telegramLink)
        <div class="tg-connect">
          <x-qr :data="$telegramLink" size="180" class="tg-qr" />
          <div>
            <p>{{ __('Get buyers’ requests and review results in Telegram. Scan the code with your phone camera, or press the button on this phone. The bot asks your language; nothing else to type.') }}</p>
            <a class="btn btn-primary" href="{{ $telegramLink }}" target="_blank" rel="noopener">{{ __('Open the bot') }}</a>
            <small class="hint">{{ __('The code works for 30 minutes. Later, open the bot and share your phone number instead.') }}</small>
          </div>
        </div>
      @else
        <p class="hint">{{ __('Telegram is not set up on this site yet.') }}</p>
      @endif
    </section>
  </div>
  @endif
</main>

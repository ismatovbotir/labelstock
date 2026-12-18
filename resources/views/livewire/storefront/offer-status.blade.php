<main class="container page offer-page">
  <header class="page-head">
    <div class="eyebrow">{{ __('My offer') }} · {{ __('private link') }}</div>
    <h1>{{ $seller->name }}</h1>
    <p class="lede">{{ __('Keep this link private: it opens your offer without a password.') }}
      @unless ($seller->isVerified())<br><b>{{ __('Your company is being checked. Items go live once it is verified and each item is approved.') }}</b>@endunless</p>
  </header>
  @if ($notice)<div class="notice ok">{{ $notice }}</div>@endif

  <div class="offer-grid">
    <section class="tcard">
      <div class="tcard-head"><h2>{{ __('Items') }}</h2>
        @unless ($adding)<button class="btn btn-ghost btn-sm" type="button" wire:click="$set('adding', true)">+ {{ __('Add items') }}</button>@endunless</div>
      @if ($adding)
        <form class="pad" wire:submit="save">
          @include('livewire.storefront.partials.offer-lines')
          @error('lines')<span class="err">{{ $message }}</span>@enderror
          <div class="btn-row"><button class="btn btn-primary btn-sm" type="submit">{{ __('Send for review') }}</button>
            <button class="btn btn-ghost btn-sm" type="button" wire:click="$set('adding', false)">{{ __('Cancel') }}</button></div>
        </form>
      @endif
      <ul class="offer-items">
        @foreach ($listings as $l)
          <li>
            <div><b>{{ $l->t('name') }}</b>
              <small class="mono">{{ number_format($l->quantity, 0, '.', ' ') }} {{ __($l->unit) }} · {{ $l->price_on_request || $l->price === null ? __('Price on request') : number_format((float) $l->price, 0, '.', ' ').' '.$l->currency }}</small>
              @if ($l->status->value === 'rejected' && $l->rejection_reason)<small class="err">{{ __('Reason') }}: {{ $l->rejection_reason }}</small>@endif
            </div>
            <span class="st st-{{ $l->status->value }}">{{ $l->status->label() }}</span>
            @if ($l->status->value === 'approved' && $seller->isVerified())<a class="btn btn-ghost btn-sm" href="{{ lroute('listings.show', $l->slug) }}" target="_blank">{{ __('Open') }}</a>@endif
          </li>
        @endforeach
      </ul>
    </section>

    <aside>
      <section class="tcard pad">
        <h3>Telegram</h3>
        @if ($telegramLinked)
          <p>✓ {{ __('Connected. Buyers’ requests and status changes come to the LabelStock bot.') }}</p>
        @elseif ($telegramLink)
          <p>{{ __('Get buyers’ requests and status changes in Telegram.') }}</p>
          <a class="btn btn-primary btn-sm" href="{{ $telegramLink }}" target="_blank" rel="noopener">{{ __('Follow in the bot') }}</a>
          <small class="hint">{{ __('Or open the bot later and share your phone number: if it matches, your offer opens there.') }}</small>
          @if ($bot = config('services.telegram.bot_username'))
            <div class="bot-qr">
              <x-qr :data="'https://t.me/'.$bot.'?start=seller'" size="168" />
              <small class="hint">{{ __('On a computer? Scan with your phone camera: the bot asks your language and your mobile number.') }}</small>
            </div>
          @endif
        @endif
      </section>
      @php $boxItems = \App\Http\Controllers\Storefront\OfferBoxLabelsController::listings($seller->id); @endphp
      @if ($boxItems->isNotEmpty())
        <section class="tcard pad">
          <h3>🏷 {{ __('Box labels') }}</h3>
          @include('livewire.storefront.partials.offer-box-labels', ['token' => $token, 'items' => $boxItems])
        </section>
      @endif
      <section class="tcard pad">
        <h3>{{ __('Buyers’ requests') }}</h3>
        @forelse ($quotes as $q)
          <div class="offer-quote">
            <b>{{ $q->buyer_name }}</b>@if ($q->buyer_company) · {{ $q->buyer_company }}@endif
            <a class="mono" href="tel:{{ $q->buyer_phone }}">{{ $q->buyer_phone }}</a>
            <small>{{ $q->amountText() }} · {{ $q->listing?->t('name') }} · {{ $q->created_at->format('d.m.Y') }}</small>
            @if ($q->message)<small>💬 {{ $q->message }}</small>@endif
          </div>
        @empty
          <p class="hint">{{ __('No requests yet. They appear here and in Telegram.') }}</p>
        @endforelse
      </section>
      @php $feedback = \App\Models\BatchFeedback::where('seller_id', $seller->id)->with('listing')->latest()->limit(20)->get(); @endphp
      @if ($feedback->isNotEmpty())
        <section class="tcard pad">
          <h3>💬 {{ __('Feedback from box labels') }}</h3>
          @foreach ($feedback as $f)
            <div class="offer-quote">
              <b>{{ $f->stars() }} {{ $f->listing?->t('name') }}</b>
              <small>№ {{ $f->listing ? \App\Support\BoxLabels::batchNumber($f->listing) : '—' }}@if ($f->box) · {{ __('Box') }} {{ $f->box }}@endif · {{ $f->created_at->format('d.m.Y') }}</small>
              <span>{{ $f->message }}</span>
              <a class="mono" href="tel:{{ preg_replace('/[^0-9+]/', '', $f->phone) }}">{{ $f->phone }}</a>
            </div>
          @endforeach
        </section>
      @endif
      <p class="hint">{{ __('Want the full seller cabinet? Use “Forgot password” on the sign-in page with your email to set a password.') }}</p>
    </aside>
  </div>
</main>

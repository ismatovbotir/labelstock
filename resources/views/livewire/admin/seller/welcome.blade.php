<div class="welcome">
  <div class="tcard">
    <div class="tcard-head"><div><h2>{{ __('Welcome to LabelStock, :company!', ['company' => $seller->name]) }}</h2>
      <p>{{ __('A few steps and your stock is in front of buyers.') }}</p></div></div>
    <ol class="steps pad">
      @foreach ($steps as $n => $step)
        <li @class(['done' => $step['done']])>
          <span class="dot">{{ $step['done'] ? '✓' : $n + 1 }}</span>
          <div><b>{{ $step['title'] }}</b><p>{{ $step['text'] }}</p>
            @if (! $step['done'] && ($step['url'] ?? null))<a class="btn btn-primary btn-sm" href="{{ $step['url'] }}" wire:navigate>{{ $step['cta'] }} →</a>@endif</div>
        </li>
      @endforeach
    </ol>
  </div>

  <div class="tcard">
    <div class="tcard-head"><div><h2>{{ __('How LabelStock works') }}</h2></div></div>
    <div class="pad info-grid">
      <div><h3><x-cat-icon slug="labels" class="h-ic" /> {{ __('Labels are free') }}</h3><p>{{ __('Listing surplus labels costs nothing. Each batch is live for one month; we remind you in Telegram before it ends and you prolong it with one tap.') }}</p></div>
      <div><h3><x-cat-icon slug="printers" class="h-ic" /> {{ __('Other categories') }}</h3><p>{{ __('Ribbons, printers, PDAs, scanners and accessories: 3 months free from your first approved listing there, then :price so\'m per month. Product photos come from the LabelStock gallery.', ['price' => $price]) }}</p></div>
      <div><h3>✅ {{ __('Moderation') }}</h3><p>{{ __('Every new listing is checked before it goes live. Quantity, price and stock changes don\'t need a new check.') }}</p></div>
      <div><h3>📩 {{ __('Quote requests are leads') }}</h3><p>{{ __('Buyers send requests from the website or Telegram. Move each one to In progress, Agreed or Cancelled; every :days days the bot asks about open ones.', ['days' => $followUpDays]) }}</p></div>
      <div><h3>🛒 {{ __('Your own wholesale shop') }}</h3><p>{{ __('Once your company is verified, connect your own Telegram bot on the Company page: it opens a shop with only your products and your logo. Send it to your regular customers.') }}</p></div>
      <div><h3>🏷 {{ __('Box labels') }}</h3><p>{{ __('Print a 58 × 40 mm label for every box of a batch: batch number, box N of M, what the box holds and a QR code to the batch page. Print or download as PDF.') }}</p></div>
    </div>
  </div>
</div>

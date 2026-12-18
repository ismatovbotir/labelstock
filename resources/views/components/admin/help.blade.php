{{--
  Seller's help (2026-12-18): "?" in the cabinet top bar opens a side panel with three tabs: this page (what to do here),
  why LabelStock (advantages of selling Stock and batches here, own wholesale shop) and terms. Text: lang/{locale}/help.php.
  Only what sellers and buyers use: never the super admin side.
--}}
@php
    $page = match (true) {
        request()->routeIs('admin.welcome') => 'welcome',
        request()->routeIs('admin.company') => 'company',
        request()->routeIs('admin.listings.create', 'admin.listings.edit') => 'form',
        request()->routeIs('admin.listings', 'admin.categories.show') => 'listings',
        request()->routeIs('admin.quotes') => 'quotes',
        default => 'dashboard',
    };
    $sub = config('labelstock.subscription');
    $fill = fn (string $s) => strtr($s, [
        ':months' => $sub['trial_months'],
        ':price' => number_format((int) $sub['price'], 0, '.', ' '),
        ':currency' => $sub['currency'],
    ]);
    $help = trans('help');
    $here = $help['pages'][$page];
@endphp
<div class="help" x-data="{ open: false, tab: 'page' }" x-on:keydown.escape.window="open = false">
  <button type="button" class="help-btn" x-on:click="open = true" aria-haspopup="dialog" title="{{ $help['button'] }}" aria-label="{{ $help['button'] }}">?</button>

  <div class="help-veil" x-show="open" x-cloak x-transition.opacity x-on:click="open = false"></div>
  <aside class="help-panel" x-show="open" x-cloak x-transition role="dialog" aria-modal="true" aria-labelledby="help-title" x-trap.noscroll="open">
    <header>
      <h2 id="help-title">{{ $help['title'] }}</h2>
      <button type="button" class="help-x" x-on:click="open = false" aria-label="{{ $help['close'] }}">×</button>
    </header>
    <nav class="help-tabs" role="tablist">
      @foreach ($help['tabs'] as $key => $label)
        <button type="button" role="tab" x-on:click="tab = '{{ $key }}'" x-bind:aria-selected="tab === '{{ $key }}'" x-bind:class="{ on: tab === '{{ $key }}' }">{{ $label }}</button>
      @endforeach
    </nav>

    <div class="help-body">
      <section x-show="tab === 'page'">
        <h3>{{ $here['t'] }}</h3>
        <ul class="help-steps">
          @foreach ($here['p'] as $line)<li>{{ $fill($line) }}</li>@endforeach
        </ul>
        <button type="button" class="help-more" x-on:click="tab = 'why'">{{ $help['tabs']['why'] }} →</button>
      </section>

      <section x-show="tab === 'why'" x-cloak>
        <p class="help-intro">{{ $fill($help['why_intro']) }}</p>
        @foreach ($help['why'] as $i => $row)
          <div class="help-card"><b><span class="n">{{ $i + 1 }}</span>{{ $row['t'] }}</b><p>{{ $fill($row['p']) }}</p></div>
        @endforeach
      </section>

      <section x-show="tab === 'terms'" x-cloak>
        <dl class="help-terms">
          @foreach ($help['terms'] as $row)<dt>{{ $row['t'] }}</dt><dd>{{ $fill($row['p']) }}</dd>@endforeach
        </dl>
      </section>
    </div>
  </aside>
</div>

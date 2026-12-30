@php
  $n = fn ($v) => number_format((int) $v, 0, '.', ' ');
  $t = $s['totals'];
  $p = $s['previous'];
  // Compare only when the whole earlier period was counted.
  $comparable = $s['counting_since'] && $s['counting_since'] < \Illuminate\Support\Carbon::parse($s['from'])->subDays($days)->toDateString();
  $names = [
      'home' => __('Home'), 'catalog' => __('Catalog'), 'category' => __('Category'), 'listing' => __('Batch page'), 'item' => __('Item page'),
      'news' => __('News'), 'article' => __('Article'), 'about' => __('About'), 'contacts' => __('Contacts'), 'sell' => __('Sell labels'),
      'direct' => __('Direct (typed or saved link)'), 'qr' => __('QR code on a box'), 'google' => 'Google', 'yandex' => 'Yandex', 'telegram' => 'Telegram',
      'bing' => 'Bing', 'instagram' => 'Instagram', 'facebook' => 'Facebook', 'phone' => __('Phone'), 'computer' => __('Computer'), 'web' => __('Website'),
  ] + config('labelstock.locales');
@endphp
<div class="stats">
  <div class="tabs">
    @foreach ($periods as $d)
      <a href="#" wire:click.prevent="$set('days', {{ $d }})" @class(['on' => $days === $d])>{{ $d === 365 ? __('Year') : __(':count days', ['count' => $d]) }}</a>
    @endforeach
  </div>

  <div class="kpis stats-kpis">
    @foreach (['visitors' => __('Visitors'), 'views' => __('Pages opened'), 'listing_views' => __('Batches and items opened'), 'searches' => __('Searches'), 'requests' => __('Requests')] as $key => $label)
      <div class="kpi"><div class="k">{{ $label }}</div><div class="n">{{ $n($t[$key]) }}</div>
        <div class="d">@if ($comparable){{ __('before: :n', ['n' => $n($p[$key])]) }}@if ($p[$key] > 0) · {{ sprintf('%+d%%', round(($t[$key] - $p[$key]) / $p[$key] * 100)) }}@endif @else&nbsp;@endif</div></div>
    @endforeach
  </div>

  <div class="tcard">
    <div class="tcard-head"><div><h2>{{ count($bars) < $days ? __('Visitors per week') : __('Visitors per day') }}</h2>
      <p>{{ __('People only: search bots and your own visits are not counted. One person on two days counts twice.') }}</p></div></div>
    @if ($t['views'] === 0)
      <div class="empty">{{ __('No visits counted in this period yet.') }}</div>
    @else
      @php
        $max = max(array_column($bars, 'visitors')) ?: 1;
        $pow = 10 ** floor(log10($max));
        $top = (int) max(2, collect([1, 2, 5, 10])->map(fn ($f) => $f * $pow)->first(fn ($v) => $v >= $max));
        $every = (int) ceil(count($bars) / 8);
      @endphp
      <div class="vchart" wire:key="chart-{{ $days }}" x-data="{ on: null, x: 0 }" x-on:mouseleave="on = null">
        <div class="vchart-y" aria-hidden="true"><span>{{ $n($top) }}</span><span>{{ $n($top / 2) }}</span><span>0</span></div>
        <div class="vchart-plot" role="group" aria-label="{{ __('Visitors') }}">
          @foreach ($bars as $i => $b)
            <button type="button" class="vbar" aria-label="{{ $b['label'] }}: {{ $n($b['visitors']) }} {{ __('Visitors') }}, {{ $n($b['views']) }} {{ __('Pages opened') }}"
                    x-on:mouseenter="on = {{ $i }}; x = $el.offsetLeft + $el.offsetWidth / 2" x-on:focus="on = {{ $i }}; x = $el.offsetLeft + $el.offsetWidth / 2" x-on:blur="on = null">
              <i style="height:{{ round($b['visitors'] / $top * 100, 2) }}%"></i>
              @if ($i % $every === 0)<em>{{ \Illuminate\Support\Str::before($b['label'], ' ') }}</em>@endif
            </button>
          @endforeach
          @foreach ($bars as $i => $b)
            <div class="vtip" x-show="on === {{ $i }}" x-cloak x-bind:style="{ left: `clamp(70px, ${x}px, calc(100% - 70px))` }"><b>{{ $n($b['visitors']) }}</b> {{ __('Visitors') }}<br><b>{{ $n($b['views']) }}</b> {{ __('Pages opened') }}<small>{{ $b['label'] }}</small></div>
          @endforeach
        </div>
      </div>
      <details class="vtable"><summary>{{ __('Show as a table') }}</summary>
        <table class="adm"><thead><tr><th>{{ __('Date') }}</th><th>{{ __('Visitors') }}</th><th class="keep">{{ __('Pages opened') }}</th></tr></thead>
          <tbody>@foreach (array_reverse($bars) as $b)<tr><td class="mono">{{ $b['label'] }}</td><td>{{ $n($b['visitors']) }}</td><td class="keep">{{ $n($b['views']) }}</td></tr>@endforeach</tbody></table>
      </details>
    @endif
  </div>

  <h2 class="stats-h">{{ __('What they are interested in') }}</h2>
  <div class="stats-grid">
    @foreach ([
        ['listings', __('Batches'), __('Many visitors and no request: check the price and the details.')],
        ['articles', __('Articles'), __('The most read articles.')],
        ['categories', __('Categories'), __('The category page, its batches and items together.')],
        ['items', __('Label items'), __('Item pages with every seller\'s batches.')],
    ] as [$key, $title, $hint])
      <div class="tcard">
        <div class="tcard-head"><div><h2>{{ $title }}</h2><p>{{ $hint }}</p></div></div>
        @if (! $s[$key])<div class="empty">{{ __('Nothing yet.') }}</div>@else
          @php $req = isset($s[$key][0]['requests']); @endphp
          <table class="adm"><thead><tr><th>{{ __('Name') }}</th><th>{{ __('Visitors') }}</th>@if ($req)<th class="keep">{{ __('Requests') }}</th>@endif</tr></thead>
            <tbody>@foreach ($s[$key] as $r)<tr>
              <td>@isset($r['url'])<a href="{{ $r['url'] }}" target="_blank">{{ $r['name'] }}</a>@else{{ $r['name'] }}@endisset
                @if (filled($r['seller'] ?? null))<br><small class="hint">{{ $r['seller'] }}</small>@endif</td>
              <td>{{ $n($r['visitors']) }}</td>@if ($req)<td class="keep">{{ $n($r['requests']) }}</td>@endif</tr>@endforeach</tbody></table>
        @endif
      </div>
    @endforeach

    @foreach ([['searches', __('Searches'), __('What people type into the search box.')], ['searches_without_results', __('Searched, nothing found'), __('What buyers want and nobody sells yet.')]] as [$key, $title, $hint])
      <div class="tcard">
        <div class="tcard-head"><div><h2>{{ $title }}</h2><p>{{ $hint }}</p></div></div>
        @if (! $s[$key])<div class="empty">{{ __('Nothing yet.') }}</div>@else
          <table class="adm"><thead><tr><th>{{ __('Words') }}</th><th>{{ __('Times') }}</th>@if ($key === 'searches')<th class="keep">{{ __('Found') }}</th>@endif</tr></thead>
            <tbody>@foreach ($s[$key] as $r)<tr><td>{{ $r['term'] }}</td><td>{{ $n($r['times']) }}</td>@if ($key === 'searches')<td class="keep">{{ $r['results'] === null ? '—' : $n($r['results']) }}</td>@endif</tr>@endforeach</tbody></table>
        @endif
      </div>
    @endforeach
  </div>

  <h2 class="stats-h">{{ __('Where they come from') }}</h2>
  <div class="stats-grid thirds">
    @foreach (['sources' => __('Came from'), 'pages' => __('Pages'), 'languages' => __('Languages'), 'devices' => __('Devices'), 'channels' => __('Website or Telegram')] as $key => $title)
      <div class="tcard">
        <div class="tcard-head"><div><h2>{{ $title }}</h2></div></div>
        @php $sum = array_sum($s[$key]) ?: 1; @endphp
        <div class="hbars">
          @forelse ($s[$key] as $k => $v)
            <div><span>{{ $names[$k] ?? $k }}</span><b>{{ $n($v) }}</b><i><u style="width:{{ round($v / $sum * 100, 1) }}%"></u></i></div>
          @empty<div class="empty">{{ __('Nothing yet.') }}</div>@endforelse
        </div>
      </div>
    @endforeach
  </div>
</div>

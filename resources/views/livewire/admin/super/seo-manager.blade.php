<div>
  <div class="tabs">
    @foreach (['pages' => __('Pages'), 'categories' => __('Categories'), 'site' => __('Site settings')] as $key => $label)
      <a href="#" wire:click.prevent="$set('tab', '{{ $key }}')" @class(['on' => $tab === $key])>{{ $label }}</a>
    @endforeach
  </div>
  @if ($notice)<div class="flash" style="margin-bottom:14px">{{ $notice }}</div>@endif

  @if ($tab === 'site')
    <form class="tcard" wire:submit="saveSite">
      <div class="tcard-head"><div><h2>{{ __('Site settings') }}</h2>
        <p>{{ __('Used on every public page. Empty fields are left out of the pages.') }}</p></div></div>
      <div class="pad form-grid">
        <div class="field full"><span>{{ __('Share picture') }} <small class="hint">1200 × 630 px</small></span>
          <div class="seo-og">
            @if ($ogUrl)<img src="{{ $ogUrl }}" alt="">@else<i>{{ __('No picture') }}</i>@endif
            <div class="bn-upload">
              <label class="btn btn-ghost btn-sm">{{ __('Choose picture') }}<input type="file" wire:model="ogImage" accept="image/png,image/jpeg,image/webp" hidden></label>
              @if ($ogUrl)<button type="button" class="btn btn-ghost btn-sm" wire:click="dropOgImage">✕ {{ __('Remove') }}</button>@endif
              <span wire:loading wire:target="ogImage" class="hint">{{ __('Uploading…') }}</span>
            </div>
          </div>
          <small class="hint">{{ __('Shown when a link to a page without its own picture is shared in Telegram, Facebook and other apps.') }}</small>
          @error('ogImage') <span class="err">{{ $message }}</span> @enderror</div>
        <label class="field"><span>{{ __('Google Search Console code') }}</span>
          <input class="input mono" wire:model="site.google_verification" placeholder="google-site-verification">
          <small class="hint">{{ __('The code from the HTML tag method; pasting the whole tag works too.') }}</small>
          @error('site.google_verification') <span class="err">{{ $message }}</span> @enderror</label>
        <label class="field"><span>{{ __('Yandex Webmaster code') }}</span>
          <input class="input mono" wire:model="site.yandex_verification" placeholder="yandex-verification">
          <small class="hint">{{ __('The code from the meta tag method; pasting the whole tag works too.') }}</small>
          @error('site.yandex_verification') <span class="err">{{ $message }}</span> @enderror</label>
        <label class="field"><span>{{ __('Google Analytics id') }}</span>
          <input class="input mono" wire:model="site.google_analytics" placeholder="G-XXXXXXXXXX">
          @error('site.google_analytics') <span class="err">{{ $message }}</span> @enderror</label>
        <label class="field"><span>{{ __('Yandex Metrica counter') }}</span>
          <input class="input mono" wire:model="site.yandex_metrica" placeholder="12345678" inputmode="numeric">
          @error('site.yandex_metrica') <span class="err">{{ $message }}</span> @enderror</label>
        <div class="btn-row full"><button class="btn btn-primary btn-sm" type="submit" wire:loading.attr="disabled">{{ __('Save') }}</button></div>
      </div>
    </form>
  @else
    <div @class(['seo-split', 'editing' => $editing !== null])>
      <div class="tcard">
        <div class="tcard-head"><div>
          <h2>{{ $tab === 'pages' ? __('Pages') : __('Categories') }}</h2>
          <p>{{ $tab === 'pages'
              ? __('Own title and description for search results. Empty: the automatic text of that language.')
              : __('Title and description for search results, and an intro text shown at the top of the category page.') }}</p>
        </div></div>
        <table class="adm seo-table">
          <thead><tr><th>{{ $tab === 'pages' ? __('Page') : __('Category') }}</th><th>{{ __('Title') }}</th><th class="more">{{ __('Description') }}</th>@if ($tab === 'categories')<th class="more">{{ __('Intro') }}</th>@endif<th></th></tr></thead>
          <tbody>
            @foreach ($tab === 'pages' ? $pageRows : $categoryRows as $key => $row)
              @php $id = (string) ($row['id'] ?? $key); @endphp
              <tr @class(['on' => $editing === $id])>
                <td>@if ($row['sub'] ?? false)<span class="muted">↳</span> @endif<b>{{ $row['name'] }}</b>@if (isset($row['active']) && ! $row['active']) <span class="muted">· {{ __('hidden') }}</span>@endif</td>
                @foreach (array_filter(['title', 'description', $tab === 'categories' ? 'intro' : null]) as $f)
                  <td @class(['more' => $f !== 'title'])><span class="seo-langs">@foreach ($row[$f] as $l => $ok)<i @class(['ok' => $ok]) title="{{ strtoupper($l) }}">{{ strtoupper($l) }}</i>@endforeach</span></td>
                @endforeach
                <td><button type="button" class="btn btn-ghost btn-sm" wire:click="edit('{{ $id }}')">{{ __('Edit') }}</button></td>
              </tr>
            @endforeach
          </tbody>
        </table>
        <p class="pad hint" style="margin:0">{{ __('Orange letters: the language has its own text. Grey: the automatic text is used.') }}</p>
      </div>

      @if ($editing !== null)
        <form class="tcard" wire:submit="save">
          <div class="tcard-head"><div><h2>{{ __('Edit SEO') }}</h2>
            @if ($url)<p class="mono"><a href="{{ $url }}" target="_blank" rel="noopener">{{ $url }}</a></p>@endif</div></div>
          <div class="pad form-grid">
            <div class="field full seo-ai">
              <span>✦ {{ __('Write with Claude') }}</span>
              <div class="seo-ai-row">
                <input class="input" wire:model="focus" placeholder="{{ __('Focus words (optional), e.g. termo etiketka 58×40 Toshkent') }}">
                <button type="button" class="btn btn-primary btn-sm" wire:click="write" wire:loading.attr="disabled" wire:target="write">
                  <span wire:loading.remove wire:target="write">✦ {{ __('Write texts') }}</span>
                  <span wire:loading wire:target="write">{{ __('Writing…') }}</span>
                </button>
              </div>
              <small class="hint">{{ __('Claude writes the empty fields in all 4 languages from what the page really has (categories, specs, sizes in Stock). Your own texts stay; clear a field to have it written again.') }}</small>
              <x-admin.translate-button :notice="$translateNotice" />
            </div>
            <x-admin.i18n-input model="title" :label="__('Title')" live="all" :placeholder="$autoTitle"
              :hint="__('Up to 60 characters are shown in search results. Empty: :auto', ['auto' => $autoTitle])" />
            <div class="field full seo-count">@foreach ($locales as $l)@php $n = mb_strlen(trim($title[$l] ?? '')); @endphp<i @class(['over' => $n > 60])>{{ strtoupper($l) }} {{ $n }}/60</i>@endforeach</div>
            <x-admin.i18n-input model="description" :label="__('Description')" rows="3" live :placeholder="$autoDescription"
              :hint="__('About 150–160 characters: what the page offers and why to open it.')" />
            <div class="field full seo-count">@foreach ($locales as $l)@php $n = mb_strlen(trim($description[$l] ?? '')); @endphp<i @class(['over' => $n > 160])>{{ strtoupper($l) }} {{ $n }}/160</i>@endforeach</div>
            @if ($tab === 'categories')
              <x-admin.i18n-input model="intro" :label="__('Intro on the category page')" rows="5"
                :hint="__('Plain text, a few sentences for buyers: what the category holds and how to choose. Empty: the short standard line.')" />
            @endif

            @php $uz = array_key_first(config('labelstock.locales')); @endphp
            <div class="field full"><span>{{ __('Search result preview') }} (UZ)</span>
              <div class="serp">
                <small>{{ $url }}</small>
                <b>{{ \Illuminate\Support\Str::limit(trim($title[$uz] ?? '') ?: $autoTitle, 60) }}</b>
                <p>{{ \Illuminate\Support\Str::limit(trim($description[$uz] ?? '') ?: $autoDescription, 160) }}</p>
              </div></div>

            <div class="btn-row full">
              <button class="btn btn-primary btn-sm" type="submit" wire:loading.attr="disabled">{{ __('Save') }}</button>
              <button class="btn btn-ghost btn-sm" type="button" wire:click="cancel">{{ __('Cancel') }}</button>
            </div>
          </div>
        </form>
      @endif
    </div>
  @endif
</div>

<div>
  @if ($notice)<div class="flash" style="margin-bottom:14px">{{ $notice }}</div>@endif

  @if ($editing)
    <div class="bn-editor">
      <form class="tcard" wire:submit="save">
        <div class="tcard-head"><div><h2>{{ $editingId ? __('Edit banner') : __('New banner') }}</h2>
          <p>{{ __('Shown on the home page under the label strip. Write in Uzbek, then fill the other languages.') }}</p></div></div>
        <div class="pad form-grid">
          <div class="field full"><span>{{ __('Type') }} <em>*</em></span>
            <div class="bn-choice">
              @foreach (['promo' => [__('Promo'), __('Free text and a button: offers, news, events')], 'brand' => [__('Brand'), __('A producer or brand: opens its category filtered by it')], 'seller' => [__('Seller'), __('A verified company: opens its listings')]] as $value => [$label, $hint])
                <label @class(['on' => $kind === $value])><input type="radio" wire:model.live="kind" value="{{ $value }}"><b>{{ $label }}</b><small>{{ $hint }}</small></label>
              @endforeach
            </div></div>

          @if ($kind === 'seller')
            <label class="field full"><span>{{ __('Seller') }} <em>*</em></span>
              <select class="select" wire:model.live="seller_id">
                <option value="">—</option>
                @foreach ($sellers as $s)<option value="{{ $s->id }}">{{ $s->name }}@if ($s->city) · {{ $s->city }}@endif</option>@endforeach
              </select>
              <small class="hint">{{ __('Only verified companies. Without a picture the banner shows the company logo.') }}</small>
              @error('seller_id') <span class="err">{{ $message }}</span> @enderror</label>
          @elseif ($kind === 'brand')
            <label class="field full"><span>{{ __('Brand') }} <em>*</em></span>
              <select class="select" wire:model.live="brand_option_id">
                <option value="">—</option>
                @foreach ($brands as $group => $options)
                  <optgroup label="{{ $group }}">
                    @foreach ($options as $o)<option value="{{ $o->id }}">{{ $o->t('value') }}</option>@endforeach
                  </optgroup>
                @endforeach
              </select>
              <small class="hint">{{ __('Brands come from the producer and brand parameters of each category. Upload the brand logo below.') }}</small>
              @error('brand_option_id') <span class="err">{{ $message }}</span> @enderror</label>
          @endif

          <div class="field full"><span>{{ __('Design') }}</span>
            <div class="bn-seg">
              <label @class(['on' => $design === 'template'])><input type="radio" wire:model.live="design" value="template"> {{ __('Template') }}</label>
              <label @class(['on' => $design === 'image'])><input type="radio" wire:model.live="design" value="image"> {{ __('Own picture') }}</label>
            </div></div>

          @if ($design === 'template')
            <div class="field full"><span>{{ __('Colours') }}</span>
              <div class="bn-themes">
                @foreach ($themes as $key => $colors)
                  <label @class(['on' => $theme === $key]) title="{{ $key }}">
                    <input type="radio" wire:model.live="theme" value="{{ $key }}">
                    @if ($colors)<i style="background: {{ $colors[0] }}; color: {{ $colors[1] }}; box-shadow: inset -12px 0 0 {{ $colors[2] }}">Aa</i>
                    @else<i class="custom">✎</i>@endif
                    <small>{{ $key === 'custom' ? __('Own colours') : ucfirst(__($key)) }}</small>
                  </label>
                @endforeach
              </div>
              @if ($theme === 'custom')
                <div class="bn-colors">
                  <label><input type="color" wire:model.live="bg_color"> {{ __('Background') }}</label>
                  <label><input type="color" wire:model.live="fg_color"> {{ __('Text') }}</label>
                  <label><input type="color" wire:model.live="accent_color"> {{ __('Accent and button') }}</label>
                </div>
              @endif
            </div>
          @endif

          <x-admin.i18n-input model="title" :label="__('Title')" required live />
          <x-admin.i18n-input model="text" :label="$design === 'image' ? __('Text (not shown on a picture; for screen readers)') : __('Text')" live />
          @if ($design === 'template')
            <x-admin.i18n-input model="button" :label="__('Button')" :placeholder="__('e.g. See stock')" live />
          @endif
          <x-admin.translate-button :notice="$translateNotice" />

          <div class="field full"><span>
            @if ($design === 'image') {{ __('Picture for computers') }} <em>*</em> <small class="hint">1200 × 400 px (3 : 1)</small>
            @elseif ($kind === 'promo') {{ __('Picture (optional)') }}
            @else {{ __('Logo (optional)') }} @endif</span>
            <div class="bn-upload">
              <label class="btn btn-ghost btn-sm">{{ __('Choose picture') }}<input type="file" wire:model="image" accept="image/png,image/jpeg,image/webp" hidden></label>
              @if ($image || ($preview?->image_path && ! $removeImage))
                <button type="button" class="btn btn-ghost btn-sm" wire:click="dropImage">✕ {{ __('Remove') }}</button>
              @endif
              <span wire:loading wire:target="image" class="hint">{{ __('Uploading…') }}</span>
            </div>
            @error('image') <span class="err">{{ $message }}</span> @enderror</div>
          @if ($design === 'image')
            <div class="field full"><span>{{ __('Picture for phones') }} <small class="hint">800 × 600 px (4 : 3), {{ __('optional') }}</small></span>
              <div class="bn-upload">
                <label class="btn btn-ghost btn-sm">{{ __('Choose picture') }}<input type="file" wire:model="imageMobile" accept="image/png,image/jpeg,image/webp" hidden></label>
                @if ($imageMobile || ($preview?->image_mobile_path && ! $removeMobile))
                  <button type="button" class="btn btn-ghost btn-sm" wire:click="dropMobile">✕ {{ __('Remove') }}</button>
                @endif
              </div>
              @error('imageMobile') <span class="err">{{ $message }}</span> @enderror</div>
          @endif

          <label class="field full"><span>{{ __('Link') }}</span>
            <input class="input mono" wire:model="url" placeholder="https://… {{ __('or') }} /c/labels">
            <small class="hint">
              @if ($kind === 'brand') {{ __('Empty: the catalog filtered by this brand.') }}
              @elseif ($kind === 'seller') {{ __('Empty: this company’s listings.') }}
              @else {{ __('Empty: the banner is not clickable.') }} @endif
            </small>
            @error('url') <span class="err">{{ $message }}</span> @enderror</label>
          <label class="field"><span>{{ __('Starts') }}</span><input class="input mono" type="datetime-local" wire:model="starts_at">
            <small class="hint">{{ __('Empty: at once') }}</small></label>
          <label class="field"><span>{{ __('Ends') }}</span><input class="input mono" type="datetime-local" wire:model="ends_at">
            <small class="hint">{{ __('Empty: no end') }}</small>
            @error('ends_at') <span class="err">{{ $message }}</span> @enderror</label>
          <label class="check full"><input type="checkbox" wire:model="is_active"> {{ __('Show on the site') }}</label>
          <div class="btn-row full">
            <button class="btn btn-primary btn-sm" type="submit" wire:loading.attr="disabled">{{ __('Save') }}</button>
            <button class="btn btn-ghost btn-sm" type="button" wire:click="cancel">{{ __('Cancel') }}</button>
          </div>
        </div>
      </form>

      <aside class="bn-preview">
        <div class="bn-preview-head">{{ __('Preview') }}</div>
        <div class="bn-stage">
          <div class="banner-row" data-count="1"><x-banner :banner="$preview" preview :image="$previewImage" :mobile="$previewMobile" /></div>
        </div>
        <div class="bn-preview-head">{{ __('Beside another banner') }}</div>
        <div class="bn-stage bn-stage-half">
          <div class="banner-row" data-count="half"><x-banner :banner="$preview" preview :image="$previewImage" :mobile="$previewMobile" /></div>
        </div>
      </aside>
    </div>
  @else
    <div class="tcard">
      <div class="tcard-head"><div><h2>{{ __('Banners') }}</h2>
        <p>{{ __('Home page banners: one fills the width, two or three stand side by side, more scroll sideways.') }}</p></div>
        <div class="bn-new">
          <button class="btn btn-primary btn-sm" type="button" wire:click="create('promo')">+ {{ __('Promo') }}</button>
          <button class="btn btn-ghost btn-sm" type="button" wire:click="create('brand')">+ {{ __('Brand') }}</button>
          <button class="btn btn-ghost btn-sm" type="button" wire:click="create('seller')">+ {{ __('Seller') }}</button>
        </div></div>
      @forelse ($banners as $b)
        <div class="bn-row" wire:key="bn-{{ $b->id }}">
          <div class="bn-thumb"><div class="banner-row" data-count="thumb"><x-banner :banner="$b" preview /></div></div>
          <div class="bn-info">
            <b>{{ $b->t('title') }}</b>
            <span class="hint">{{ __(ucfirst($b->kind)) }} · {{ $b->design === 'image' ? __('Own picture') : __('Template') }}
              @if ($b->starts_at || $b->ends_at) · {{ $b->starts_at?->format('d.m.Y') ?? '…' }} – {{ $b->ends_at?->format('d.m.Y') ?? '…' }}@endif</span>
            <span class="bn-state {{ $b->state() }}">{{ ['live' => __('On the site'), 'scheduled' => __('Scheduled'), 'ended' => __('Ended'), 'off' => __('Off')][$b->state()] }}</span>
            <span class="mono hint">{{ number_format($b->views, 0, '.', ' ') }} {{ __('views') }} · {{ number_format($b->clicks, 0, '.', ' ') }} {{ __('clicks') }}
              @if ($b->views) · {{ number_format($b->clicks / $b->views * 100, 1) }}% @endif</span>
          </div>
          <div class="bn-acts">
            <button class="btn btn-ghost btn-sm" type="button" wire:click="move({{ $b->id }}, -1)" title="{{ __('Up') }}" @disabled($loop->first)>↑</button>
            <button class="btn btn-ghost btn-sm" type="button" wire:click="move({{ $b->id }}, 1)" title="{{ __('Down') }}" @disabled($loop->last)>↓</button>
            <button class="btn btn-ghost btn-sm" type="button" wire:click="toggle({{ $b->id }})">{{ $b->is_active ? __('Turn off') : __('Turn on') }}</button>
            <button class="btn btn-ghost btn-sm" type="button" wire:click="edit({{ $b->id }})">{{ __('Edit') }}</button>
            <button class="btn btn-ghost btn-sm" type="button" wire:click="delete({{ $b->id }})" wire:confirm="{{ __('Delete this banner?') }}">✕</button>
          </div>
        </div>
      @empty
        <p class="pad hint">{{ __('No banners yet. Start with a promo, a brand or a seller.') }}</p>
      @endforelse
    </div>
  @endif
</div>

<div class="split">
  <div class="tcard">
    <div class="tcard-head"><div><h2>{{ __('Image gallery') }}</h2>
      <p>{{ __('Product photos for printers, PDAs, scanners and other sale categories. You assign them to items; sellers can’t upload pictures, so the same model from different resellers looks the same.') }}</p></div></div>
    <div class="pad filters">
      <input class="input" type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('Search by model…') }}">
      <select class="input" wire:model.live="filter">
        <option value="">{{ __('All categories') }}</option>
        @foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->t('name') }}</option>@endforeach
      </select>
    </div>
    @if ($images->isEmpty())
      <div class="empty">{{ __('No photos yet. Upload the first ones on the right.') }}</div>
    @else
      <div class="gallery-grid pad">
        @foreach ($images as $img)
          <figure class="g-item" wire:key="g-{{ $img->id }}">
            <img src="{{ $img->url() }}" alt="{{ $img->title }}" loading="lazy">
            <figcaption>
              <input class="g-title" value="{{ $img->title }}" maxlength="150" wire:change="rename({{ $img->id }}, $event.target.value)" aria-label="{{ __('Model / title') }}">
              <span class="mono">{{ $img->category?->t('name') ?? __('Any category') }} · {{ trans_choice(':count item|:count items', $img->listings_count) }}</span>
              <button class="act act-no" wire:click="delete({{ $img->id }})"
                      wire:confirm="{{ $img->listings_count ? __('This photo is used by :count items. Delete it and remove it from them?', ['count' => $img->listings_count]) : __('Delete this photo?') }}">{{ __('Delete') }}</button>
            </figcaption>
          </figure>
        @endforeach
      </div>
      <div class="pad">{{ $images->links('admin.partials.pager') }}</div>
    @endif
  </div>

  <form class="tcard" wire:submit="upload">
    <div class="tcard-head"><div><h2>{{ __('Add photos') }}</h2><p>{{ __('PNG, JPG or WebP, up to 2 MB each, at least 200 px. Several photos of one model at once.') }}</p></div></div>
    @if ($notice) <div class="pad" style="padding-bottom:0"><div class="flash">{{ $notice }}</div></div> @endif
    <div class="pad form-grid">
      <label class="field full"><span>{{ __('Model / title') }} <em>*</em></span>
        <input class="input" wire:model="title" maxlength="150" placeholder="{{ __('e.g. Zebra ZT230') }}">
        @error('title') <span class="err">{{ $message }}</span> @enderror</label>
      <label class="field full"><span>{{ __('Category') }}</span>
        <select class="input" wire:model="category_id">
          <option value="">{{ __('Any category') }}</option>
          @foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->t('name') }}</option>@endforeach
        </select></label>
      <label class="field full"><span>{{ __('Photos') }} <em>*</em></span>
        <input type="file" wire:model="photos" multiple accept="image/png,image/jpeg,image/webp">
        <div wire:loading wire:target="photos" class="mono" style="font-size:12px">{{ __('Uploading…') }}</div>
        @error('photos') <span class="err">{{ $message }}</span> @enderror
        @error('photos.*') <span class="err">{{ $message }}</span> @enderror</label>
      @if ($photos && ! $errors->has('photos.*'))
        <div class="full gallery-grid small">
          @foreach ($photos as $p)<img src="{{ $p->temporaryUrl() }}" alt="">@endforeach
        </div>
      @endif
      <div class="btn-row full"><button class="btn btn-primary btn-sm" type="submit" @disabled(! $photos)>{{ __('Add to gallery') }}</button></div>
    </div>
  </form>
</div>

<div class="params-page">
  <div class="params-bar">
    <label class="search search-sm">
      <x-admin.icon name="search" />
      <input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('Find a parameter or value…') }}">
    </label>
    <div class="pills">
      <button type="button" wire:click="$set('categorySlug', '')" @class(['pill', 'on' => $categorySlug === ''])>{{ __('All') }}</button>
      @foreach ($tops as $top)
        <button type="button" wire:click="$set('categorySlug', '{{ $top->slug }}')" @class(['pill', 'on' => $categorySlug === $top->slug])>
          <x-cat-icon :slug="$top->slug" /> {{ $top->t('name') }}</button>
      @endforeach
    </div>
    <span class="muted mono" style="font-size:12px">{{ trans_choice(':count parameter|:count parameters', $total, ['count' => $total]) }}</span>
  </div>

  @forelse ($categories as $row)
    @php $c = $row['category']; @endphp
    <section class="tcard params-cat" wire:key="pc-{{ $c->id }}">
      <div class="tcard-head">
        <h2><x-cat-icon :slug="$c->slug" :parent="$c->parent?->slug" />
          @if ($c->parent)<span class="muted">{{ $c->parent->t('name') }} ›</span>@endif {{ $c->t('name') }}</h2>
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.categories.attributes', $c) }}" wire:navigate>{{ __('Add or edit parameters') }} →</a>
      </div>
      @if ($row['attributes']->isEmpty())
        <p class="pad muted">{{ $c->parent ? __('Only the parent category\'s parameters.') : __('No parameters yet.') }}</p>
      @else
        <div class="params-list">
          @foreach ($row['attributes'] as $a)
            <div class="param" wire:key="pa-{{ $a->id }}">
              <div class="param-head">
                <a class="param-name" href="{{ route('admin.categories.attributes', ['category' => $c, 'edit' => $a->id]) }}" wire:navigate>{{ $a->t('name') }}</a>
                <code>{{ $a->code }}</code>
                <span class="param-type">{{ $a->type->label() }}@if ($a->unit) · {{ __($a->unit) }}@endif</span>
                <span class="param-flags">
                  @if ($a->is_required)<span class="badge badge-warn" title="{{ __('Required') }}">{{ __('Required') }}</span>@endif
                  @if ($a->is_filterable)<span class="badge badge-info">{{ __('Filter') }}</span>@endif
                  @if ($a->in_name)<span class="badge badge-accent">★ {{ __('Name') }} {{ $a->name_order }}</span>@endif
                </span>
              </div>
              @if ($a->type->hasOptions())
                <div class="param-values">
                  @forelse ($a->options as $o)
                    <span @class(['val', 'hit' => $search !== '' && str_contains(mb_strtolower($o->t('value')), mb_strtolower($search))])>
                      {{ $o->t('value') }}@if ($used[$o->id] ?? 0)<i title="{{ __('Listings using it') }}">{{ $used[$o->id] }}</i>@endif</span>
                  @empty
                    <span class="muted">{{ __('No values yet.') }}</span>
                  @endforelse
                </div>
              @else
                <div class="param-values muted">{{ match ($a->type->value) {
                    'number' => __('Any number').($a->unit ? ' ('.__($a->unit).')' : ''),
                    'size' => __('Width × height, mm'),
                    'shape' => __('From the label shape library'),
                    default => __('Free text'),
                } }}</div>
              @endif
            </div>
          @endforeach
        </div>
      @endif
    </section>
  @empty
    <div class="tcard pad muted">{{ __('Nothing found.') }}</div>
  @endforelse
</div>

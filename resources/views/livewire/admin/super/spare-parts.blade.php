<div class="sp">
  <p class="hint" style="margin:0 0 14px">{{ __('Sellers list spare parts and accessories; here you confirm which device models each one fits. Buyers then see “Fits” on the part and “Spare parts” on every listing of that model.') }}</p>

  <div class="sp-bar">
    <div class="tabs">
      @foreach (['todo' => __('Not matched').' ('.$counts['todo'].')', 'matched' => __('Matched').' ('.$counts['matched'].')', 'all' => __('All')] as $key => $label)
        <a href="#" wire:click.prevent="$set('show', '{{ $key }}')" @class(['on' => $show === $key])>{{ $label }}</a>
      @endforeach
    </div>
    <input class="input" style="height:38px;max-width:260px" wire:model.live.debounce.400ms="q" placeholder="{{ __('Search') }}">
  </div>

  <div class="tcard">
    @forelse ($parts as $part)
      <div class="sp-row" wire:key="part-{{ $part->id }}">
        <div class="sp-head">
          <div style="min-width:0">
            <b>{{ $part->t('name') }}</b>
            <x-admin.status :status="$part->status" />
            <div class="hint" style="font-size:12.5px">{{ $part->seller?->name }}
              @if ($d = $part->values->first(fn ($v) => $v->attribute?->code === 'description')?->value_text) · {{ \Illuminate\Support\Str::limit($d, 140) }}@endif</div>
            <div class="sp-fits">
              @forelse ($part->fits as $fit)
                <span class="chip">{{ $fit->label() }} <button type="button" wire:click="unlink({{ $fit->id }})" title="{{ __('Remove') }}">×</button></span>
              @empty
                <span class="hint" style="font-size:12.5px">{{ __('No models yet.') }}</span>
              @endforelse
            </div>
          </div>
          <button class="btn btn-sm {{ $open === $part->id ? 'btn-ghost' : 'btn-primary' }}" wire:click="toggle({{ $part->id }})">{{ $open === $part->id ? __('Close') : __('Match models') }}</button>
        </div>

        @if ($open === $part->id)
          <div class="sp-panel">
            @if ($suggest->isNotEmpty())
              <div class="sp-label">{{ __('Suggested (named in the part’s text)') }}</div>
              <div class="sp-models">
                @foreach ($suggest as $m)
                  <button type="button" class="sp-model" wire:click="link('{{ $m['key'] }}')">+ {{ $m['brand'] }} <b>{{ $m['model'] }}</b> <small>{{ $m['count'] }}</small></button>
                @endforeach
              </div>
            @endif

            <div class="sp-label">{{ __('Find a model on LabelStock') }}</div>
            <input class="input" wire:model.live.debounce.300ms="find" placeholder="{{ __('Brand or model, e.g. Urovo DT50') }}">
            @if ($find !== '')
              <div class="sp-models">
                @forelse ($found as $m)
                  <button type="button" class="sp-model" wire:click="link('{{ $m['key'] }}')">+ {{ $m['brand'] }} <b>{{ $m['model'] }}</b> <small>{{ $m['count'] }}</small></button>
                @empty
                  <span class="hint">{{ __('No device listing has this model. Add it below.') }}</span>
                @endforelse
              </div>
            @endif

            <div class="sp-label">{{ __('Or add a model that is not listed yet') }}</div>
            <div class="sp-manual">
              <select class="input" wire:model="manual.category_id">
                <option value="">{{ __('Device') }}…</option>
                @foreach ($devices as $dev)<option value="{{ $dev->id }}">{{ $dev->t('name') }}</option>@endforeach
              </select>
              <input class="input" wire:model="manual.brand" placeholder="{{ __('Brand') }}">
              <input class="input" wire:model="manual.model" placeholder="{{ __('Model') }}" wire:keydown.enter="addManual">
              <button class="btn btn-sm btn-primary" wire:click="addManual">{{ __('Add') }}</button>
            </div>
            @error('manual.category_id') <span class="err">{{ $message }}</span> @enderror
            @error('manual.brand') <span class="err">{{ $message }}</span> @enderror
            @error('manual.model') <span class="err">{{ $message }}</span> @enderror
          </div>
        @endif
      </div>
    @empty
      <p class="pad hint">{{ $show === 'todo' ? __('Every spare part is matched.') : __('No spare parts yet.') }}</p>
    @endforelse
    <div class="pad">{{ $parts->links('admin.partials.pager') }}</div>
  </div>
</div>

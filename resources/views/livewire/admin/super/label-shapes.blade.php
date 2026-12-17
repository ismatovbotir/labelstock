<div @class(['split', 'split-editor' => $type === 'custom'])>
  <div class="tcard">
    <div class="tcard-head">
      <div><h2>{{ __('Shape library') }}</h2><p>{{ __('A shape is only the form. Sellers choose it and give the size, labels across and gap on each listing.') }}</p></div>
    </div>
    @error('delete') <div class="pad err">{{ $message }}</div> @enderror
    <div class="pad">
      @if ($shapes->isEmpty())
        <div class="empty">{{ __('No shapes yet.') }}</div>
      @else
        <div class="shape-grid">
          @foreach ($shapes as $s)
            <div @class(['shape-card', 'off' => ! $s->is_active]) wire:key="shape-{{ $s->id }}">
              <div class="shape-stage">
                <x-admin.label-layout :shape="$s" :w="$s->hasSingleSize() ? 40 : ($s->width_mm ?: 60)" :h="$s->height_mm ?: 40" :rows="1" :liner="false" :dims="false" />
              </div>
              <div class="nm">{{ $s->label() }}</div>
              <div class="sp">{{ $s->type->label() }}@if ($s->corner_radius_mm) · R{{ rtrim(rtrim(number_format($s->corner_radius_mm, 2), '0'), '.') }} mm @endif</div>
              <div class="acts" style="justify-content:flex-start">
                <button class="act act-view" wire:click="edit({{ $s->id }})">{{ __('Edit') }}</button>
                <button class="act act-no" wire:click="toggle({{ $s->id }})">{{ $s->is_active ? __('Hide') : __('Show') }}</button>
                <button class="act act-no" wire:click="delete({{ $s->id }})" wire:confirm="{{ __('Delete this shape?') }}" title="{{ __('Delete') }}">×</button>
              </div>
            </div>
          @endforeach
        </div>
      @endif
    </div>
  </div>

  <form class="tcard" wire:submit="save">
    <div class="tcard-head"><div><h2>{{ $editingId ? __('Edit shape') : __('New shape') }}</h2><p>{{ __('Preview at a sample size; the real size is set on each listing.') }}</p></div></div>
    <div class="pad form-grid">
      @unless ($type === 'custom')
      <div class="full shape-stage lg">
        <x-admin.label-layout :type="$type" :r="$num($corner_radius_mm, 0)" :path="$previewPath"
            :pw="$num($path_width, 60)" :ph="$num($path_height, 40)"
            :w="$type === 'custom' ? $num($path_width, 60) : (in_array($type, ['circle', 'square'], true) ? 40 : 60)" :h="$type === 'custom' ? $num($path_height, 40) : 40"
            :rows="1" :liner="false" :dims="false" />
      </div>
      @endunless
      <label class="field full"><span>{{ __('Type') }} <em>*</em></span>
        <select class="select" wire:model.live="type">
          @foreach ($types as $t) <option value="{{ $t->value }}">{{ $t->label() }}</option> @endforeach
        </select></label>
      @if ($type === 'rounded')
        <label class="field"><span>{{ __('Corner radius') }} <em>*</em></span>
          <div class="input-unit"><input class="input" type="number" step="0.1" wire:model.live.debounce.250ms="corner_radius_mm"><b>mm</b></div>
          @error('corner_radius_mm') <span class="err">{{ $message }}</span> @enderror</label>
      @endif
      @if ($type === 'custom')
        @include('livewire.admin.super.partials.shape-editor')
        @error('outline.points') <span class="err full">{{ $message }}</span> @enderror
        @error('outline.*') <span class="err full">{{ __('Check the outline points and holes.') }}</span> @enderror
        <label class="field"><span>{{ __('Drawing box width') }}</span>
          <input class="input" type="number" step="0.1" wire:model.live.debounce.250ms="path_width">
          @error('path_width') <span class="err">{{ $message }}</span> @enderror</label>
        <label class="field"><span>{{ __('Drawing box height') }}</span>
          <input class="input" type="number" step="0.1" wire:model.live.debounce.250ms="path_height">
          @error('path_height') <span class="err">{{ $message }}</span> @enderror</label>
        <details class="full se-advanced">
          <summary>{{ __('SVG path (advanced)') }}</summary>
          <textarea class="textarea mono" rows="3" wire:model.live.debounce.600ms="svg_path" x-on:input="$wire.outline = null"
                    placeholder="M8 0 H52 L60 8 V32 L52 40 H8 L0 32 V8 Z"></textarea>
          <small>{{ __('Built from the editor. Typing here detaches the editor until you open the path in it again.') }}</small>
          @error('svg_path') <span class="err">{{ $message }}</span> @enderror
          @unless ($previewPathOk) <span class="err">{{ __('Only path commands and numbers are allowed.') }}</span> @endunless
        </details>
      @endif
      <x-admin.i18n-input model="names" :label="__('Name')" required placeholder="Masalan: Yumaloq burchakli (R2)" />
      <x-admin.translate-button :notice="$translateNotice" />
      <label class="check full"><input type="checkbox" wire:model="is_active"> {{ __('Available to sellers') }}</label>
      <div class="btn-row full">
        <button class="btn btn-primary btn-sm" type="submit">{{ $editingId ? __('Save changes') : __('Add shape') }}</button>
        @if ($editingId) <button class="btn btn-ghost btn-sm" type="button" wire:click="cancel">{{ __('Cancel') }}</button> @endif
      </div>
    </div>
  </form>
</div>

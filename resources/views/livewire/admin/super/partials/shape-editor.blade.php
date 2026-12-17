{{-- Visual outline editor for custom die-cuts. Alpine draws it; Livewire gets outline/box/path via entangle. --}}
<div class="shape-editor full" wire:ignore
     x-data="shapeEditor($wire.entangle('outline'), $wire.entangle('path_width'), $wire.entangle('path_height'), $wire.entangle('svg_path'))">
  <div class="se-bar">
    <button type="button" class="se-btn" @click="undo()" :disabled="!history.length" title="Ctrl+Z">↶ {{ __('Undo') }}</button>
    <span class="se-sep"></span>
    <button type="button" class="se-btn" @click="addHole()" :disabled="!outline">◯ {{ __('Add hole') }}</button>
    <button type="button" class="se-btn" @click="flipX()" :disabled="!outline" title="{{ __('Mirror left ↔ right') }}">⇋ {{ __('Mirror') }}</button>
    <button type="button" class="se-btn" @click="flipY()" :disabled="!outline" title="{{ __('Flip top ↕ bottom') }}">⇅ {{ __('Flip') }}</button>
    <button type="button" class="se-btn" @click="rotate()" :disabled="!outline">⟳ 90°</button>
    <button type="button" class="se-btn" @click="fitBox()" :disabled="!outline" title="{{ __('Shrink the box around the shape') }}">⊡ {{ __('Fit box') }}</button>
    <button type="button" class="se-btn" @click="reset()">▭ {{ __('Start from rectangle') }}</button>
    <label class="se-snap">{{ __('Snap') }}
      <select x-model.number="snap"><option value="0.1">0.1</option><option value="0.25">0.25</option><option value="0.5">0.5</option><option value="1">1</option></select> mm</label>
  </div>

  <template x-if="!outline">
    <div class="se-hand">
      <span>{{ __('This outline was typed as an SVG path.') }}</span>
      <button type="button" class="se-btn" @click="importPath()">{{ __('Open in the editor') }}</button>
    </div>
  </template>

  <div class="se-stage" x-ref="stage" tabindex="0" x-html="markup()"
       @pointerdown="down($event)" @pointermove="move($event)" @pointerup="up()" @pointercancel="up()"
       @dblclick="dbl($event)" @keydown="key($event)"></div>

  <div class="se-props" x-show="item()" x-cloak>
    <template x-if="item()">
      <div class="se-row">
        <b x-text="sel.kind === 'pt' ? '{{ __('Point') }} ' + (sel.i + 1) : '{{ __('Hole') }} ' + (sel.i + 1)"></b>
        <label>X <input type="number" step="any" :value="item().x" @change="setProp('x', $event.target.value)"> mm</label>
        <label>Y <input type="number" step="any" :value="item().y" @change="setProp('y', $event.target.value)"> mm</label>
        <template x-if="sel.kind === 'pt'">
          <label>{{ __('Corner radius') }} <input type="number" step="0.1" min="0" :value="item().r" @change="setProp('r', $event.target.value)"> mm</label>
        </template>
        <template x-if="sel.kind === 'hole'">
          <label>Ø <input type="number" step="0.1" min="0.1" :value="item().d" @change="setProp('d', $event.target.value)"> mm</label>
        </template>
        <button type="button" class="se-btn danger" @click="removeSelected()" :disabled="sel.kind === 'pt' && outline.points.length <= 3">{{ __('Delete') }}</button>
      </div>
    </template>
  </div>

  <p class="se-help">{{ __('Drag a point to move it. Click an edge to add a point. Double-click a point to remove it. Arrow keys nudge the selected point (Shift: ×10).') }}</p>
</div>

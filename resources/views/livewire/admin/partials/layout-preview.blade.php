{{--
  Live drawings at the top of the form: (1) labels across the liner, one row divided into
  columns, in the liner colour; (2) the roll from the side with the core.
--}}
@if ($this->fields->contains('type', \App\Enums\AttributeType::Size))
  <div class="full">
    @if ($p = $this->layoutPreview)
      <div @class(['drawings' => $p['roll']])>
        <div>
          <div class="layout-stage">
            <x-admin.label-layout :shape="$p['shape']" :w="$p['w']" :h="$p['h']" :across="$p['across']" :gap="$p['gap']" :liner-color="$p['liner']" :face="$p['face'] ?? null" />
          </div>
          <div class="layout-caption">{{ $p['caption'] }}</div>
        </div>
        @if ($p['roll'])
          <div>
            <div class="layout-stage"><x-admin.label-roll :roll="$p['roll']" :label-h="$p['h']" /></div>
            <div class="layout-caption">{{ $p['roll']['caption'] }}</div>
          </div>
        @endif
      </div>
      @if ($p['seal'] ?? null)
        <div class="layout-stage seal-stage"><x-admin.seal-design :seal="$p['seal']" /></div>
        <div class="layout-caption">{{ $p['seal']['caption'] }}</div>
      @endif
    @else
      <div class="layout-stage layout-empty">{{ __('Enter the size to see the label.') }}</div>
    @endif
  </div>
@elseif ($this->fields->contains('code', 'paper_width'))
  {{-- Thermal paper: the roll and its paper with marks, notches, holes, perforation. --}}
  <div class="full">
    @if ($pp = $this->paperPreview)
      <div class="layout-stage paper-stage"><x-admin.paper-roll :paper="$pp" /></div>
      <div class="layout-caption">{{ $pp['caption'] }}</div>
    @else
      <div class="layout-stage layout-empty">{{ __('Enter the width to see the roll.') }}</div>
    @endif
  </div>
@elseif ($this->fields->contains('code', 'ribbon_type'))
  {{-- Ribbons: the roll in its colour, ribbon and core widths, core notches. --}}
  <div class="full">
    @if ($rp = $this->ribbonPreview)
      <div class="drawings">
        <div><div class="layout-stage paper-stage"><x-admin.ribbon-3d :ribbon="$rp" /></div></div>
        <div><div class="layout-stage paper-stage"><x-admin.ribbon-roll :ribbon="$rp" /></div></div>
      </div>
      <div class="layout-caption">{{ $rp['caption'] }}</div>
    @else
      <div class="layout-stage layout-empty">{{ __('Enter the width to see the roll.') }}</div>
    @endif
  </div>
@endif

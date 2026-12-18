{{--
  Thermal-transfer ribbon roll (mm, to scale), 2026-12-18: the roll from the front in the ribbon colour (ribbon width ×
  outer Ø), the core behind it at its own width with its notch(es) cut into the end(s), and the roll from the end (core
  hole and notch). $ribbon comes from App\Support\RibbonDrawing::build(). Shares the paper roll's styles.
  :dims = true (ribbon width bold, core width, Ø), 'compact' (cards: the widths only, bigger type), false (none).
--}}
@props(['ribbon', 'dims' => true])
@php
    $compact = $dims === 'compact';
    $full = $dims && ! $compact;
    $W = (float) $ribbon['width'];
    $CW = (float) $ribbon['coreWidth'];
    $D = (float) $ribbon['outer'];
    $Dc = (float) $ribbon['coreOuter'];
    $Di = (float) $ribbon['core'];
    // The core's ends stick out past the ribbon; drawn at least 3 mm so they (and their notches) can be seen.
    $over = max(($CW - $W) / 2, 3.0);
    $CWd = $W + 2 * $over;                                // drawn core width
    $Fw = $CWd;                                           // front view width
    $big = max($Fw, $D);
    $pad = $big * 0.08;
    $font = max($big * ($compact ? 0.1 : 0.065), 3.5);
    $top = $pad + ($dims ? $font * 2 : 0);               // room for the ribbon width
    $x0 = $pad;
    $cx = $x0 + $Fw / 2;
    $cy = $top + $D / 2;
    $gap = $pad + $font * 1.2;
    $ex = $x0 + $Fw + $gap + $D / 2;                      // end view centre
    $vbW = $ex + $D / 2 + $pad;
    // Room for the label under the end view ("Ø≈69 mm · core Ø25.4"), about 0.55 em a character.
    $endLabel = $dims && ! $compact ? (($ribbon['known'] ? 'Ø≈'.round($D).' mm · ' : '').__('core').' Ø'.$Di) : '';
    $vbW = max($vbW, $ex + mb_strlen($endLabel) * $font * 0.9 * 0.3 + $pad);
    $vbH = $cy + $D / 2 + ($dims ? $font * 2.6 : 0) + $pad;
    $fmt = fn ($v) => rtrim(rtrim(number_format($v, 1, '.', ''), '0'), '.');
    $id = 'r'.substr(md5(json_encode($ribbon)), 0, 6);
    // Notch: a slot cut straight across the core's end along a diameter (open at the end), so the wall is cut at two
    // opposite points. Front view: seen through, a gap across the middle of the core end; end view: the ring cut on
    // both sides on one line through the centre. Only in the part of the core outside the ribbon.
    $nd = min(4.0, $over * 0.85);                         // along the core, mm
    $nh = max(2.5, $Dc * 0.13);                           // slot width, mm
    $coreL = $cx - $CWd / 2; $coreR = $cx + $CWd / 2;
@endphp
<svg viewBox="0 0 {{ $vbW }} {{ $vbH }}" class="paper-roll ribbon-roll" role="img" aria-label="{{ __('Ribbon roll') }}: {{ $ribbon['caption'] }}">
  <defs>
    <linearGradient id="{{ $id }}-shade" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0" stop-color="#fff" stop-opacity=".28" /><stop offset=".3" stop-color="#fff" stop-opacity=".06" />
      <stop offset=".7" stop-color="#000" stop-opacity=".05" /><stop offset="1" stop-color="#000" stop-opacity=".3" />
    </linearGradient>
  </defs>

  {{-- front view: the core behind, the wound ribbon in its colour, notches cut into the core ends --}}
  <rect @class(['core', 'plastic' => $ribbon['plastic']]) x="{{ $coreL }}" y="{{ $cy - $Dc / 2 }}" width="{{ $CWd }}" height="{{ $Dc }}" />
  <rect x="{{ $coreL }}" y="{{ $cy - $Dc / 2 }}" width="{{ $CWd }}" height="{{ $Dc }}" fill="url(#{{ $id }}-shade)" />
  @if ($ribbon['notch'])
    {{-- the slot across the diameter: through both walls, so the background shows through --}}
    <rect class="gap-cut" x="{{ $coreL - 0.3 }}" y="{{ $cy - $nh / 2 }}" width="{{ $nd + 0.3 }}" height="{{ $nh }}" />
    @if ($ribbon['notch'] === 'both')
      <rect class="gap-cut" x="{{ $coreR - $nd }}" y="{{ $cy - $nh / 2 }}" width="{{ $nd + 0.3 }}" height="{{ $nh }}" />
    @endif
  @endif
  <rect class="roll-body" x="{{ $cx - $W / 2 }}" y="{{ $cy - $D / 2 }}" width="{{ $W }}" height="{{ $D }}" rx="{{ min(1.5, $D * 0.02) }}"
        fill="{{ $ribbon['fill'] }}" style="stroke: {{ $ribbon['stroke'] }}" />
  <rect x="{{ $cx - $W / 2 }}" y="{{ $cy - $D / 2 }}" width="{{ $W }}" height="{{ $D }}" fill="url(#{{ $id }}-shade)" />

  {{-- end view: wound ribbon, core ring with its notch, hole --}}
  <circle class="end" cx="{{ $ex }}" cy="{{ $cy }}" r="{{ $D / 2 }}" fill="{{ $ribbon['fill'] }}" style="stroke: {{ $ribbon['stroke'] }}" />
  @for ($i = 1; $i <= 3; $i++)
    @php $r = $Dc / 2 + ($D / 2 - $Dc / 2) * $i / 4; @endphp
    <circle class="ring" cx="{{ $ex }}" cy="{{ $cy }}" r="{{ $r }}" @unless ($ribbon['light']) style="stroke: rgba(255,255,255,.14)" @endunless />
  @endfor
  <circle @class(['core', 'plastic' => $ribbon['plastic']]) cx="{{ $ex }}" cy="{{ $cy }}" r="{{ $Dc / 2 }}" />
  <circle class="hole" cx="{{ $ex }}" cy="{{ $cy }}" r="{{ $Di / 2 }}" />
  @if ($ribbon['notch'])
    {{-- the slot along a diameter: the core ring is cut on the left and on the right, on one line through the centre --}}
    @php $wall = ($Dc - $Di) / 2; @endphp
    <rect class="gap-cut" x="{{ $ex - $Dc / 2 - 0.2 }}" y="{{ $cy - $nh / 2 }}" width="{{ $wall + 0.4 }}" height="{{ $nh }}" />
    <rect class="gap-cut" x="{{ $ex + $Di / 2 - 0.2 }}" y="{{ $cy - $nh / 2 }}" width="{{ $wall + 0.4 }}" height="{{ $nh }}" />
    <line class="notch-axis" x1="{{ $ex - $Dc / 2 - 1.5 }}" y1="{{ $cy }}" x2="{{ $ex + $Dc / 2 + 1.5 }}" y2="{{ $cy }}" />
  @endif

  @if ($dims)
    @php $ty = $top - $font * 0.9; $by = $cy + $D / 2 + $font * 0.9; @endphp
    <g class="dimline">
      {{-- ribbon width, above --}}
      <line x1="{{ $cx - $W / 2 }}" y1="{{ $ty }}" x2="{{ $cx + $W / 2 }}" y2="{{ $ty }}" />
      <line x1="{{ $cx - $W / 2 }}" y1="{{ $ty - $font * 0.4 }}" x2="{{ $cx - $W / 2 }}" y2="{{ $ty + $font * 0.4 }}" />
      <line x1="{{ $cx + $W / 2 }}" y1="{{ $ty - $font * 0.4 }}" x2="{{ $cx + $W / 2 }}" y2="{{ $ty + $font * 0.4 }}" />
      @if ($full || abs($CW - $W) >= 0.5)
        {{-- core width, below --}}
        <line x1="{{ $coreL }}" y1="{{ $by }}" x2="{{ $coreR }}" y2="{{ $by }}" />
        <line x1="{{ $coreL }}" y1="{{ $by - $font * 0.4 }}" x2="{{ $coreL }}" y2="{{ $by + $font * 0.4 }}" />
        <line x1="{{ $coreR }}" y1="{{ $by - $font * 0.4 }}" x2="{{ $coreR }}" y2="{{ $by + $font * 0.4 }}" />
      @endif
    </g>
    <text class="dim key" x="{{ $cx }}" y="{{ $ty - $font * 0.45 }}" font-size="{{ $font * 1.1 }}" text-anchor="middle">{{ $fmt($W) }} mm</text>
    @if ($full || abs($CW - $W) >= 0.5)
      <text class="dim" x="{{ $cx }}" y="{{ $by + $font * 1.35 }}" font-size="{{ $font * 0.9 }}" text-anchor="middle">{{ __('core') }} {{ $fmt($CW) }} mm</text>
    @endif
    @if ($full)
      <text class="dim" x="{{ $ex }}" y="{{ $by + $font * 1.35 }}" font-size="{{ $font * 0.9 }}" text-anchor="middle">@if ($ribbon['known'])Ø≈{{ $fmt(round($D)) }} mm · @endif{{ __('core') }} Ø{{ $fmt($Di) }}</text>
    @endif
  @endif
</svg>

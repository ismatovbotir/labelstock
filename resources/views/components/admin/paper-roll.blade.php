{{--
  Thermal paper roll (mm, to scale): the roll standing on its end (outer Ø × width), the core seen from the top, and
  the paper running off to the right with the black marks, side notches, holes and perforation at their step.
  $paper comes from App\Support\PaperDrawing::build().
--}}
@props(['paper', 'dims' => true])
@php
    $W = (float) $paper['width'];
    $D = (float) $paper['outer'];
    $e = $D * 0.16;                                    // top face seen at an angle
    $k = $e / ($D / 2);
    $big = max($W, $D);
    $pad = $big * 0.12;
    $font = max($big * 0.075, 3.5);
    $step = $paper['step'];
    $S = $step ? max($D * 1.3, min($step * 2.4, $D * 2.8)) : $D * 1.4; // paper shown off the roll
    $x0 = $pad + ($dims ? $font * 1.8 : 0);
    $y0 = $pad + ($dims ? $font * 1.8 : 0);
    $cx = $x0 + $D / 2; $cyTop = $y0 + $e;
    $xs = $x0 + $D * 0.55;                              // the paper leaves from the roll's front
    $ys = $cyTop + $e * 0.75;
    $xEnd = $xs + $S;
    $vbW = max($xEnd, $x0 + $D) + $pad;
    $vbH = $ys + $W + $e + $pad + ($dims ? $font * 1.6 : 0);
    $ro = $paper['coreOuter'] / 2; $ri = $paper['core'] ? $paper['core'] / 2 : $ro * 0.55;
    $fmt = fn ($v) => rtrim(rtrim(number_format($v, 1, '.', ''), '0'), '.');
    $id = 'p'.substr(md5(json_encode($paper)), 0, 6);
    $lines = [];
    if ($step) {
        for ($x = $x0 + $D + $step * 0.45; $x < $xEnd - 1; $x += $step) { $lines[] = $x; }
    }
    $mark = $paper['mark']; $notch = $paper['notch']; $hole = $paper['hole'];
    $depth = min(3.0, $W * 0.08);
@endphp
<svg viewBox="0 0 {{ $vbW }} {{ $vbH }}" class="paper-roll" role="img" aria-label="{{ __('Thermal paper roll') }}: {{ $paper['caption'] }}">
  <defs>
    <linearGradient id="{{ $id }}-body" x1="0" y1="0" x2="1" y2="0">
      <stop offset="0" stop-color="#000" stop-opacity=".12" /><stop offset=".35" stop-color="{{ $paper['color'] }}" stop-opacity="0" />
      <stop offset=".7" stop-color="{{ $paper['color'] }}" stop-opacity="0" /><stop offset="1" stop-color="#000" stop-opacity=".2" />
    </linearGradient>
    <clipPath id="{{ $id }}-strip"><rect x="{{ $xs }}" y="{{ $ys }}" width="{{ $S }}" height="{{ $W }}" /></clipPath>
  </defs>

  {{-- the paper running off the roll, with its finishing --}}
  <rect class="sheet" x="{{ $xs }}" y="{{ $ys }}" width="{{ $S }}" height="{{ $W }}" fill="{{ $paper['color'] }}" />
  <g clip-path="url(#{{ $id }}-strip)">
    @foreach ($lines as $x)
      @if ($mark)
        <rect @class(['mark', 'back' => $mark['back']]) x="{{ $x - $mark['height'] / 2 }}" y="{{ $ys + $W * 0.06 }}" width="{{ $mark['height'] }}" height="{{ min($W * 0.32, 20) }}" />
      @endif
      @if ($paper['perforation'] || in_array($paper['purpose'], ['price', 'hang', 'ticket'], true))
        <line @class(['cut', 'perf' => $paper['perforation']]) x1="{{ $x }}" y1="{{ $ys }}" x2="{{ $x }}" y2="{{ $ys + $W }}" />
      @endif
      @if ($notch)
        <rect class="gap-cut" x="{{ $x - $notch['height'] / 2 }}" y="{{ $ys - 0.5 }}" width="{{ $notch['height'] }}" height="{{ $depth + 0.5 }}" rx="{{ min($depth, $notch['height']) / 2 }}" />
        @if ($notch['both'])<rect class="gap-cut" x="{{ $x - $notch['height'] / 2 }}" y="{{ $ys + $W - $depth }}" width="{{ $notch['height'] }}" height="{{ $depth + 0.5 }}" rx="{{ min($depth, $notch['height']) / 2 }}" />@endif
      @endif
      @if ($hole)
        @php $hx = $x + max($hole['d'] * 1.4, 5); @endphp
        @if ($hole['slot'])
          <rect class="gap-cut" x="{{ $hx - $hole['d'] / 2 }}" y="{{ $ys + $W / 2 - $hole['d'] * 1.3 }}" width="{{ $hole['d'] }}" height="{{ $hole['d'] * 2.6 }}" rx="{{ $hole['d'] / 2 }}" />
        @else
          <circle class="gap-cut" cx="{{ $hx }}" cy="{{ $ys + $W / 2 }}" r="{{ $hole['d'] / 2 }}" />
        @endif
      @endif
    @endforeach
  </g>
  <rect class="sheet-edge" x="{{ $xs }}" y="{{ $ys }}" width="{{ $S }}" height="{{ $W }}" />

  {{-- the roll standing up: side, rounded bottom, then the top face with the wound layers and core --}}
  <path class="roll-body" fill="{{ $paper['color'] }}"
        d="M {{ $x0 }} {{ $cyTop }} L {{ $x0 }} {{ $cyTop + $W }} A {{ $D / 2 }} {{ $e }} 0 0 0 {{ $x0 + $D }} {{ $cyTop + $W }} L {{ $x0 + $D }} {{ $cyTop }} Z" />
  <path fill="url(#{{ $id }}-body)"
        d="M {{ $x0 }} {{ $cyTop }} L {{ $x0 }} {{ $cyTop + $W }} A {{ $D / 2 }} {{ $e }} 0 0 0 {{ $x0 + $D }} {{ $cyTop + $W }} L {{ $x0 + $D }} {{ $cyTop }} Z" />
  @if ($paper['top'])
    <rect class="gloss" x="{{ $x0 + $D * 0.14 }}" y="{{ $cyTop }}" width="{{ $D * 0.09 }}" height="{{ $W }}" />
  @endif
  <ellipse class="end" cx="{{ $cx }}" cy="{{ $cyTop }}" rx="{{ $D / 2 }}" ry="{{ $e }}" fill="{{ $paper['color'] }}" />
  @for ($i = 1; $i <= 3; $i++)
    @php $r = $ro + ($D / 2 - $ro) * $i / 4; @endphp
    <ellipse class="ring" cx="{{ $cx }}" cy="{{ $cyTop }}" rx="{{ $r }}" ry="{{ $r * $k }}" />
  @endfor
  @unless ($paper['coreless'])
    <ellipse @class(['core', 'plastic' => $paper['plastic']]) cx="{{ $cx }}" cy="{{ $cyTop }}" rx="{{ $ro }}" ry="{{ $ro * $k }}" />
  @endunless
  <ellipse class="hole" cx="{{ $cx }}" cy="{{ $cyTop }}" rx="{{ $ri }}" ry="{{ $ri * $k }}" />

  @if ($dims)
    @php $wx = $x0 - $font * 0.9; $dy = $y0 - $font * 0.9; $sy = $ys + $W + $e + $font * 0.6; @endphp
    <g class="dimline">
      <line x1="{{ $wx }}" y1="{{ $cyTop }}" x2="{{ $wx }}" y2="{{ $cyTop + $W }}" />
      <line x1="{{ $wx - $font * 0.4 }}" y1="{{ $cyTop }}" x2="{{ $wx + $font * 0.4 }}" y2="{{ $cyTop }}" />
      <line x1="{{ $wx - $font * 0.4 }}" y1="{{ $cyTop + $W }}" x2="{{ $wx + $font * 0.4 }}" y2="{{ $cyTop + $W }}" />
      @if ($paper['known'] || $paper['estimated'])
        <line x1="{{ $x0 }}" y1="{{ $dy }}" x2="{{ $x0 + $D }}" y2="{{ $dy }}" />
        <line x1="{{ $x0 }}" y1="{{ $dy - $font * 0.4 }}" x2="{{ $x0 }}" y2="{{ $dy + $font * 0.4 }}" />
        <line x1="{{ $x0 + $D }}" y1="{{ $dy - $font * 0.4 }}" x2="{{ $x0 + $D }}" y2="{{ $dy + $font * 0.4 }}" />
      @endif
      @if ($step && count($lines) >= 2)
        <line x1="{{ $lines[0] }}" y1="{{ $sy }}" x2="{{ $lines[1] }}" y2="{{ $sy }}" />
        <line x1="{{ $lines[0] }}" y1="{{ $sy - $font * 0.4 }}" x2="{{ $lines[0] }}" y2="{{ $sy + $font * 0.4 }}" />
        <line x1="{{ $lines[1] }}" y1="{{ $sy - $font * 0.4 }}" x2="{{ $lines[1] }}" y2="{{ $sy + $font * 0.4 }}" />
      @endif
    </g>
    <text class="dim" font-size="{{ $font }}" text-anchor="middle" transform="translate({{ $wx - $font * 0.5 }} {{ $cyTop + $W / 2 }}) rotate(-90)">{{ $fmt($W) }} mm</text>
    @if ($paper['known'] || $paper['estimated'])
      <text class="dim" x="{{ $cx }}" y="{{ $dy - $font * 0.5 }}" font-size="{{ $font }}" text-anchor="middle">Ø{{ $paper['known'] ? '' : '≈' }}{{ $fmt(round($D)) }} mm</text>
    @endif
    @if ($step && count($lines) >= 2)
      <text class="dim" x="{{ ($lines[0] + $lines[1]) / 2 }}" y="{{ $sy + $font * 1.2 }}" font-size="{{ $font * 0.85 }}" text-anchor="middle">{{ __('step') }} {{ $fmt($step) }} mm</text>
    @endif
  @endif
</svg>

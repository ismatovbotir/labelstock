{{--
  Scale drawing of labels on the liner, in mm (viewBox units = mm).
  One shape for the shape library (across=1, rows=1, liner=false), or the roll layout for
  a listing: one row of `across` labels side by side (columns), `gap` mm between the
  columns (0 = no gap).
--}}
@props([
    'shape' => null,           // App\Models\LabelShape (or pass type/r/path/pw/ph)
    'type' => null, 'r' => 0, 'path' => null, 'pw' => null, 'ph' => null,
    'w' => 60, 'h' => 40, 'across' => 1, 'gap' => 0, 'rows' => 1, 'liner' => true, 'dims' => true,
    'linerColor' => null,      // ['fill','stroke','clear'] from App\Support\LabelDrawing::linerColor()
    'face' => null,            // ['fill','clear'] label colour from App\Support\LabelDrawing::faceColor()
])
@php
    if ($shape) {
        $type = $shape->type; $r = $shape->corner_radius_mm; $path = $shape->svg_path; $pw = $shape->width_mm; $ph = $shape->height_mm;
    }
    $type = $type instanceof \App\Enums\ShapeType ? $type->value : (string) ($type ?: 'rectangle');
    $w = max((float) $w, 1);
    $h = in_array($type, ['circle', 'square'], true) ? $w : max((float) $h, 1);
    $across = max(1, min((int) $across, 12));
    $rows = max(1, min((int) $rows, 4));
    $gap = max((float) $gap, 0);
    $r = min(max((float) $r, 0), min($w, $h) / 2);
    if (! empty($linerColor['none'])) { $liner = false; $linerColor = null; }   // linerless label
    $m = $liner ? \App\Support\LabelDrawing::LINER_MARGIN : 0;    // liner edge, mm
    $linerW = $across * $w + ($across - 1) * $gap + 2 * $m;
    // On a liner: a piece torn off the web with zigzag edges. By label height:
    //   over 80 mm: one whole label; 30–80 mm: one whole label with 30 % of the next ones above and below; under 30 mm: three whole labels.
    $torn = $liner && $rows === 1;
    $gapY = \App\Support\LabelDrawing::FEED_GAP;                    // between labels along the web, mm
    $teeth = max(8, (int) round($linerW / 4));                       // zigzag teeth about 4 mm wide
    $tw = $linerW / $teeth;
    $depth = min($tw * 0.45, $h * 0.25);
    $edgeM = $gapY + $depth;                                         // liner left above/below whole labels
    if (! $torn) {
        $linerH = $rows * $h + ($rows - 1) * $gap + 2 * $m;
        $rowYs = array_map(fn ($i) => $m + $i * ($h + $gap), range(0, $rows - 1));
    } elseif ($h > 80) {
        $linerH = $h + 2 * $edgeM;
        $rowYs = [$edgeM];
    } elseif ($h >= 30) {
        $part = 0.3 * $h;                                            // 30 % of the next labels shows above and below
        $linerH = $h + 2 * $part + 2 * $gapY;
        $rowYs = [$part - $h, $part + $gapY, $part + $h + 2 * $gapY];
    } else {
        $linerH = 3 * $h + 2 * $gapY + 2 * $edgeM;
        $rowYs = [$edgeM, $edgeM + $h + $gapY, $edgeM + 2 * ($h + $gapY)];
    }
    $fullY = $torn ? $rowYs[count($rowYs) === 3 && $h >= 30 && $h <= 80 ? 1 : 0] : $m;
    $span = max($linerW, $linerH);
    $pad = $span * 0.1;
    $font = max($span * 0.045, 1.6);
    $fmt = fn ($v) => rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');
    $customOk = $type === 'custom' && $path && $pw > 0 && $ph > 0;
@endphp
@php
    $top = ($liner && $dims) ? $pad * 1.1 : $pad * 0.4;                  // room for the liner width line
    $clear = (bool) ($linerColor['clear'] ?? false);
    $pid = 'lc'.substr(md5($w.$h.$across.$gap.json_encode($linerColor).json_encode($face)), 0, 6);
    $edge = null;
    if ($torn) {
        $pts = [];
        for ($i = 0; $i <= $teeth; $i++) { $pts[] = [$i * $tw, $i % 2 ? $depth : 0]; }
        for ($i = $teeth; $i >= 0; $i--) { $pts[] = [$i * $tw, $linerH - ($i % 2 ? 0 : $depth)]; }
        $edge = 'M'.implode(' L', array_map(fn ($p) => round($p[0], 3).' '.round($p[1], 3), $pts)).' Z';
    }
@endphp
<svg viewBox="{{ -$pad }} {{ -$top }} {{ $linerW + 1.4 * $pad }} {{ $linerH + $top + $pad }}" role="img" class="label-layout"
     aria-label="{{ $type }} {{ $fmt($w) }}×{{ $fmt($h) }} mm, {{ $across }} across, gap {{ $fmt($gap) }} mm">
  @if ($liner)
    @if ($clear)
      <defs><pattern id="{{ $pid }}" width="3" height="3" patternUnits="userSpaceOnUse">
        <rect width="3" height="3" fill="#f4f7f9" /><rect width="1.5" height="1.5" fill="#e3e9ed" /><rect x="1.5" y="1.5" width="1.5" height="1.5" fill="#e3e9ed" />
      </pattern></defs>
    @endif
    @php $linerStyle = $clear ? 'fill:url(#'.$pid.');stroke:'.$linerColor['stroke'] : ($linerColor ? 'fill:'.$linerColor['fill'].';stroke:'.$linerColor['stroke'] : null); @endphp
    @if ($torn)
      <defs><clipPath id="{{ $pid }}c"><path d="{{ $edge }}" /></clipPath></defs>
      <path class="liner" d="{{ $edge }}" stroke-linejoin="round" @if ($linerStyle) style="{{ $linerStyle }}" @endif />
    @else
      <rect class="liner" x="0" y="0" width="{{ $linerW }}" height="{{ $linerH }}" @if ($linerStyle) style="{{ $linerStyle }}" @endif />
    @endif
  @endif
  <g @if ($torn) clip-path="url(#{{ $pid }}c)" @endif>
  @foreach ($rowYs as $y)
    @for ($col = 0; $col < $across; $col++)
      @php $x = $m + $col * ($w + $gap); @endphp
      @switch($type)
        @case('circle')
        @case('oval')
          <ellipse class="die" @if ($face) style="fill:{{ $face['fill'] }}" @endif cx="{{ $x + $w / 2 }}" cy="{{ $y + $h / 2 }}" rx="{{ $w / 2 }}" ry="{{ $h / 2 }}" />
          @break
        @case('custom')
          @if ($customOk)
            <path class="die" @if ($face) style="fill:{{ $face['fill'] }}" @endif fill-rule="evenodd" d="{{ $path }}" transform="translate({{ $x }} {{ $y }}) scale({{ $w / $pw }} {{ $h / $ph }})" />
          @else
            <rect class="die" @if ($face) style="fill:{{ $face['fill'] }}" @endif x="{{ $x }}" y="{{ $y }}" width="{{ $w }}" height="{{ $h }}" stroke-dasharray="3 3" />
          @endif
          @break
        @default
          <rect class="die" @if ($face) style="fill:{{ $face['fill'] }}" @endif x="{{ $x }}" y="{{ $y }}" width="{{ $w }}" height="{{ $h }}" rx="{{ $type === 'rounded' ? $r : 0 }}" />
      @endswitch
    @endfor
  @endforeach
  </g>
  @if ($dims && $liner)
    {{-- liner width --}}
    <g class="dimline">
      <line x1="0" y1="{{ -$top * 0.45 }}" x2="{{ $linerW }}" y2="{{ -$top * 0.45 }}" />
      <line x1="0" y1="{{ -$top * 0.65 }}" x2="0" y2="{{ -$top * 0.2 }}" />
      <line x1="{{ $linerW }}" y1="{{ -$top * 0.65 }}" x2="{{ $linerW }}" y2="{{ -$top * 0.2 }}" />
    </g>
    <text class="dim" x="{{ $linerW / 2 }}" y="{{ -$top * 0.6 }}" font-size="{{ $font }}" text-anchor="middle">{{ __('liner') }} {{ $fmt($linerW) }} mm</text>
  @endif
  @if ($dims)
    <text class="dim" x="{{ $m + $w / 2 }}" y="{{ $linerH + $pad * 0.7 }}" font-size="{{ $font }}" text-anchor="middle">{{ $type === 'circle' ? 'Ø' : '' }}{{ $fmt($w) }}</text>
    @if (! in_array($type, ['circle', 'square'], true))
      <text class="dim" x="{{ -$pad * 0.4 }}" y="{{ $fullY + $h / 2 }}" font-size="{{ $font }}" text-anchor="middle" transform="rotate(-90 {{ -$pad * 0.4 }} {{ $fullY + $h / 2 }})">{{ $fmt($h) }}</text>
    @endif
  @endif
</svg>

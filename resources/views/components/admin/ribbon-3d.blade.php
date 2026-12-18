{{--
  Ribbon roll in 3D (2026-12-18), the main ribbon picture: the roll lying on its side, seen at an angle, in the ribbon
  colour, the core sticking out of both ends with the diametric notch slot cut into its end(s). Proportions to scale
  (ribbon width, outer Ø, core Ø and width). $ribbon comes from App\Support\RibbonDrawing::build(); the front and end
  views (x-admin.ribbon-roll) carry the measurements. :dims = true (ribbon width), false (none).
--}}
@props(['ribbon', 'dims' => true])
@php
    $W = (float) $ribbon['width'];
    $R = (float) $ribbon['outer'] / 2;
    $Rc = (float) $ribbon['coreOuter'] / 2;
    $Ri = (float) $ribbon['core'] / 2;
    $over = max(((float) $ribbon['coreWidth'] - $W) / 2, 3.0);   // core past the ribbon, drawn ≥ 3 mm
    $k = 0.38;                                                    // end faces seen at an angle: ellipse rx = r × k
    $big = max($W + 2 * $over + 2 * $R * $k, 2 * $R);
    $pad = $big * 0.07;
    $font = max($big * 0.075, 3.5);
    $top = $pad + ($dims ? $font * 1.9 : 0);
    $xL = $pad + $R * $k + $over;                                 // ribbon's far (left) end, axis
    $xR = $xL + $W;                                               // near (right) end
    $cy = $top + $R;
    $cL = $xL - $over; $cR = $xR + $over;
    $vbW = $cR + $Rc * $k + $pad;
    $vbW = max($vbW, $xR + $R * $k + $pad);
    $vbH = $cy + $R + $pad;
    $id = 'r3'.substr(md5(json_encode($ribbon)), 0, 6);
    $fmt = fn ($v) => rtrim(rtrim(number_format($v, 1, '.', ''), '0'), '.');
    $wall = $Rc - $Ri;
    // The slot runs along the horizontal diameter (as in the front and end views): on the angled end face it cuts the
    // ring at 3 and 9 o'clock. Real size: about 4–5 mm wide on a 1″ core, a few mm deep.
    $sw = max(3.0, $Rc * 0.3);                                    // slot width (vertical on the face), mm
    $nd = min(5.0, max($over, 2.5));                              // slot depth along the core, mm
    $ringStroke = $ribbon['light'] ? 'rgba(0,0,0,.12)' : 'rgba(255,255,255,.16)';
@endphp
<svg viewBox="0 0 {{ $vbW }} {{ $vbH }}" class="paper-roll ribbon-3d" role="img" aria-label="{{ __('Ribbon roll') }}: {{ $ribbon['caption'] }}">
  <defs>
    <linearGradient id="{{ $id }}-shade" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0" stop-color="#fff" stop-opacity=".32" /><stop offset=".28" stop-color="#fff" stop-opacity=".07" />
      <stop offset=".72" stop-color="#000" stop-opacity=".06" /><stop offset="1" stop-color="#000" stop-opacity=".34" />
    </linearGradient>
    <radialGradient id="{{ $id }}-face" cx=".45" cy=".4" r=".7">
      <stop offset="0" stop-color="#fff" stop-opacity=".1" /><stop offset="1" stop-color="#000" stop-opacity=".12" />
    </radialGradient>
  </defs>

  {{-- core, far end (behind the ribbon) --}}
  <path @class(['core', 'plastic' => $ribbon['plastic']])
        d="M {{ $xL }} {{ $cy - $Rc }} L {{ $cL }} {{ $cy - $Rc }} A {{ $Rc * $k }} {{ $Rc }} 0 0 0 {{ $cL }} {{ $cy + $Rc }} L {{ $xL }} {{ $cy + $Rc }} Z" />
  <path d="M {{ $xL }} {{ $cy - $Rc }} L {{ $cL }} {{ $cy - $Rc }} A {{ $Rc * $k }} {{ $Rc }} 0 0 0 {{ $cL }} {{ $cy + $Rc }} L {{ $xL }} {{ $cy + $Rc }} Z" fill="url(#{{ $id }}-shade)" />
  @if ($ribbon['notch'] === 'both')
    {{-- far end: the slot shows as a bite in the end's curved outline, at mid-height --}}
    <rect class="gap-cut bite" x="{{ $cL - $Rc * $k - 0.3 }}" y="{{ $cy - $sw / 2 }}" width="{{ $nd + 0.3 }}" height="{{ $sw }}" />
  @endif

  {{-- the wound ribbon: body, then the near end face with its layers --}}
  <path class="roll-body" fill="{{ $ribbon['fill'] }}" style="stroke: {{ $ribbon['stroke'] }}"
        d="M {{ $xL }} {{ $cy - $R }} L {{ $xR }} {{ $cy - $R }} A {{ $R * $k }} {{ $R }} 0 0 1 {{ $xR }} {{ $cy + $R }} L {{ $xL }} {{ $cy + $R }} A {{ $R * $k }} {{ $R }} 0 0 1 {{ $xL }} {{ $cy - $R }} Z" />
  <path d="M {{ $xL }} {{ $cy - $R }} L {{ $xR }} {{ $cy - $R }} A {{ $R * $k }} {{ $R }} 0 0 1 {{ $xR }} {{ $cy + $R }} L {{ $xL }} {{ $cy + $R }} A {{ $R * $k }} {{ $R }} 0 0 1 {{ $xL }} {{ $cy - $R }} Z"
        fill="url(#{{ $id }}-shade)" />
  <ellipse class="end" cx="{{ $xR }}" cy="{{ $cy }}" rx="{{ $R * $k }}" ry="{{ $R }}" fill="{{ $ribbon['fill'] }}" style="stroke: {{ $ribbon['stroke'] }}" />
  <ellipse cx="{{ $xR }}" cy="{{ $cy }}" rx="{{ $R * $k }}" ry="{{ $R }}" fill="url(#{{ $id }}-face)" />
  @for ($i = 1; $i <= 4; $i++)
    @php $r = $Rc + ($R - $Rc) * $i / 5; @endphp
    <ellipse class="ring" cx="{{ $xR }}" cy="{{ $cy }}" rx="{{ $r * $k }}" ry="{{ $r }}" style="stroke: {{ $ringStroke }}" />
  @endfor

  {{-- core, near end (in front of the ribbon face): tube, end ring, hole, diametric slot --}}
  <path @class(['core', 'plastic' => $ribbon['plastic']])
        d="M {{ $xR }} {{ $cy - $Rc }} L {{ $cR }} {{ $cy - $Rc }} A {{ $Rc * $k }} {{ $Rc }} 0 0 1 {{ $cR }} {{ $cy + $Rc }} L {{ $xR }} {{ $cy + $Rc }} A {{ $Rc * $k }} {{ $Rc }} 0 0 1 {{ $xR }} {{ $cy - $Rc }} Z" />
  <path d="M {{ $xR }} {{ $cy - $Rc }} L {{ $cR }} {{ $cy - $Rc }} A {{ $Rc * $k }} {{ $Rc }} 0 0 1 {{ $cR }} {{ $cy + $Rc }} L {{ $xR }} {{ $cy + $Rc }} A {{ $Rc * $k }} {{ $Rc }} 0 0 1 {{ $xR }} {{ $cy - $Rc }} Z"
        fill="url(#{{ $id }}-shade)" />
  <ellipse @class(['core', 'plastic' => $ribbon['plastic']]) cx="{{ $cR }}" cy="{{ $cy }}" rx="{{ $Rc * $k }}" ry="{{ $Rc }}" />
  <ellipse class="hole" cx="{{ $cR }}" cy="{{ $cy }}" rx="{{ $Ri * $k }}" ry="{{ $Ri }}" />
  @if ($ribbon['notch'])
    {{-- the slot along the horizontal diameter: the ring is cut at 3 o'clock (open to the background, it is the
         edge) and at 9 o'clock (dark: the inside of the core shows), joined by the diameter line --}}
    <rect class="gap-cut bite" x="{{ $cR + $Ri * $k - 0.1 }}" y="{{ $cy - $sw / 2 }}" width="{{ ($Rc - $Ri) * $k + 0.6 }}" height="{{ $sw }}" />
    <rect class="notch-in" x="{{ $cR - $Rc * $k - 0.2 }}" y="{{ $cy - $sw / 2 }}" width="{{ ($Rc - $Ri) * $k + 0.3 }}" height="{{ $sw }}" />
    <line class="notch-axis" x1="{{ $cR - $Rc * $k - 1 }}" y1="{{ $cy }}" x2="{{ $cR + $Rc * $k + 1 }}" y2="{{ $cy }}" />
  @endif

  @if ($dims)
    @php $ty = $top - $font * 0.85; @endphp
    <g class="dimline">
      <line x1="{{ $xL }}" y1="{{ $ty }}" x2="{{ $xR }}" y2="{{ $ty }}" />
      <line x1="{{ $xL }}" y1="{{ $ty - $font * 0.4 }}" x2="{{ $xL }}" y2="{{ $ty + $font * 0.4 }}" />
      <line x1="{{ $xR }}" y1="{{ $ty - $font * 0.4 }}" x2="{{ $xR }}" y2="{{ $ty + $font * 0.4 }}" />
    </g>
    <text class="dim key" x="{{ ($xL + $xR) / 2 }}" y="{{ $ty - $font * 0.45 }}" font-size="{{ $font * 1.15 }}" text-anchor="middle">{{ $fmt($W) }} mm</text>
  @endif
</svg>

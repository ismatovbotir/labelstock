{{--
  The label roll seen from the side (mm): core hole, core wall, the wound labels, and a short
  tail coming off the bottom with the labels on the outer (winding out) or inner (in) face.
  Fan-fold labels get the folded stack instead (x-admin.label-fanfold).
  $roll comes from App\Support\LabelDrawing::roll(); $labelH = label length along the roll.
--}}
@props(['roll', 'labelH' => 40])
@if ($roll['fanfold'] ?? false)
<x-admin.label-fanfold :roll="$roll" />
@else
@php
    $core = $roll['core'] ?: 76;
    $rc = $core / 2;
    $rw = $rc + $roll['wall'];
    $R = max($roll['outer'] / 2, $rw + 2);
    $span = 2 * $R;
    $pad = $span * 0.16;
    $tail = max($R * 1.25, 28);
    $t = max($R * 0.035, 0.7);                                  // strip thickness, drawn
    $cx = $pad + $R; $cy = $pad * 1.4 + $R;
    $W = $cx + $R * 0.2 + $tail + $pad * 0.4; $H = $cy + $R + $pad * 1.1;
    $font = max($span * 0.07, 2.5);
    $fmt = fn ($v) => rtrim(rtrim(number_format($v, 1, '.', ''), '0'), '.');
    $liner = $roll['liner'] ?? null;
    $linerFill = $liner['fill'] ?? '#f3f1e8';
    $linerStroke = $liner['stroke'] ?? '#bdb7a6';
    $out = ($roll['winding'] ?? 'out') !== 'in';
    // Labels along the tail: label length = labelH, 3 mm feed gap (drawn to scale with the roll).
    $step = max((float) $labelH, 2) + \App\Support\LabelDrawing::FEED_GAP;
    $tailStart = $cx + $R * 0.05;
    $yBottom = $cy + $R;
    $labelY = $out ? $yBottom : $yBottom - 2 * $t;              // face out: labels on the lower (outer) face
    $linerY = $out ? $yBottom - $t : $yBottom - $t;
@endphp
<svg viewBox="0 0 {{ $W }} {{ $H }}" class="label-roll" role="img"
     aria-label="{{ __('Roll from the side') }}: {{ $roll['caption'] }}">
  <defs>
    <pattern id="clear-{{ $id = 'r'.substr(md5(json_encode($roll).$labelH), 0, 6) }}" width="3" height="3" patternUnits="userSpaceOnUse">
      <rect width="3" height="3" fill="#f4f7f9" /><rect width="1.5" height="1.5" fill="#e3e9ed" /><rect x="1.5" y="1.5" width="1.5" height="1.5" fill="#e3e9ed" />
    </pattern>
  </defs>
  {{-- wound roll: liner edge colour, with a few layer rings --}}
  <circle class="body" cx="{{ $cx }}" cy="{{ $cy }}" r="{{ $R }}"
          fill="{{ ($liner['clear'] ?? false) ? 'url(#clear-'.$id.')' : $linerFill }}" stroke="{{ $linerStroke }}" />
  @for ($i = 1; $i <= 4; $i++)
    <circle class="ring" cx="{{ $cx }}" cy="{{ $cy }}" r="{{ $rw + ($R - $rw) * $i / 5 }}" />
  @endfor
  {{-- core --}}
  <circle @class(['core', 'plastic' => $roll['plastic'] ?? false]) cx="{{ $cx }}" cy="{{ $cy }}" r="{{ $rw }}" />
  <circle class="hole" cx="{{ $cx }}" cy="{{ $cy }}" r="{{ $rc }}" />

  {{-- tail: liner strip with labels on one face --}}
  <rect class="tail-liner" x="{{ $tailStart }}" y="{{ $out ? $yBottom - $t : $yBottom - $t }}" width="{{ $tail }}" height="{{ $t }}"
        fill="{{ ($liner['clear'] ?? false) ? 'url(#clear-'.$id.')' : $linerFill }}" stroke="{{ $linerStroke }}" />
  @for ($x = $tailStart + $step * 0.35; $x + $step - \App\Support\LabelDrawing::FEED_GAP <= $tailStart + $tail; $x += $step)
    <rect class="tail-label" x="{{ $x }}" y="{{ $out ? $yBottom : $yBottom - 2 * $t }}" width="{{ $step - \App\Support\LabelDrawing::FEED_GAP }}" height="{{ $t }}" />
  @endfor

  {{-- dimensions --}}
  <g class="dimline">
    <line x1="{{ $cx - $rc }}" y1="{{ $cy }}" x2="{{ $cx + $rc }}" y2="{{ $cy }}" />
    <line x1="{{ $cx - $rc }}" y1="{{ $cy - $font * 0.4 }}" x2="{{ $cx - $rc }}" y2="{{ $cy + $font * 0.4 }}" />
    <line x1="{{ $cx + $rc }}" y1="{{ $cy - $font * 0.4 }}" x2="{{ $cx + $rc }}" y2="{{ $cy + $font * 0.4 }}" />
    @if ($roll['known'])
      <line x1="{{ $cx - $R }}" y1="{{ $cy - $R - $pad * 0.45 }}" x2="{{ $cx + $R }}" y2="{{ $cy - $R - $pad * 0.45 }}" />
      <line x1="{{ $cx - $R }}" y1="{{ $cy - $R - $pad * 0.7 }}" x2="{{ $cx - $R }}" y2="{{ $cy - $R - $pad * 0.2 }}" />
      <line x1="{{ $cx + $R }}" y1="{{ $cy - $R - $pad * 0.7 }}" x2="{{ $cx + $R }}" y2="{{ $cy - $R - $pad * 0.2 }}" />
    @endif
  </g>
  <text class="dim" x="{{ $cx }}" y="{{ $cy - $font * 0.6 }}" font-size="{{ $font }}" text-anchor="middle">
    {{ $roll['core'] ? 'Ø'.$fmt($roll['core']) : __('core ?') }}</text>
  @if ($roll['known'])
    <text class="dim" x="{{ $cx }}" y="{{ $cy - $R - $pad * 0.65 }}" font-size="{{ $font }}" text-anchor="middle">Ø≈{{ $fmt(round($roll['outer'])) }} mm</text>
  @endif
  <text class="dim" x="{{ $tailStart + $tail }}" y="{{ $yBottom + ($out ? $t * 2.2 : $t * 1.2) + $font }}" font-size="{{ $font * 0.85 }}" text-anchor="end">
    {{ $out ? __('labels outside') : __('labels inside') }}</text>
</svg>
@endif

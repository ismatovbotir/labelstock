{{--
  Seal design (security seal / VOID labels, 2026-12-18): one label as applied, and after peeling.
  $seal from App\Support\SealDrawing::build(). Units: px in a 420 × 210 box; the label keeps its proportions.
--}}
@props(['seal'])
@php
    $u = 'sd'.\Illuminate\Support\Str::random(6);
    $s = min(124 / max($seal['w'], 1), 100 / max($seal['h'], 1)); // room for the lifted label
    $lw = round($seal['w'] * $s, 1); $lh = round($seal['h'] * $s, 1);
    $round = $seal['round'];
    $word = ['void' => 'VOID', 'opened' => 'OPENED'][$seal['pattern']] ?? null;
    $fill = $seal['kind'] === 'holo' ? "url(#{$u}h)" : ($seal['color'] === 'silver' ? "url(#{$u}s)" : $seal['fill']);
    $op = $seal['clear'] ? .35 : 1;
    // One label outline centred at (cx, cy).
    $shape = fn ($cx, $cy, $attrs) => $round
        ? '<ellipse cx="'.$cx.'" cy="'.$cy.'" rx="'.($lw / 2).'" ry="'.($lh / 2).'" '.$attrs.'/>'
        : '<rect x="'.($cx - $lw / 2).'" y="'.($cy - $lh / 2).'" width="'.$lw.'" height="'.$lh.'" rx="'.min(6, $lw / 10).'" '.$attrs.'/>';
@endphp
<svg viewBox="0 0 420 210" class="seal-design" role="img" aria-label="{{ $seal['caption'] }}" xmlns="http://www.w3.org/2000/svg">
  <defs>
    <linearGradient id="{{ $u }}s" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#eef0f2"/><stop offset=".45" stop-color="#b9bfc5"/><stop offset=".7" stop-color="#e3e6e9"/><stop offset="1" stop-color="#a7aeb5"/></linearGradient>
    <linearGradient id="{{ $u }}h" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#f7b2d0"/><stop offset=".25" stop-color="#b6e3ff"/><stop offset=".5" stop-color="#c8f7c5"/><stop offset=".75" stop-color="#fff1a8"/><stop offset="1" stop-color="#d9c2ff"/></linearGradient>
    {{-- The hidden pattern, tiled --}}
    <pattern id="{{ $u }}p" width="{{ $word ? ($word === 'VOID' ? 34 : 52) : 12 }}" height="{{ $word ? 16 : 12 }}" patternUnits="userSpaceOnUse" patternTransform="rotate(-24)">
      @if ($word)
        <text x="2" y="12" font-family="Archivo, Arial, sans-serif" font-weight="800" font-size="11" fill="{{ $seal['ink'] }}">{{ $word }}</text>
      @elseif ($seal['pattern'] === 'checker')
        <rect width="6" height="6" fill="{{ $seal['ink'] }}"/><rect x="6" y="6" width="6" height="6" fill="{{ $seal['ink'] }}"/>
      @else
        <circle cx="6" cy="6" r="3.6" fill="none" stroke="{{ $seal['ink'] }}" stroke-width="1.4"/><circle cx="6" cy="6" r="1.2" fill="{{ $seal['ink'] }}"/>
      @endif
    </pattern>
    <clipPath id="{{ $u }}c">{!! $shape(315, 98, '') !!}</clipPath>
  </defs>

  {{-- 1. As applied --}}
  <rect x="8" y="8" width="194" height="172" rx="8" fill="#ebe8df"/>
  {!! $shape(105, 94, 'fill="'.$fill.'" fill-opacity="'.$op.'" stroke="#8b8f94" stroke-width="1"'.($seal['clear'] ? ' stroke-dasharray="4 3"' : '')) !!}
  @if ($seal['kind'] === 'holo'){!! $shape(105, 94, 'fill="url(#'.$u.'p)" opacity=".25"') !!}@endif
  @if ($seal['numbering'] === 'numbers')
    <text x="105" y="{{ 94 + $lh / 2 - 8 }}" text-anchor="middle" font-family="IBM Plex Mono, monospace" font-size="11" font-weight="600" fill="{{ $seal['color'] === 'white' || $seal['clear'] || $seal['color'] === 'silver' ? '#15181B' : '#fff' }}">№ 000124</text>
  @elseif ($seal['numbering'] === 'code')
    @foreach ([0, 3, 5, 9, 11, 14, 17, 18, 22, 25, 27, 30, 33, 35, 38] as $i => $x)
      <rect x="{{ 105 - 20 + $x }}" y="{{ 94 + $lh / 2 - 22 }}" width="{{ $i % 3 ? 1.4 : 2.2 }}" height="14" fill="#15181B"/>
    @endforeach
  @endif
  <text x="105" y="200" text-anchor="middle" class="seal-cap">{{ __('Applied') }}</text>

  {{-- 2. After peeling --}}
  <rect x="218" y="8" width="194" height="172" rx="8" fill="#ebe8df"/>
  @if ($seal['kind'] === 'eggshell')
    {{-- Stays on, cracked into pieces with a few chips missing --}}
    {!! $shape(315, 98, 'fill="'.$fill.'" fill-opacity="'.$op.'" stroke="#8b8f94" stroke-width="1"') !!}
    <g clip-path="url(#{{ $u }}c)" stroke="#5f646a" stroke-width="1.1" fill="none" stroke-linejoin="round">
      <polyline points="{{ 315 - $lw / 2 }},{{ 80 }} 290,92 300,104 280,126"/>
      <polyline points="290,92 318,86 330,70"/><polyline points="300,104 326,110 340,132"/><polyline points="326,110 356,96 {{ 315 + $lw / 2 }},104"/>
      <polygon points="336,72 348,66 352,80" fill="#ebe8df"/><polygon points="282,118 292,124 284,132" fill="#ebe8df"/>
    </g>
  @else
    {{-- Where the label was: the pattern left behind (residue) or a clean surface --}}
    @if ($seal['kind'] === 'residue')
      {!! $shape(315, 98, 'fill="url(#'.$u.'p)" opacity=".85"') !!}
    @else
      {!! $shape(315, 98, 'fill="none" stroke="#b7b2a6" stroke-dasharray="4 3"') !!}
    @endif
    {{-- The peeled label, lifted: its film now shows the pattern (gaps where the residue stayed) --}}
    <g transform="translate(16 -18) rotate(-8 315 98)">
      {!! $shape(315, 98, 'fill="'.$fill.'" fill-opacity="'.$op.'" stroke="#8b8f94" stroke-width="1" filter="drop-shadow(0 3px 3px rgba(0,0,0,.18))"') !!}
      {!! $shape(315, 98, 'fill="url(#'.$u.'p)" opacity="'.($seal['kind'] === 'residue' ? '.35' : '.9').'"') !!}
    </g>
  @endif
  <text x="315" y="200" text-anchor="middle" class="seal-cap">{{ $seal['kind'] === 'eggshell' ? __('Trying to peel') : __('After peeling') }}</text>
</svg>

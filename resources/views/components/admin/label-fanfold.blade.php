{{--
  Fan-fold labels: a zigzag stack seen at an angle, labels on the top sheet. A sketch, not to scale: the fold length
  isn't asked. $roll comes from App\Support\LabelDrawing::fanfold().
--}}
@props(['roll'])
@php
    $liner = $roll['liner'] ?? null;
    $fill = $liner['fill'] ?? '#f3f1e8';
    $stroke = $liner['stroke'] ?? '#bdb7a6';
    $x = 12; $y = 40; $len = 76; $dx = 30; $dy = -24;            // front edge of the top sheet; depth goes up-right
    $layers = 10; $gap = 3.6;
    $bottom = $y + $layers * $gap;
    $across = max(1, min((int) $roll['across'], 8));
    // A point on the top sheet: $u along the feed, $v across the web (0…1).
    $pt = fn (float $u, float $v) => round($x + $u * $len + $v * $dx, 2).','.round($y + $v * $dy, 2);
    $quad = fn ($u1, $v1, $u2, $v2) => implode(' ', [$pt($u1, $v1), $pt($u2, $v1), $pt($u2, $v2), $pt($u1, $v2)]);
    // The folded web from the front: each sheet turns into the next one at alternating ends.
    $zigzag = "M $x $y H ".($x + $len);
    for ($i = 1; $i <= $layers; $i++) {
        $ly = $y + $i * $gap;
        $right = $i % 2 === 1;
        $zigzag .= ' A '.($gap / 2).' '.($gap / 2).' 0 0 '.($right ? 1 : 0).' '.($right ? $x + $len : $x)." $ly H ".($right ? $x : $x + $len);
    }
@endphp
<svg viewBox="0 0 130 84" class="label-roll label-fanfold" role="img" aria-label="{{ __('Fan-fold stack') }}: {{ $roll['caption'] }}">
  <polygon points="{{ $x + $len }},{{ $y }} {{ $x + $len + $dx }},{{ $y + $dy }} {{ $x + $len + $dx }},{{ $bottom + $dy }} {{ $x + $len }},{{ $bottom }}" fill="{{ $fill }}" stroke="{{ $stroke }}" class="body" />
  @for ($i = 1; $i < $layers; $i++)
    <line class="ring" x1="{{ $x + $len }}" y1="{{ $y + $i * $gap }}" x2="{{ $x + $len + $dx }}" y2="{{ $y + $i * $gap + $dy }}" />
  @endfor
  <rect x="{{ $x }}" y="{{ $y }}" width="{{ $len }}" height="{{ $bottom - $y }}" fill="{{ $fill }}" />
  <path d="{{ $zigzag }}" fill="none" stroke="{{ $stroke }}" class="body" />
  <polygon points="{{ $quad(0, 0, 1, 1) }}" fill="{{ $fill }}" stroke="{{ $stroke }}" class="body" />
  @foreach ([[0.04, 0.48], [0.52, 0.96]] as [$u1, $u2])
    @for ($c = 0; $c < $across; $c++)
      <polygon class="tail-label" points="{{ $quad($u1, 0.06 + $c * 0.88 / $across + 0.015, $u2, 0.06 + ($c + 1) * 0.88 / $across - 0.015) }}" />
    @endfor
  @endforeach
</svg>

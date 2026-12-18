{{-- Box labels, 58 × 40 mm, one page per box (App\Support\BoxLabels). Plain HTML for dompdf: DejaVu Sans, absolute layout. --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<style>
  @page { margin: 0; }
  * { margin: 0; padding: 0; }
  body { font-family: 'DejaVu Sans', sans-serif; color: #000; }
  .lbl { position: relative; width: 58mm; height: 40mm; overflow: hidden; page-break-after: always; }
  .lbl:last-child { page-break-after: auto; }
  .nm { position: absolute; left: 2.5mm; top: 2.2mm; width: 53mm; height: 8.6mm; font-size: 6.9pt; font-weight: bold; line-height: 1.17; overflow: hidden; }
  .rule { position: absolute; left: 2.5mm; top: 11.8mm; width: 53mm; border-top: 0.25mm solid #000; }
  .k { font-size: 5.4pt; text-transform: uppercase; letter-spacing: 0.2pt; }
  .batch { position: absolute; left: 2.5mm; top: 13mm; width: 32mm; }
  .batch b { display: block; font-family: 'DejaVu Sans Mono', monospace; font-size: 7.4pt; line-height: 1.08; }
  .box { position: absolute; left: 2.5mm; top: 23.2mm; width: 32mm; }
  .box b { display: block; font-size: 14pt; }
  .pack { position: absolute; left: 2.5mm; top: 35mm; width: 53mm; font-size: 6pt; white-space: nowrap; overflow: hidden; }
  .pack.part { font-weight: bold; }
  .qr { position: absolute; right: 2.5mm; top: 13.4mm; width: 20.5mm; height: 20.5mm; }
  .dt { position: absolute; left: 12mm; top: 23.4mm; width: 20mm; font-size: 5pt; text-align: right; }
</style>
</head>
<body>
@foreach ($labels as $l)
  <div class="lbl">
    <div class="nm">{{ $l['name'] }}</div>
    <div class="rule"></div>
    <div class="batch"><span class="k">{{ __('Batch') }}</span><b>{{ substr($l['number'], 0, 13) }}<br>{{ substr($l['number'], 13) }}</b></div>
    <div class="box"><span class="k">{{ __('Box') }}</span><b>{{ $l['box'] }} / {{ $l['total'] }}</b></div>
    @if ($l['perBox'])<div @class(['pack', 'part' => $l['part']])>{{ $l['part'] ? __('In this box') : __('In a box') }}: {{ $l['perBox'] }}</div>@endif
    <img class="qr" src="{{ $l['qr'] }}" alt="">
    <div class="dt">{{ $date }}</div>
  </div>
@endforeach
</body>
</html>

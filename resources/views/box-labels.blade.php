{{--
  Box labels drawn in the browser (BoxLabels::page): a toolbar (not printed), the labels at 58 × 40 mm (one printed page
  each), Print = the browser's print dialog, Download PDF = jsPDF. Opened with mode=print it prints at once,
  with mode=download it saves the PDF at once.
--}}
@php
  $v = fn (string $f) => asset($f).'?v='.@filemtime(public_path($f));
  $payload = ['labels' => $labels, 'date' => $date, 'text' => $text, 'file' => $file, 'mode' => $mode];
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>{{ $title }}</title>
<style>
  @page { size: 58mm 40mm; margin: 0; }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: Arial, "Helvetica Neue", "Noto Sans", "PingFang SC", "Microsoft YaHei", sans-serif; background: #ECEBE6; color: #15181B; }
  .bar { position: sticky; top: 0; z-index: 2; display: flex; flex-wrap: wrap; align-items: center; gap: 10px 14px; padding: 12px 16px; background: #15181B; color: #fff; }
  .bar h1 { font-size: 15px; font-weight: 700; margin-right: auto; }
  .bar h1 small { display: block; font-weight: 400; font-size: 12px; color: #B9BDC2; margin-top: 2px; }
  .bar button { font-family: inherit; font-weight: 600; font-size: 14px; line-height: 1; padding: 11px 16px; border-radius: 9px; border: 0; cursor: pointer; min-height: 44px; }
  .bar .pr { background: #E8531B; color: #fff; }
  .bar .dl { background: #fff; color: #15181B; }
  .bar button:disabled { opacity: .6; cursor: wait; }
  .hint { width: 100%; font-size: 12.5px; color: #B9BDC2; }
  .status { width: 100%; font-size: 13px; color: #fff; font-weight: 600; }
  .status:empty { display: none; }
  .sheet { display: flex; flex-wrap: wrap; gap: 14px; padding: 18px; justify-content: center; }
  .lbl { position: relative; width: 58mm; height: 40mm; overflow: hidden; background: #fff; color: #000; box-shadow: 0 1px 4px rgba(0,0,0,.18); border-radius: 1.5mm; }
  .lbl > div { position: absolute; }
  .lbl .nm { font-weight: 700; overflow: hidden; display: -webkit-box; -webkit-box-orient: vertical; overflow-wrap: anywhere; }
  .lbl .rule { border-top: 0 solid #000; }
  .lbl .k { text-transform: uppercase; letter-spacing: .2pt; line-height: 1.2; }
  .lbl .no { font-family: Menlo, Consolas, "DejaVu Sans Mono", "Courier New", monospace; font-weight: 700; }
  .lbl .dt { line-height: 1.2; }
  .lbl .bx { font-weight: 700; line-height: 1.2; }
  .lbl .pk { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.2; }
  .lbl .pk.part { font-weight: 700; }
  .lbl .qr svg { display: block; width: 100%; height: 100%; }
  @media print {
    body { background: #fff; }
    .bar { display: none; }
    .sheet { display: block; padding: 0; }
    .lbl { box-shadow: none; border-radius: 0; break-after: page; page-break-after: always; }
    .lbl:last-child { break-after: auto; page-break-after: auto; }
  }
</style>
</head>
<body>
<div class="bar">
  <h1>🏷 {{ $title }}<small>{{ trans_choice(':count label|:count labels', count($labels), ['count' => count($labels)]) }} · 58 × 40 mm</small></h1>
  <button type="button" class="pr" id="print">🖨 {{ __('Print') }}</button>
  <button type="button" class="dl" id="download">⬇ {{ __('Download PDF') }}</button>
  <div class="hint">{{ __('In the print dialog choose the label printer, paper 58 × 40 mm and no margins.') }}</div>
  <div class="status" id="status" role="status" aria-live="polite"></div>
</div>
<div class="sheet" id="sheet"></div>

<script src="{{ $v('js/vendor/qrcode.js') }}"></script>
<script src="{{ $v('js/vendor/jspdf.umd.min.js') }}" defer></script>
<script src="{{ $v('js/box-labels.js') }}"></script>
<script>
  window.BOX_LABELS = {!! json_encode($payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!};
  (function () {
    var D = window.BOX_LABELS, sheet = document.getElementById('sheet'), status = document.getElementById('status');
    var dl = document.getElementById('download');
    sheet.innerHTML = D.labels.map(function (l) { return BoxLabels.html(l, D.date, D.text); }).join('');

    document.getElementById('print').addEventListener('click', function () { window.print(); });
    function download() {
      if (! window.jspdf) { return setTimeout(download, 150); }  // jsPDF still loading
      dl.disabled = true;
      BoxLabels.pdf(D.labels, D.date, D.text, D.file, function (done, all) {
        status.textContent = @json(__('Making the PDF…')) + ' ' + done + ' / ' + all;
      }).then(function () {
        status.textContent = @json(__('PDF saved.'));
        dl.disabled = false;
      });
    }
    dl.addEventListener('click', download);

    // Opened from the Print or Download PDF button: do it at once.
    window.addEventListener('load', function () {
      if (D.mode === 'download') download(); else setTimeout(function () { window.print(); }, 300);
    });
  })();
</script>
</body>
</html>

{{-- Box labels, Print: the PDF fills the page and the print dialog opens once it has loaded (falls back to the viewer). --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="robots" content="noindex">
<title>{{ $title }}</title>
<style>html, body { margin: 0; height: 100%; } iframe { border: 0; width: 100%; height: 100%; display: block; }</style>
</head>
<body>
<iframe id="labels" src="{{ $src }}" title="{{ $title }}"></iframe>
<script>
  document.getElementById('labels').addEventListener('load', function () {
    var frame = this;
    setTimeout(function () { try { frame.contentWindow.focus(); frame.contentWindow.print(); } catch (e) { window.print(); } }, 400);
  });
</script>
</body>
</html>

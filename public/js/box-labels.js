/*
 * Box labels in the browser (2026-12-18): 58 × 40 mm, one per box. The server gives the data (window.BOX_LABELS);
 * here they are drawn as HTML for printing (exact mm sizes, @page 58 × 40) and on a canvas for the PDF (jsPDF), so
 * every language prints with the device's own fonts and the hosting does no PDF work.
 * Needs vendor/qrcode.js (qrcode-generator) and, for the PDF, vendor/jspdf.umd.min.js.
 */
(function () {
  'use strict';

  var W = 58, H = 40;          // label, mm
  var PX = 12;                 // canvas pixels per mm (≈ 305 dpi)
  var PT = 25.4 / 72;          // 1 pt in mm
  var SANS = 'Arial, "Helvetica Neue", "Noto Sans", "PingFang SC", "Microsoft YaHei", sans-serif';
  var MONO = 'Menlo, Consolas, "DejaVu Sans Mono", "Courier New", monospace';

  // One layout for both renderers (mm, pt).
  var L = {
    name: { x: 2.5, y: 2.2, w: 53, lines: 3, size: 6.9, lh: 1.17 },
    rule: { y: 11.8, w: 53, t: 0.25 },
    batchK: { x: 2.5, y: 13, size: 5.4 },
    batch: { x: 2.5, y: 15.1, size: 7.4, lh: 1.08 },
    boxK: { x: 2.5, y: 23.2, size: 5.4 },
    date: { right: 32, y: 23.4, size: 5 },
    box: { x: 2.5, y: 25.3, size: 14 },
    pack: { x: 2.5, y: 35, w: 53, size: 6 },
    qr: { x: W - 2.5 - 20.5, y: 13.4, s: 20.5 }
  };

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; });
  }

  function qr(url) {
    var q = qrcode(0, 'M');
    q.addData(url);
    q.make();
    return q;
  }

  function qrSvg(url) {
    var q = qr(url), n = q.getModuleCount(), d = '';
    for (var r = 0; r < n; r++) for (var c = 0; c < n; c++) if (q.isDark(r, c)) d += 'M' + c + ' ' + r + 'h1v1h-1z';
    return '<svg viewBox="0 0 ' + n + ' ' + n + '" shape-rendering="crispEdges"><path d="' + d + '"/></svg>';
  }

  function numberLines(n) { return [n.slice(0, 13), n.slice(13)]; }

  // ---- HTML (screen preview + print) ----
  function html(l, d, t) {
    var mm = function (v) { return v + 'mm'; }, pt = function (v) { return v + 'pt'; };
    var n = numberLines(l.number);
    return '<div class="lbl">'
      + '<div class="nm" style="left:' + mm(L.name.x) + ';top:' + mm(L.name.y) + ';width:' + mm(L.name.w) + ';font-size:' + pt(L.name.size) + ';line-height:' + L.name.lh + ';-webkit-line-clamp:' + L.name.lines + '">' + esc(l.name) + '</div>'
      + '<div class="rule" style="left:2.5mm;top:' + mm(L.rule.y) + ';width:' + mm(L.rule.w) + ';border-top-width:' + mm(L.rule.t) + '"></div>'
      + '<div class="k" style="left:' + mm(L.batchK.x) + ';top:' + mm(L.batchK.y) + ';font-size:' + pt(L.batchK.size) + '">' + esc(t.batch) + '</div>'
      + '<div class="no" style="left:' + mm(L.batch.x) + ';top:' + mm(L.batch.y) + ';font-size:' + pt(L.batch.size) + ';line-height:' + L.batch.lh + '">' + esc(n[0]) + '<br>' + esc(n[1]) + '</div>'
      + '<div class="k" style="left:' + mm(L.boxK.x) + ';top:' + mm(L.boxK.y) + ';font-size:' + pt(L.boxK.size) + '">' + esc(t.box) + '</div>'
      + '<div class="dt" style="right:' + mm(W - L.date.right) + ';top:' + mm(L.date.y) + ';font-size:' + pt(L.date.size) + '">' + esc(d) + '</div>'
      + '<div class="bx" style="left:' + mm(L.box.x) + ';top:' + mm(L.box.y) + ';font-size:' + pt(L.box.size) + '">' + l.box + ' / ' + l.total + '</div>'
      + (l.perBox ? '<div class="pk' + (l.part ? ' part' : '') + '" style="left:' + mm(L.pack.x) + ';top:' + mm(L.pack.y) + ';width:' + mm(L.pack.w) + ';font-size:' + pt(L.pack.size) + '">'
        + esc(l.part ? t.inThisBox : t.inBox) + ': ' + esc(l.perBox) + '</div>' : '')
      + '<div class="qr" style="left:' + mm(L.qr.x) + ';top:' + mm(L.qr.y) + ';width:' + mm(L.qr.s) + ';height:' + mm(L.qr.s) + '">' + qrSvg(l.url) + '</div>'
      + '</div>';
  }

  // ---- Canvas (PDF) ----
  function font(ctx, weight, sizePt, family) { ctx.font = weight + ' ' + (sizePt * PT * PX) + 'px ' + family; }

  function wrap(ctx, text, width, max) {
    var words = String(text).split(/\s+/), lines = [], line = '';
    for (var i = 0; i < words.length; i++) {
      var test = line ? line + ' ' + words[i] : words[i];
      if (ctx.measureText(test).width <= width || !line) { line = test; continue; }
      lines.push(line); line = words[i];
    }
    if (line) lines.push(line);
    if (lines.length > max) {
      lines = lines.slice(0, max);
      var last = lines[max - 1];
      while (last && ctx.measureText(last + '…').width > width) last = last.slice(0, -1);
      lines[max - 1] = last + '…';
    }
    return lines;
  }

  // Text whose line box starts at y mm (like the HTML), drawn on its baseline area.
  function text(ctx, s, xMm, yMm, sizePt, lh, align) {
    var size = sizePt * PT, box = size * (lh || 1.2);
    ctx.textAlign = align || 'left';
    ctx.textBaseline = 'middle';
    ctx.fillText(s, xMm * PX, (yMm + box / 2) * PX);
  }

  function draw(ctx, l, d, t) {
    ctx.fillStyle = '#fff';
    ctx.fillRect(0, 0, W * PX, H * PX);
    ctx.fillStyle = '#000';

    font(ctx, 'bold', L.name.size, SANS);
    wrap(ctx, l.name, L.name.w * PX, L.name.lines).forEach(function (s, i) {
      text(ctx, s, L.name.x, L.name.y + i * L.name.size * PT * L.name.lh, L.name.size, L.name.lh);
    });
    ctx.fillRect(2.5 * PX, L.rule.y * PX, L.rule.w * PX, L.rule.t * PX);

    font(ctx, 'normal', L.batchK.size, SANS);
    text(ctx, t.batch.toUpperCase(), L.batchK.x, L.batchK.y, L.batchK.size);
    font(ctx, 'bold', L.batch.size, MONO);
    numberLines(l.number).forEach(function (s, i) {
      text(ctx, s, L.batch.x, L.batch.y + i * L.batch.size * PT * L.batch.lh, L.batch.size, L.batch.lh);
    });

    font(ctx, 'normal', L.boxK.size, SANS);
    text(ctx, t.box.toUpperCase(), L.boxK.x, L.boxK.y, L.boxK.size);
    font(ctx, 'normal', L.date.size, SANS);
    text(ctx, d, L.date.right, L.date.y, L.date.size, 1.2, 'right');
    font(ctx, 'bold', L.box.size, SANS);
    text(ctx, l.box + ' / ' + l.total, L.box.x, L.box.y, L.box.size);

    if (l.perBox) {
      font(ctx, l.part ? 'bold' : 'normal', L.pack.size, SANS);
      var s = (l.part ? t.inThisBox : t.inBox) + ': ' + l.perBox;
      while (s.length > 1 && ctx.measureText(s).width > L.pack.w * PX) s = s.slice(0, -2) + '…';
      text(ctx, s, L.pack.x, L.pack.y, L.pack.size);
    }

    var q = qr(l.url), n = q.getModuleCount(), cell = L.qr.s * PX / n;
    for (var r = 0; r < n; r++) for (var c = 0; c < n; c++) {
      if (q.isDark(r, c)) ctx.fillRect(Math.floor(L.qr.x * PX + c * cell), Math.floor(L.qr.y * PX + r * cell), Math.ceil(cell), Math.ceil(cell));
    }
  }

  function pdf(labels, d, t, file, progress) {
    var doc = new window.jspdf.jsPDF({ orientation: 'landscape', unit: 'mm', format: [W, H], compress: true });
    var canvas = document.createElement('canvas');
    canvas.width = W * PX; canvas.height = H * PX;
    var ctx = canvas.getContext('2d');
    var i = 0;
    return new Promise(function (resolve) {
      (function step() {
        var end = Math.min(labels.length, i + 10);   // a few at a time, so the page stays responsive
        for (; i < end; i++) {
          if (i > 0) doc.addPage([W, H], 'landscape');
          draw(ctx, labels[i], d, t);
          doc.addImage(canvas, 'PNG', 0, 0, W, H, undefined, 'FAST');
        }
        if (progress) progress(i, labels.length);
        if (i < labels.length) return setTimeout(step, 0);
        doc.save(file);
        resolve();
      })();
    });
  }

  window.BoxLabels = { html: html, draw: draw, pdf: pdf, W: W, H: H };
})();

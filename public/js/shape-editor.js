/*
 * Visual editor for custom die-cut label shapes (super admin → Label shapes).
 *
 * The outline is a closed polygon in mm (each point may have a corner radius) plus round
 * holes. The SVG path is built from it here for the live drawing, and again on the server
 * by App\Support\ShapeOutline when saving. Keep shapeOutlinePath() in step with that class.
 */
(function () {
  const r2 = (v) => Math.round(v * 100) / 100;
  const n = (v) => { const s = String(r2(v)); return s === '-0' ? '0' : s; };
  const clone = (v) => JSON.parse(JSON.stringify(v));

  function corner(a, p, b) {
    const flat = { from: p, to: p, r: 0, sweep: 0 };
    let r = Number(p.r) || 0;
    const ax = a.x - p.x, ay = a.y - p.y, bx = b.x - p.x, by = b.y - p.y;
    const la = Math.hypot(ax, ay), lb = Math.hypot(bx, by);
    if (r <= 0 || !la || !lb) return flat;
    const angle = Math.acos(Math.max(-1, Math.min(1, (ax * bx + ay * by) / (la * lb))));
    if (angle < 0.01 || angle > Math.PI - 0.01) return flat;
    const tan = Math.tan(angle / 2);
    const t = Math.min(r / tan, Math.min(la, lb) / 2);
    r = t * tan;
    const cross = (p.x - a.x) * (b.y - p.y) - (p.y - a.y) * (b.x - p.x);
    return {
      from: { x: p.x + ax / la * t, y: p.y + ay / la * t },
      to: { x: p.x + bx / lb * t, y: p.y + by / lb * t },
      r, sweep: cross > 0 ? 1 : 0,
    };
  }

  function shapeOutlinePath(o) {
    const pts = (o && o.points) || [];
    const len = pts.length;
    if (len < 3) return '';
    const c = pts.map((p, i) => corner(pts[(i - 1 + len) % len], p, pts[(i + 1) % len]));
    let d = `M${n(c[0].to.x)} ${n(c[0].to.y)}`;
    for (let i = 1; i <= len; i++) {
      const k = c[i % len];
      d += ` L${n(k.from.x)} ${n(k.from.y)}`;
      if (k.r > 0) d += ` A${n(k.r)} ${n(k.r)} 0 0 ${k.sweep} ${n(k.to.x)} ${n(k.to.y)}`;
    }
    d += ' Z';
    for (const h of o.holes || []) {
      const r = (Number(h.d) || 0) / 2;
      if (r <= 0) continue;
      d += ` M${n(h.x - r)} ${n(h.y)} A${n(r)} ${n(r)} 0 1 0 ${n(h.x + r)} ${n(h.y)} A${n(r)} ${n(r)} 0 1 0 ${n(h.x - r)} ${n(h.y)} Z`;
    }
    return d;
  }

  /** First sub-path of any SVG path → points (curves and arcs become their end points). */
  function pointsFromPath(d) {
    const tok = String(d || '').match(/[a-zA-Z]|-?(?:\d+\.?\d*|\.\d+)(?:e[-+]?\d+)?/g) || [];
    const sizes = { M: 2, L: 2, H: 1, V: 1, C: 6, S: 4, Q: 4, T: 2, A: 7, Z: 0 };
    const pts = [];
    let i = 0, cmd = '', x = 0, y = 0, started = false;
    while (i < tok.length) {
      if (/^[a-zA-Z]$/.test(tok[i])) cmd = tok[i++];
      const C = cmd.toUpperCase(), rel = cmd !== C;
      if (C === 'Z') { if (started) break; continue; }
      if (!(C in sizes)) break;
      const a = tok.slice(i, i + sizes[C]).map(Number);
      if (a.length < sizes[C] || a.some(isNaN)) break;
      i += sizes[C];
      if (C === 'M' && started) break;           // a second sub-path (e.g. a hole): stop
      if (C === 'H') x = rel ? x + a[0] : a[0];
      else if (C === 'V') y = rel ? y + a[0] : a[0];
      else { const ex = a[a.length - 2], ey = a[a.length - 1]; x = rel ? x + ex : ex; y = rel ? y + ey : ey; }
      pts.push({ x: r2(x), y: r2(y), r: 0 });
      started = true;
      if (C === 'M') cmd = rel ? 'l' : 'L';
    }
    if (pts.length > 1) {
      const f = pts[0], l = pts[pts.length - 1];
      if (f.x === l.x && f.y === l.y) pts.pop();
    }
    return pts;
  }

  window.shapeOutlinePath = shapeOutlinePath;

  document.addEventListener('alpine:init', () => {
    window.Alpine.data('shapeEditor', (outline, w, h, path) => ({
      outline, w, h, path,
      sel: null,        // { kind: 'pt' | 'hole', i }
      drag: null,
      snap: 0.5,
      history: [],

      init() {
        if (!this.outline && !String(this.path || '').trim()) this.reset(false);
      },

      W() { return Math.max(Number(this.w) || 60, 1); },
      H() { return Math.max(Number(this.h) || 40, 1); },

      commit(o) {
        this.outline = clone(o);
        this.path = shapeOutlinePath(this.outline);
      },
      remember() {
        this.history.push(clone(this.outline));
        if (this.history.length > 60) this.history.shift();
      },
      undo() {
        if (!this.history.length) return;
        this.sel = null;
        this.commit(this.history.pop());
      },

      reset(remember = true) {
        if (remember && this.outline) this.remember();
        const W = this.W(), H = this.H();
        this.sel = null;
        this.commit({ points: [{ x: 0, y: 0, r: 0 }, { x: W, y: 0, r: 0 }, { x: W, y: H, r: 0 }, { x: 0, y: H, r: 0 }], holes: [] });
      },
      importPath() {
        const pts = pointsFromPath(this.path);
        if (pts.length < 3) { this.reset(false); return; }
        this.sel = null;
        this.commit({ points: pts, holes: [] });
      },
      addHole() {
        this.remember();
        const o = clone(this.outline);
        o.holes = o.holes || [];
        o.holes.push({ x: r2(this.W() / 2), y: r2(this.H() / 2), d: r2(Math.max(Math.min(this.W(), this.H()) / 5, 1)) });
        this.sel = { kind: 'hole', i: o.holes.length - 1 };
        this.commit(o);
      },
      flipX() {
        this.remember();
        const W = this.W(), o = clone(this.outline);
        o.points.forEach((p) => { p.x = r2(W - p.x); });
        (o.holes || []).forEach((p) => { p.x = r2(W - p.x); });
        this.commit(o);
      },
      flipY() {
        this.remember();
        const H = this.H(), o = clone(this.outline);
        o.points.forEach((p) => { p.y = r2(H - p.y); });
        (o.holes || []).forEach((p) => { p.y = r2(H - p.y); });
        this.commit(o);
      },
      /** Quarter turn clockwise: the drawing box swaps width and height. */
      rotate() {
        this.remember();
        const W = this.W(), H = this.H(), o = clone(this.outline);
        const turn = (p) => { const x = p.x; p.x = r2(H - p.y); p.y = r2(x); };
        o.points.forEach(turn);
        (o.holes || []).forEach(turn);
        this.w = H; this.h = W;
        this.commit(o);
      },
      /** Stretch every point to a new box size (keeps the shape's look). */
      fitTo(newW, newH) {
        const W = this.W(), H = this.H();
        newW = Number(newW); newH = Number(newH);
        if (!(newW > 0 && newH > 0) || !this.outline) return;
        this.remember();
        const o = clone(this.outline), sx = newW / W, sy = newH / H;
        o.points.forEach((p) => { p.x = r2(p.x * sx); p.y = r2(p.y * sy); });
        (o.holes || []).forEach((p) => { p.x = r2(p.x * sx); p.y = r2(p.y * sy); });
        this.w = newW; this.h = newH;
        this.commit(o);
      },

      /** Move the shape to the top-left corner and shrink the box around it. */
      fitBox() {
        if (!this.outline) return;
        this.remember();
        const o = clone(this.outline);
        const xs = o.points.map((p) => p.x).concat((o.holes || []).flatMap((p) => [p.x - p.d / 2, p.x + p.d / 2]));
        const ys = o.points.map((p) => p.y).concat((o.holes || []).flatMap((p) => [p.y - p.d / 2, p.y + p.d / 2]));
        const minX = Math.min(...xs), minY = Math.min(...ys);
        o.points.forEach((p) => { p.x = r2(p.x - minX); p.y = r2(p.y - minY); });
        (o.holes || []).forEach((p) => { p.x = r2(p.x - minX); p.y = r2(p.y - minY); });
        this.w = r2(Math.max(...xs) - minX) || 1;
        this.h = r2(Math.max(...ys) - minY) || 1;
        this.commit(o);
      },

      item() {
        if (!this.sel || !this.outline) return null;
        const list = this.sel.kind === 'pt' ? this.outline.points : (this.outline.holes || []);
        return list[this.sel.i] || null;
      },
      setProp(key, value) {
        const v = Number(value);
        if (!this.item() || isNaN(v)) return;
        this.remember();
        const o = clone(this.outline);
        (this.sel.kind === 'pt' ? o.points : o.holes)[this.sel.i][key] = r2(key === 'x' || key === 'y' ? v : Math.max(v, 0));
        this.commit(o);
      },
      removeSelected() {
        if (!this.sel) return;
        const o = clone(this.outline);
        if (this.sel.kind === 'pt') {
          if (o.points.length <= 3) return;
          this.remember();
          o.points.splice(this.sel.i, 1);
        } else {
          this.remember();
          o.holes.splice(this.sel.i, 1);
        }
        this.sel = null;
        this.commit(o);
      },

      snapV(v) { const s = Number(this.snap) || 0.5; return r2(Math.round(v / s) * s); },
      toMm(e) {
        const svg = this.$refs.stage.querySelector('svg');
        const pt = svg.createSVGPoint();
        pt.x = e.clientX; pt.y = e.clientY;
        const p = pt.matrixTransform(svg.getScreenCTM().inverse());
        const pad = this.pad();
        return {
          x: Math.min(Math.max(this.snapV(p.x), -pad), this.W() + pad),
          y: Math.min(Math.max(this.snapV(p.y), -pad), this.H() + pad),
        };
      },

      down(e) {
        if (!this.outline || e.button > 0) return;
        const t = e.target.closest('[data-k]');
        this.$refs.stage.focus({ preventScroll: true });
        if (!t) { this.sel = null; return; }
        const k = t.dataset.k, i = Number(t.dataset.i);
        this.remember();
        if (k === 'edge') {
          const o = clone(this.outline), p = this.toMm(e);
          o.points.splice(i + 1, 0, { x: p.x, y: p.y, r: 0 });
          this.commit(o);
          this.sel = { kind: 'pt', i: i + 1 };
        } else {
          this.sel = { kind: k, i };
        }
        this.drag = { ...this.sel, moved: false };
        this.$refs.stage.setPointerCapture(e.pointerId);
        e.preventDefault();
      },
      move(e) {
        if (!this.drag) return;
        const p = this.toMm(e), o = clone(this.outline);
        const item = (this.drag.kind === 'pt' ? o.points : o.holes)[this.drag.i];
        if (!item || (item.x === p.x && item.y === p.y)) return;
        item.x = p.x; item.y = p.y;
        this.drag.moved = true;
        this.commit(o);
      },
      up() {
        if (this.drag && !this.drag.moved && this.history.length) this.history.pop(); // a click, not a change
        this.drag = null;
      },
      dbl(e) {
        const t = e.target.closest('[data-k="pt"], [data-k="hole"]');
        if (!t) return;
        this.sel = { kind: t.dataset.k, i: Number(t.dataset.i) };
        this.removeSelected();
      },
      key(e) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'z') { e.preventDefault(); this.undo(); return; }
        if (!this.item()) return;
        const step = (Number(this.snap) || 0.5) * (e.shiftKey ? 10 : 1);
        const moves = { ArrowLeft: [-step, 0], ArrowRight: [step, 0], ArrowUp: [0, -step], ArrowDown: [0, step] };
        if (moves[e.key]) {
          e.preventDefault();
          this.remember();
          const o = clone(this.outline);
          const it = (this.sel.kind === 'pt' ? o.points : o.holes)[this.sel.i];
          it.x = r2(it.x + moves[e.key][0]); it.y = r2(it.y + moves[e.key][1]);
          this.commit(o);
        } else if (e.key === 'Delete' || e.key === 'Backspace') {
          e.preventDefault();
          this.removeSelected();
        }
      },

      pad() { return Math.max(this.W(), this.H()) * 0.06 + 2; },
      markup() {
        const W = this.W(), H = this.H(), pad = this.pad(), span = Math.max(W, H);
        const vb = `${-pad} ${-pad} ${W + 2 * pad} ${H + 2 * pad}`;
        const step = span > 150 ? 5 : 1, major = span > 150 ? 25 : 5;
        let grid = '';
        for (let x = 0; x <= W + 1e-6; x += step) grid += `<line class="${Math.round(x) % major ? 'g' : 'gm'}" x1="${x}" y1="0" x2="${x}" y2="${H}"/>`;
        for (let y = 0; y <= H + 1e-6; y += step) grid += `<line class="${Math.round(y) % major ? 'g' : 'gm'}" x1="0" y1="${y}" x2="${W}" y2="${y}"/>`;
        // Handles ~4.5 px on screen whatever the box size.
        const st = this.$refs.stage, cw = (st && st.clientWidth) || 480, ch = (st && st.clientHeight) || 320;
        const hr = 4.5 * Math.max((W + 2 * pad) / cw, (H + 2 * pad) / ch);
        const font = Math.max(span * 0.028, 1.2);
        let out = `<svg viewBox="${vb}" preserveAspectRatio="xMidYMid meet" xmlns="http://www.w3.org/2000/svg">`
          + `<rect class="box" x="0" y="0" width="${W}" height="${H}"/>${grid}`
          + `<text class="dim" x="${W / 2}" y="${H + pad * 0.75}" font-size="${font}" text-anchor="middle">${n(W)} mm</text>`
          + `<text class="dim" x="${-pad * 0.55}" y="${H / 2}" font-size="${font}" text-anchor="middle" transform="rotate(-90 ${-pad * 0.55} ${H / 2})">${n(H)} mm</text>`;
        if (!this.outline) {
          if (this.path) out += `<path class="die ro" fill-rule="evenodd" d="${String(this.path).replace(/[^MmLlHhVvCcSsQqTtAaZz0-9\s,.\-eE]/g, '')}"/>`;
          return out + '</svg>';
        }
        out += `<path class="die" fill-rule="evenodd" d="${this.path}"/>`;
        const pts = this.outline.points;
        pts.forEach((p, i) => {
          const q = pts[(i + 1) % pts.length];
          out += `<line class="edge" data-k="edge" data-i="${i}" x1="${p.x}" y1="${p.y}" x2="${q.x}" y2="${q.y}"/>`;
        });
        (this.outline.holes || []).forEach((p, i) => {
          const on = this.sel && this.sel.kind === 'hole' && this.sel.i === i;
          out += `<rect class="hd${on ? ' on' : ''}" data-k="hole" data-i="${i}" x="${p.x - hr}" y="${p.y - hr}" width="${hr * 2}" height="${hr * 2}"/>`;
        });
        pts.forEach((p, i) => {
          const on = this.sel && this.sel.kind === 'pt' && this.sel.i === i;
          out += `<circle class="pt${on ? ' on' : ''}${p.r > 0 ? ' rd' : ''}" data-k="pt" data-i="${i}" cx="${p.x}" cy="${p.y}" r="${hr}"/>`;
        });
        return out + '</svg>';
      },
    }));
  });
})();

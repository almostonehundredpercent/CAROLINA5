/*!
 * Carolina Area Chart: dependency-free, static SVG line/area chart for the admin.
 * ~4 KB minified. No animation, no filters, no blur. Reads colors from CSS variables.
 *
 *   var chart = CarolinaAreaChart.render(el, {
 *     labels: ['Dec 1', 'Dec 2', ...],
 *     values: [20095, 1156, -700, ...],
 *     format: 'peso',            // 'peso' | 'count' | { integer, tick(v), value(v), short(v), delta(v) }
 *     ariaLabel: 'Net payments, Dec 1 to Dec 6'
 *   });
 *   chart.update({ labels: [...], values: [...], format: 'count' });
 *   chart.destroy();
 */
(function (global) {
  'use strict';

  var CSS = [
    '.cac{--cac-line-a:#f0a020;--cac-line-b:#c27500;--cac-fill:#e39a1f;--cac-neg:#c0392b;--cac-grid:rgba(43,26,18,.12);--cac-zero:rgba(43,26,18,.30);--cac-text:rgba(43,26,18,.66);--cac-ink:#2b1a12;--cac-surface:#fffaf3;--cac-tip-bg:#fffaf3;--cac-tip-border:rgba(122,76,20,.20);--cac-up:#25683f;--cac-up-bg:rgba(47,125,79,.12);--cac-down:#a2362b;--cac-down-bg:rgba(178,58,46,.12);--cac-pill-bg:#2b1a12;--cac-pill-text:#fffaf3}',
    /* Map this selector to the admin's real dark-mode hook. */
    'html[data-theme="dark"] .cac,html.dark .cac,.cac[data-theme="dark"]{--cac-line-a:#f7b538;--cac-line-b:#e39a1f;--cac-fill:#f0a020;--cac-neg:#ff8a7a;--cac-grid:rgba(255,255,255,.10);--cac-zero:rgba(255,255,255,.28);--cac-text:rgba(251,245,238,.68);--cac-ink:#fbf5ee;--cac-surface:#1c110d;--cac-tip-bg:#231712;--cac-tip-border:rgba(255,255,255,.14);--cac-up:#7bd3a0;--cac-up-bg:rgba(123,211,160,.14);--cac-down:#ff9a8d;--cac-down-bg:rgba(255,154,141,.14);--cac-pill-bg:#fbf5ee;--cac-pill-text:#1c110d}',
    '.cac{position:relative;width:100%;font-size:12px;line-height:1.2;font-family:inherit;color:var(--cac-text);touch-action:pan-y;-webkit-tap-highlight-color:transparent;outline:none}',
    '.cac:focus-visible{outline:2px solid #f0a020;outline-offset:4px;border-radius:12px}',
    '.cac svg{display:block;width:100%;height:auto;overflow:visible}',
    '.cac-grid{stroke:var(--cac-grid);stroke-width:1;stroke-dasharray:2 5}',
    '.cac-zero{stroke:var(--cac-zero);stroke-width:1}',
    '.cac-tick{fill:var(--cac-text);font-size:12px;font-variant-numeric:tabular-nums}',
    '.cac-ty{text-anchor:end}.cac-tx{text-anchor:middle}',
    '.cac-glow{fill:none;stroke:var(--cac-line-a);stroke-width:8;stroke-opacity:.12;stroke-linecap:round;stroke-linejoin:round}',
    '.cac-line{fill:none;stroke-width:2.75;stroke-linecap:round;stroke-linejoin:round}',
    '.cac-cross{stroke:var(--cac-zero);stroke-width:1;stroke-dasharray:3 4}',
    '.cac-dot{fill:var(--cac-surface);stroke:var(--cac-line-b);stroke-width:2}',
    '.cac-halo{fill:var(--cac-line-a);opacity:.22}',
    '.cac-end{fill:var(--cac-line-b);stroke:var(--cac-surface);stroke-width:2.5}',
    '.cac-pill{fill:var(--cac-pill-bg)}',
    '.cac-pt{fill:var(--cac-pill-text);font-size:12px;font-weight:600;text-anchor:middle;font-variant-numeric:tabular-nums}',
    '.cac-tip{position:absolute;left:0;top:0;z-index:2;pointer-events:none;opacity:0;min-width:116px;padding:8px 12px;background:var(--cac-tip-bg);border:1px solid var(--cac-tip-border);border-radius:12px;box-shadow:0 4px 14px rgba(0,0,0,.14);transition:opacity .12s}',
    '.cac-tip.is-on{opacity:1}',
    '.cac-tl{color:var(--cac-text);font-size:12px}',
    '.cac-tv{margin-top:2px;color:var(--cac-ink);font-size:16px;font-weight:700;font-variant-numeric:tabular-nums}',
    '.cac-td{display:inline-block;margin-top:5px;padding:2px 8px;border-radius:999px;font-size:11.5px;font-weight:600;font-variant-numeric:tabular-nums}',
    '.cac-td.up{color:var(--cac-up);background:var(--cac-up-bg)}',
    '.cac-td.down{color:var(--cac-down);background:var(--cac-down-bg)}',
    '.cac-sr{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}',
    '.cac-act.is-sliding :is(.cac-cross,.cac-marker){transition:transform 180ms cubic-bezier(.22,1,.36,1)}',
    '.cac-tip.is-sliding{transition:opacity .12s,transform 180ms cubic-bezier(.22,1,.36,1)}',
    '@media (prefers-reduced-motion:reduce){.cac-tip,.cac-tip.is-sliding,.cac-act.is-sliding :is(.cac-cross,.cac-marker){transition:none}}'
  ].join('\n');

  var DEFAULTS = {
    height: 280,
    heightSmall: 220,
    ticks: 4,
    padX: 14,
    dots: 'auto',
    endLabel: true,
    format: 'peso',
    ariaLabel: '',
    srHeaders: ['Period', 'Value']
  };

  var uid = 0;

  function injectCSS() {
    if (document.getElementById('cac-style')) return;
    var s = document.createElement('style');
    s.id = 'cac-style';
    s.textContent = CSS;
    document.head.appendChild(s);
  }

  function esc(s) {
    return String(s).replace(/[&<>"]/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c];
    });
  }

  function assign(t) {
    for (var i = 1; i < arguments.length; i++) {
      var s = arguments[i];
      if (s) for (var k in s) if (Object.prototype.hasOwnProperty.call(s, k)) t[k] = s[k];
    }
    return t;
  }

  function trim1(n) { return String(Math.round(n * 10) / 10); }
  function hasCents(v) { return Math.abs(v - Math.round(v)) > 0.004; }
  function num(v) { return (v < 0 ? '\u2212' : '') + Math.abs(v).toLocaleString('en-US'); }
  function money(v, d) {
    return (v < 0 ? '\u2212' : '') + '\u20B1' + Math.abs(v).toLocaleString('en-US', {
      minimumFractionDigits: d, maximumFractionDigits: d
    });
  }

  var FORMATS = {
    peso: {
      integer: false,
      tick: function (v) {
        var a = Math.abs(v), s;
        if (a >= 1e6) s = trim1(a / 1e6) + 'M';
        else if (a >= 1e3) s = trim1(a / 1e3) + 'k';
        else s = String(Math.round(a));
        return (v < 0 ? '\u2212' : '') + '\u20B1' + s;
      },
      value: function (v) { return money(v, 2); },
      short: function (v) { return money(v, hasCents(v) ? 2 : 0); },
      delta: function (v) { return money(Math.abs(v), hasCents(v) ? 2 : 0); }
    },
    count: {
      integer: true,
      tick: function (v) { return num(v); },
      value: function (v) { return num(v); },
      short: function (v) { return num(v); },
      delta: function (v) { return num(Math.abs(v)); }
    }
  };

  /* Smallest "nice" step (1, 2, 2.5, 5 x 10^n) that keeps the axis at or under maxTicks labels. */
  function pickStep(dMin, dMax, maxTicks, integer) {
    var span = dMax - dMin;
    var e0 = Math.floor(Math.log(span / maxTicks) / Math.LN10) - 1;
    var mults = integer ? [1, 2, 5] : [1, 2, 2.5, 5];
    for (var e = e0; e < e0 + 8; e++) {
      for (var j = 0; j < mults.length; j++) {
        var step = mults[j] * Math.pow(10, e);
        if (integer && step < 1) continue;
        var count = Math.floor(dMax / step + 1e-9) - Math.ceil(dMin / step - 1e-9) + 1;
        if (count <= maxTicks) return step;
      }
    }
    return span;
  }

  /* Monotone cubic (Fritsch-Carlson): smooth, never overshoots below a low point. */
  function monotone(p) {
    var n = p.length, i;
    if (!n) return '';
    var d = 'M' + p[0][0] + ',' + p[0][1];
    if (n === 1) return d;
    var dx = [], m = [], t = [];
    for (i = 0; i < n - 1; i++) {
      dx[i] = p[i + 1][0] - p[i][0];
      m[i] = (p[i + 1][1] - p[i][1]) / dx[i];
    }
    t[0] = m[0];
    t[n - 1] = m[n - 2];
    for (i = 1; i < n - 1; i++) t[i] = m[i - 1] * m[i] <= 0 ? 0 : (m[i - 1] + m[i]) / 2;
    for (i = 0; i < n - 1; i++) {
      if (m[i] === 0) { t[i] = 0; t[i + 1] = 0; continue; }
      var a = t[i] / m[i], b = t[i + 1] / m[i], s = a * a + b * b;
      if (s > 9) {
        var tau = 3 / Math.sqrt(s);
        t[i] = tau * a * m[i];
        t[i + 1] = tau * b * m[i];
      }
    }
    for (i = 0; i < n - 1; i++) {
      var h = dx[i] / 3;
      d += 'C' + r2(p[i][0] + h) + ',' + r2(p[i][1] + t[i] * h) + ' ' +
        r2(p[i + 1][0] - h) + ',' + r2(p[i + 1][1] - t[i + 1] * h) + ' ' +
        r2(p[i + 1][0]) + ',' + r2(p[i + 1][1]);
    }
    return d;
  }
  function r2(v) { return Math.round(v * 100) / 100; }
  function clamp(v, lo, hi) { return Math.max(lo, Math.min(hi, v)); }

  function render(container, options) {
    injectCSS();
    var id = ++uid;
    var opts = assign({}, DEFAULTS, options);
    var state = { w: 0, xs: [], ys: [], vals: [], labels: [], fmt: null, active: -1, keyboard: false };
    var pointerRaf = 0, resizeRaf = 0, ro = null;

    container.classList.add('cac');
    if (!container.hasAttribute('tabindex')) container.setAttribute('tabindex', '0');
    container.setAttribute('role', 'group');

    function draw() {
      var W = Math.round(container.clientWidth);
      if (W < 40) return;
      state.w = W;

      var fmt = typeof opts.format === 'string' ? (FORMATS[opts.format] || FORMATS.peso) : opts.format;
      var labels = (opts.labels || []).map(String);
      var vals = (opts.values || []).map(function (v) { v = +v; return isFinite(v) ? v : 0; });
      var n = vals.length;
      if (!n) { container.innerHTML = ''; return; }

      var H = W < 420 ? opts.heightSmall : opts.height;
      var mn = Math.min.apply(null, vals), mx = Math.max.apply(null, vals);
      var range = mx - mn;
      var pad = range ? range * 0.08 : (Math.abs(mx) * 0.1 || 1);
      var dMin = mn >= 0 ? 0 : mn - pad;
      var dMax = mx + pad;

      var step = pickStep(dMin, dMax, opts.ticks + 1, fmt.integer);
      var ticks = [], t0 = Math.ceil(dMin / step - 1e-9);
      for (var k = 0; ; k++) {
        var tv = (t0 + k) * step;
        if (tv > dMax + 1e-9) break;
        ticks.push(Math.round(tv * 1e9) / 1e9);
      }

      var maxLen = 0;
      ticks.forEach(function (t) { maxLen = Math.max(maxLen, fmt.tick(t).length); });
      var L = Math.max(34, Math.round(maxLen * 6.9 + 18)), R = 18, T = 30, B = 32;
      var pw = W - L - R, ph = H - T - B;
      var px = Math.min(opts.padX, pw / 4);

      function X(i) { return n === 1 ? L + pw / 2 : L + px + i * (pw - 2 * px) / (n - 1); }
      function Y(v) { return T + (dMax - v) / (dMax - dMin) * ph; }

      var xs = [], ys = [], pts = [];
      for (var i = 0; i < n; i++) {
        xs.push(r2(X(i)));
        ys.push(r2(Y(vals[i])));
        pts.push([xs[i], ys[i]]);
      }
      var yBottom = T + ph;
      var y0 = dMin <= 0 && dMax >= 0 ? r2(Y(0)) : yBottom;
      var line = monotone(pts);
      var area = line + 'L' + xs[n - 1] + ',' + y0 + 'L' + xs[0] + ',' + y0 + 'Z';

      var gl = 'cac-l' + id, gp = 'cac-p' + id, gn = 'cac-n' + id, cp = 'cac-cp' + id, cn = 'cac-cn' + id;
      var s = '<svg viewBox="0 0 ' + W + ' ' + H + '" width="' + W + '" height="' + H + '" aria-hidden="true" focusable="false">';

      s += '<defs>' +
        '<linearGradient id="' + gl + '" gradientUnits="userSpaceOnUse" x1="' + L + '" y1="0" x2="' + (W - R) + '" y2="0">' +
        '<stop offset="0" style="stop-color:var(--cac-line-a)"/><stop offset="1" style="stop-color:var(--cac-line-b)"/></linearGradient>' +
        '<linearGradient id="' + gp + '" gradientUnits="userSpaceOnUse" x1="0" y1="' + T + '" x2="0" y2="' + y0 + '">' +
        '<stop offset="0" style="stop-color:var(--cac-fill);stop-opacity:.34"/><stop offset="1" style="stop-color:var(--cac-fill);stop-opacity:0"/></linearGradient>' +
        '<linearGradient id="' + gn + '" gradientUnits="userSpaceOnUse" x1="0" y1="' + y0 + '" x2="0" y2="' + yBottom + '">' +
        '<stop offset="0" style="stop-color:var(--cac-neg);stop-opacity:.24"/><stop offset="1" style="stop-color:var(--cac-neg);stop-opacity:.04"/></linearGradient>' +
        '<clipPath id="' + cp + '"><rect x="0" y="0" width="' + W + '" height="' + Math.max(0, y0) + '"/></clipPath>' +
        '<clipPath id="' + cn + '"><rect x="0" y="' + y0 + '" width="' + W + '" height="' + Math.max(0, H - y0) + '"/></clipPath>' +
        '</defs>';

      ticks.forEach(function (t) {
        var y = r2(Y(t));
        var isZero = t === 0 && dMin < 0;
        s += '<line class="' + (isZero ? 'cac-zero' : 'cac-grid') + '" x1="' + L + '" x2="' + (W - R) + '" y1="' + y + '" y2="' + y + '"/>';
        s += '<text class="cac-tick cac-ty" x="' + (L - 10) + '" y="' + (y + 4) + '">' + esc(fmt.tick(t)) + '</text>';
      });

      s += '<path d="' + area + '" fill="url(#' + gp + ')" clip-path="url(#' + cp + ')"/>';
      if (mn < 0) s += '<path d="' + area + '" fill="url(#' + gn + ')" clip-path="url(#' + cn + ')"/>';
      s += '<path class="cac-glow" d="' + line + '"/>';
      s += '<path class="cac-line" stroke="url(#' + gl + ')" d="' + line + '"/>';

      var lw = 0;
      labels.forEach(function (l) { lw = Math.max(lw, l.length); });
      lw = lw * 6.6 + 16;
      var sp = n > 1 ? (pw - 2 * px) / (n - 1) : pw;
      var every = Math.max(1, Math.ceil(lw / sp)), last = -1;
      for (i = 0; i < n; i += every) {
        s += '<text class="cac-tick cac-tx" x="' + xs[i] + '" y="' + (yBottom + 22) + '">' + esc(labels[i] || '') + '</text>';
        last = i;
      }
      if (last !== n - 1 && (n - 1 - last) * sp >= lw) {
        s += '<text class="cac-tick cac-tx" x="' + xs[n - 1] + '" y="' + (yBottom + 22) + '">' + esc(labels[n - 1] || '') + '</text>';
      }

      var showDots = opts.dots === true || (opts.dots === 'auto' && n <= 16);
      if (showDots) {
        for (i = 0; i < n - 1; i++) s += '<circle class="cac-dot" cx="' + xs[i] + '" cy="' + ys[i] + '" r="3.5"/>';
      }

      var ex = xs[n - 1], ey = ys[n - 1];
      s += '<g class="cac-endgrp"><circle class="cac-halo" cx="' + ex + '" cy="' + ey + '" r="10"/>' +
        '<circle class="cac-end" cx="' + ex + '" cy="' + ey + '" r="5.2"/>';
      if (opts.endLabel) {
        var txt = fmt.short(vals[n - 1]);
        var pwid = Math.round(txt.length * 7.2 + 20), phgt = 24;
        var py = ey - 14 - phgt;
        if (py < 2) py = ey + 16;
        var pxx = clamp(ex - pwid / 2, 2, W - pwid - 2);
        s += '<rect class="cac-pill" x="' + r2(pxx) + '" y="' + r2(py) + '" width="' + pwid + '" height="' + phgt + '" rx="12"/>' +
          '<text class="cac-pt" x="' + r2(pxx + pwid / 2) + '" y="' + r2(py + 16) + '">' + esc(txt) + '</text>';
      }
      s += '</g>';

      s += '<g class="cac-act" visibility="hidden"><line class="cac-cross" x1="0" x2="0" y1="' + T + '" y2="' + yBottom + '"/>' +
        '<g class="cac-marker"><circle class="cac-halo" cx="0" cy="0" r="11"/><circle class="cac-end" cx="0" cy="0" r="5.5"/></g></g>';
      s += '</svg>';

      s += '<div class="cac-tip" aria-hidden="true"></div><div class="cac-sr" aria-live="polite"></div>';
      s += '<table class="cac-sr"><caption>' + esc(opts.ariaLabel) + '</caption><thead><tr><th>' + esc(opts.srHeaders[0]) +
        '</th><th>' + esc(opts.srHeaders[1]) + '</th></tr></thead><tbody>';
      for (i = 0; i < n; i++) s += '<tr><td>' + esc(labels[i] || '') + '</td><td>' + esc(fmt.value(vals[i])) + '</td></tr>';
      s += '</tbody></table>';

      container.innerHTML = s;
      if (opts.ariaLabel) container.setAttribute('aria-label', opts.ariaLabel);
      state.xs = xs; state.ys = ys; state.vals = vals; state.labels = labels; state.fmt = fmt; state.active = -1;
      state.T = T; state.yBottom = yBottom;
    }

    function setActive(i, fromKey) {
      if (i === state.active) return;
      var svg = container.querySelector('svg');
      if (!svg) return;
      var sliding = state.active >= 0 && i >= 0;
      state.active = i;
      var act = svg.querySelector('.cac-act'), endg = svg.querySelector('.cac-endgrp');
      var tip = container.querySelector('.cac-tip');
      act.classList.toggle('is-sliding', sliding);
      tip.classList.toggle('is-sliding', sliding);
      if (i < 0) {
        act.setAttribute('visibility', 'hidden');
        if (endg) endg.removeAttribute('visibility');
        tip.classList.remove('is-on');
        return;
      }
      var x = state.xs[i], y = state.ys[i], v = state.vals[i], fmt = state.fmt;
      act.querySelector('.cac-cross').style.transform = 'translateX(' + x + 'px)';
      act.querySelector('.cac-marker').style.transform = 'translate(' + x + 'px,' + y + 'px)';
      act.setAttribute('visibility', 'visible');
      if (endg) endg.setAttribute('visibility', 'hidden');

      var html = '<div class="cac-tl">' + esc(state.labels[i] || '') + '</div><div class="cac-tv">' + esc(fmt.value(v)) + '</div>';
      if (i > 0 && v !== state.vals[i - 1]) {
        var up = v > state.vals[i - 1];
        html += '<span class="cac-td ' + (up ? 'up' : 'down') + '">' + (up ? '\u25B2 ' : '\u25BC ') + esc(fmt.delta(v - state.vals[i - 1])) + '</span>';
      }
      tip.innerHTML = html;
      var tw = tip.offsetWidth, th = tip.offsetHeight;
      var left = clamp(x - tw / 2, 0, Math.max(0, state.w - tw));
      var top = y - th - 14;
      if (top < 0) top = y + 16;
      tip.style.transform = 'translate3d(' + Math.round(left) + 'px,' + Math.round(top) + 'px,0)';
      tip.classList.add('is-on');
      if (fromKey) container.querySelector('[aria-live]').textContent = (state.labels[i] || '') + ': ' + fmt.value(v);
    }

    function idxFromEvent(e) {
      var n = state.xs.length;
      if (n < 2) return 0;
      var r = container.getBoundingClientRect();
      var x = (e.clientX - r.left) * (state.w / (r.width || 1));
      var stepX = (state.xs[n - 1] - state.xs[0]) / (n - 1);
      return clamp(Math.round((x - state.xs[0]) / stepX), 0, n - 1);
    }

    function onPointer(e) {
      cancelAnimationFrame(pointerRaf);
      pointerRaf = requestAnimationFrame(function () {
        state.keyboard = false;
        setActive(idxFromEvent(e));
      });
    }
    function onLeave() {
      cancelAnimationFrame(pointerRaf);
      if (!state.keyboard) setActive(-1);
    }
    function onKey(e) {
      var n = state.vals.length;
      if (!n) return;
      var i = state.active;
      if (e.key === 'ArrowRight') i = i < 0 ? 0 : Math.min(n - 1, i + 1);
      else if (e.key === 'ArrowLeft') i = i < 0 ? n - 1 : Math.max(0, i - 1);
      else if (e.key === 'Home') i = 0;
      else if (e.key === 'End') i = n - 1;
      else if (e.key === 'Escape') { state.keyboard = false; setActive(-1); return; }
      else return;
      e.preventDefault();
      state.keyboard = true;
      setActive(i, true);
    }
    function onBlur() { state.keyboard = false; setActive(-1); }

    container.addEventListener('pointermove', onPointer);
    container.addEventListener('pointerdown', onPointer);
    container.addEventListener('pointerleave', onLeave);
    container.addEventListener('pointercancel', onLeave);
    container.addEventListener('keydown', onKey);
    container.addEventListener('focusout', onBlur);

    function onResize() {
      cancelAnimationFrame(resizeRaf);
      resizeRaf = requestAnimationFrame(function () {
        if (Math.abs(container.clientWidth - state.w) > 1) draw();
      });
    }
    if ('ResizeObserver' in global) {
      ro = new ResizeObserver(onResize);
      ro.observe(container);
    } else {
      global.addEventListener('resize', onResize);
    }

    draw();

    return {
      update: function (next) { assign(opts, next); state.w = 0; draw(); },
      destroy: function () {
        if (ro) ro.disconnect(); else global.removeEventListener('resize', onResize);
        container.removeEventListener('pointermove', onPointer);
        container.removeEventListener('pointerdown', onPointer);
        container.removeEventListener('pointerleave', onLeave);
        container.removeEventListener('pointercancel', onLeave);
        container.removeEventListener('keydown', onKey);
        container.removeEventListener('focusout', onBlur);
        cancelAnimationFrame(pointerRaf); cancelAnimationFrame(resizeRaf);
        container.innerHTML = '';
      }
    };
  }

  global.CarolinaAreaChart = { render: render, formats: FORMATS };
})(window);

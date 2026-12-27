/* Choosing the place of the menu of languages: click a part of the page, choose the side, save. */
(function (d) {
  var P = SITRP, T = P.t, el = null, pos = P.pos || 'before', me = d.createElement('span'), line = d.createElement('div'), bar = d.createElement('div');
  me.className = 'sitr-at'; me.innerHTML = P.h; me.style.outline = '2px solid #2271b1';
  line.style.cssText = 'position:fixed;z-index:2147483600;pointer-events:none;border:2px dashed #2271b1;background:#2271b11a;display:none';
  bar.style.cssText = 'position:fixed;z-index:2147483601;left:50%;bottom:24px;transform:translateX(-50%);max-width:calc(100vw - 24px);box-sizing:border-box;background:#1d2327;color:#fff;font:15px/1.4 sans-serif;padding:14px 18px;border-radius:10px;box-shadow:0 10px 40px #0007;display:flex;flex-wrap:wrap;gap:8px;align-items:center';
  d.body.append(line, bar);
  function esc(s) { return window.CSS && CSS.escape ? CSS.escape(s) : s; }
  function one(s, e) { try { return d.querySelector(s) === e; } catch (x) { return false; } }
  function sel(e) {
    if (e.id && !/\d{3,}/.test(e.id) && one('#' + esc(e.id), e)) return '#' + esc(e.id);
    var out = '', n = e;
    for (; n && n !== d.documentElement; n = n.parentElement) {
      var s = n.tagName.toLowerCase(), k = [].filter.call(n.classList, function (c) { return !/^(is-|has-|active|open|current|sitr-|show|sticky|scrolled|hover|focus)|--active|current[-_]/.test(c); }).slice(0, 3);
      if (n.id && !/\d{3,}/.test(n.id)) s = '#' + esc(n.id); else if (k.length) s += '.' + k.map(esc).join('.');
      var t = out ? s + ' > ' + out : s;
      if (one(t, e)) return t;
      if (n.parentElement) { var same = [].filter.call(n.parentElement.children, function (x) { return x.tagName === n.tagName && x !== me; }); if (same.length > 1) { s += ':nth-of-type(' + (same.indexOf(n) + 1) + ')'; t = out ? s + ' > ' + out : s; } }
      if (one(t, e)) return t;
      out = t;
    }
    return out;
  }
  function btn(t, f, on) { var b = d.createElement('button'); b.type = 'button'; b.textContent = t; b.style.cssText = 'all:unset;cursor:pointer;padding:8px 14px;border-radius:6px;font:600 14px sans-serif;background:' + (on ? '#2271b1' : '#3c434a') + ';color:#fff'; b.onclick = f; b.onfocus = function () { b.style.outline = '2px solid #fff'; }; b.onblur = function () { b.style.outline = ''; }; return b; }
  function show(e) { var b = e.getBoundingClientRect(); line.style.display = 'block'; line.style.left = b.left + 'px'; line.style.top = b.top + 'px'; line.style.width = b.width - 4 + 'px'; line.style.height = b.height - 4 + 'px'; }
  function put() { el.insertAdjacentElement({ before: 'beforebegin', after: 'afterend', start: 'afterbegin', end: 'beforeend' }[pos], me); show(el); draw(); }
  function text(t) { var s = d.createElement('span'); s.textContent = t; s.setAttribute('role', 'status'); s.style.cssText = 'flex:1 1 100%'; return s; }
  function draw(msg) {
    bar.replaceChildren(text(msg || T.ask));
    if (el) {
      ['before', 'after', 'start', 'end'].forEach(function (k) { bar.append(btn(T[k], function () { pos = k; put(); }, pos === k)); });
      if (el.parentElement && el.parentElement !== d.body) bar.append(btn(T.up, function () { var p = el.parentElement; me.remove(); el = p; put(); }));
      bar.append(btn(T.save, function () {
        me.remove(); var s = sel(el);
        fetch(P.rest, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': P.nonce }, body: JSON.stringify({ sel: s, pos: pos }) }).then(function (r) { return r.ok ? r.json() : {}; }).then(function (j) { if (j.ok) location.href = P.back + '&ok=1'; else { put(); draw(T.fail); } }).catch(function () { put(); draw(T.fail); });
      }, true));
    }
    bar.append(btn(T.cancel, function () { location.href = P.back; }));
  }
  function mine(e) { return bar.contains(e.target) || me.contains(e.target); }
  d.addEventListener('mousemove', function (e) { if (!el && !mine(e) && e.target !== d.documentElement) show(e.target); }, true);
  ['mousedown', 'mouseup', 'pointerdown', 'pointerup', 'touchstart', 'submit'].forEach(function (n) { d.addEventListener(n, function (e) { if (!mine(e)) e.stopPropagation(); }, true); });
  d.addEventListener('click', function (e) {
    if (bar.contains(e.target)) return;
    e.preventDefault(); e.stopPropagation(); if (me.contains(e.target)) return;
    var t = e.target; if (t.closest('svg')) t = t.closest('svg').parentElement; if (t === d.body || t === d.documentElement) return;
    me.remove(); el = t; put();
  }, true);
  window.addEventListener('scroll', function () { if (el) show(el); }, true);
  draw();
  if (P.sel) { try { el = d.querySelector(P.sel); } catch (x) { } if (el) put(); }
})(document);

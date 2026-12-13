/* Trafex: carro, cotizador, despacho y formularios. Sin dependencias. */
(function () {
  'use strict';
  var DATA = JSON.parse(document.getElementById('tfx-data').textContent);
  var P = {}; DATA.p.forEach(function (p) { P[p.s] = p; });
  var SHIP = DATA.ship;
  var IVA = 0.19;

  /* ---------- utilidades ---------- */
  function $(s, r) { return (r || document).querySelector(s); }
  function $$(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
  function clp(n) { return '$' + Math.round(n).toLocaleString('es-CL'); }
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function img(k) { return '/img/p/' + k + '.webp'; }
  function url(s) { return '/producto/' + s + '/'; }
  function int(v, d) { v = parseInt(v, 10); return isNaN(v) ? d : v; }
  var mem = {};
  function load(k) { try { var v = localStorage.getItem(k); return v ? JSON.parse(v) : []; } catch (e) { return mem[k] || []; } }
  function save(k, v) { mem[k] = v; try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
  function clean(list) { return list.filter(function (l) { return P[l.s] && l.q > 0; }).map(function (l) { return { s: l.s, q: Math.min(9999, l.q) }; }); }

  var KC = 'tfx_cart', KQ = 'tfx_quote';
  function cart() { return clean(load(KC)).filter(function (l) { return P[l.s].p; }); }
  function quote() { return clean(load(KQ)); }
  function add(k, s, q) {
    var list = k === KC ? cart() : quote(), f = list.filter(function (l) { return l.s === s; })[0];
    if (f) f.q += q; else list.push({ s: s, q: q });
    save(k, clean(list)); refresh();
  }
  function setQ(k, s, q) {
    var list = (k === KC ? cart() : quote()).map(function (l) { return l.s === s ? { s: s, q: q } : l; });
    save(k, clean(list)); refresh();
  }
  function sub(list) { return list.reduce(function (a, l) { return a + (P[l.s].p || 0) * l.q; }, 0); }
  function units(list) { return list.reduce(function (a, l) { return a + l.q; }, 0); }

  /* despacho: % del neto según región (o comuna, si tiene uno propio), con mínimo */
  function region(id) { return SHIP.r.filter(function (r) { return r.id === id; })[0]; }
  function shipCost(regionId, comuna, net) {
    var r = region(regionId); if (!r || net <= 0) return null;
    var pct = (comuna && SHIP.pc && SHIP.pc[comuna] != null) ? SHIP.pc[comuna] : r.pct;
    return { cost: Math.max(SHIP.min, Math.round(net * pct / 100)), pct: pct, dias: r.dias, nombre: r.nombre };
  }
  function fillRegions(sel) {
    if (!sel || sel.options.length > 1) return;
    SHIP.r.forEach(function (r) { var o = document.createElement('option'); o.value = r.id; o.textContent = r.nombre; sel.appendChild(o); });
  }

  /* ---------- contadores ---------- */
  function refresh() {
    var c = cart(), q = quote();
    $$('[data-count-cart]').forEach(function (e) { e.textContent = units(c); });
    $$('[data-count-quote]').forEach(function (e) { e.textContent = q.length; });
    renderDrawer(); renderModal(); renderCartPage(); renderCheckout(); renderQuotePage();
  }

  function stepper(k, l) {
    return '<div class="qty" data-k="' + k + '" data-s="' + l.s + '"><button type="button" data-step="-1" aria-label="Menos">−</button>' +
      '<input type="number" min="1" max="9999" value="' + l.q + '" aria-label="Cantidad" data-qin><button type="button" data-step="1" aria-label="Más">+</button></div>';
  }

  /* ---------- carro lateral ---------- */
  var scrim = $('[data-scrim]'), drawer = $('[data-drawer]'), qm = $('[data-qmodal]'), lastFocus = null;
  function open(el) { lastFocus = document.activeElement; scrim.classList.add('on'); el.classList.add('on'); el.setAttribute('aria-hidden', 'false'); var x = $('[data-close]', el); if (x) x.focus(); }
  function closeAll() { [drawer, qm].forEach(function (el) { el.classList.remove('on'); el.setAttribute('aria-hidden', 'true'); }); scrim.classList.remove('on'); if (lastFocus && lastFocus.focus) lastFocus.focus(); }
  scrim.addEventListener('click', closeAll);
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeAll(); });
  $$('[data-close]').forEach(function (b) { b.addEventListener('click', closeAll); });

  function renderDrawer() {
    var c = cart(), box = $('[data-drawer-items]');
    if (!c.length) { box.innerHTML = '<div class="empty" style="margin-top:16px">Tu carro está vacío.</div>'; $('[data-drawer-foot]').style.display = 'none'; return; }
    $('[data-drawer-foot]').style.display = '';
    box.innerHTML = c.map(function (l) {
      var p = P[l.s];
      return '<div class="di"><img src="' + img(p.i) + '" alt=""><div><a href="' + url(l.s) + '">' + esc(p.n) + '</a><small>' + l.q + ' × ' + clp(p.p) + ' + IVA</small></div>' +
        '<button class="rm" data-rm="' + KC + '" data-s="' + l.s + '" aria-label="Quitar ' + esc(p.n) + '">×</button></div>';
    }).join('');
    $('[data-drawer-sub]').textContent = clp(sub(c));
  }
  function renderModal() {
    var q = quote(), box = $('[data-qmodal-items]');
    box.innerHTML = q.length ? q.map(function (l) {
      var p = P[l.s];
      return '<div class="qline"><img src="' + img(p.i) + '" alt=""><a href="' + url(l.s) + '" style="text-decoration:none;font-weight:600">' + esc(p.n) + '</a>' + stepper(KQ, l) + '</div>';
    }).join('') : '<div class="empty">Tu cotizador está vacío.</div>';
  }

  /* ---------- clics globales ---------- */
  function qtyFor(btn) {
    var src = btn.getAttribute('data-qty-from'); if (!src) return 1;
    var i = $(src); return Math.max(1, Math.min(9999, int(i && i.value, 1)));
  }
  var toastT;
  function toast(msg) {
    var t = $('#tfx-toast'); if (!t) { t = document.createElement('div'); t.id = 'tfx-toast'; t.setAttribute('role', 'status'); t.style.cssText = 'position:fixed;left:50%;bottom:24px;transform:translateX(-50%);background:#1A1B1E;color:#fff;padding:12px 18px;border-radius:4px;z-index:100;font-size:14px;box-shadow:0 6px 24px rgba(0,0,0,.25)'; document.body.appendChild(t); }
    t.textContent = msg; t.style.display = 'block'; clearTimeout(toastT); toastT = setTimeout(function () { t.style.display = 'none'; }, 2600);
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-add-cart],[data-add-quote],[data-rm],[data-step],[data-open-cart],[data-open-quote],[data-burger],[data-calc-ship]');
    if (!b) return;
    if (b.hasAttribute('data-add-cart')) { add(KC, b.getAttribute('data-add-cart'), qtyFor(b)); open(drawer); }
    else if (b.hasAttribute('data-add-quote')) { add(KQ, b.getAttribute('data-add-quote'), qtyFor(b)); open(qm); }
    else if (b.hasAttribute('data-rm')) { setQ(b.getAttribute('data-rm'), b.getAttribute('data-s'), 0); }
    else if (b.hasAttribute('data-step')) {
      var w = b.closest('.qty'), inp = $('input', w), v = Math.max(1, Math.min(9999, int(inp.value, 1) + int(b.getAttribute('data-step'), 0)));
      inp.value = v; if (w.hasAttribute('data-k')) setQ(w.getAttribute('data-k'), w.getAttribute('data-s'), v); else inp.dispatchEvent(new Event('change'));
    }
    else if (b.hasAttribute('data-open-cart')) { if (location.pathname !== '/carro/' && location.pathname.indexOf('/checkout/') !== 0) { e.preventDefault(); open(drawer); } }
    else if (b.hasAttribute('data-open-quote')) { /* va directo a la página del cotizador */ }
    else if (b.hasAttribute('data-burger')) { var n = $('[data-catnav]'), on = n.classList.toggle('open'); b.setAttribute('aria-expanded', on); }
    else if (b.hasAttribute('data-calc-ship')) { calcPdp(); }
  });
  document.addEventListener('change', function (e) {
    var i = e.target; if (!i.matches('[data-qin]')) return;
    var w = i.closest('.qty'), v = Math.max(0, Math.min(9999, int(i.value, 1)));
    if (w && w.hasAttribute('data-k')) setQ(w.getAttribute('data-k'), w.getAttribute('data-s'), v || 1);
  });

  /* ---------- ficha de producto: calcular envío ---------- */
  function calcPdp() {
    var box = $('[data-shipcalc]'); if (!box) return;
    var sel = $('select', box), out = $('[data-ship-out]', box), price = Number(box.getAttribute('data-price')) || 0, q = qtyFor({ getAttribute: function () { return '#pdp-qty'; } });
    if (!sel.value) { out.innerHTML = '<span style="color:#CE362B">Selecciona una región.</span>'; return; }
    var r = shipCost(sel.value, '', price * q);
    out.innerHTML = r ? 'Despacho a <b>' + esc(r.nombre) + '</b>: <b>' + clp(r.cost) + ' + IVA</b> por ' + q + (q > 1 ? ' unidades' : ' unidad') + ' · ' + esc(r.dias) + '.' : '';
  }
  fillRegions($('[data-shipcalc] select'));
  var pq = $('#pdp-qty'); if (pq) pq.addEventListener('change', function () { pq.value = Math.max(1, Math.min(9999, int(pq.value, 1))); if ($('[data-ship-out]').textContent) calcPdp(); });

  /* ---------- página del carro ---------- */
  function renderCartPage() {
    var root = $('[data-cart-page]'); if (!root) return;
    var c = cart();
    if (!c.length) { root.innerHTML = '<div class="empty"><p>Tu carro está vacío.</p><a class="btn btn-red" href="/productos/">Ver productos</a></div>'; return; }
    var s = sub(c);
    root.innerHTML = '<div class="two"><div class="lines">' + c.map(function (l) {
      var p = P[l.s];
      return '<div class="line"><img src="' + img(p.i) + '" alt=""><div class="nm"><a href="' + url(l.s) + '">' + esc(p.n) + '</a><div class="u">' + clp(p.p) + ' + IVA c/u</div></div>' +
        stepper(KC, l) + '<div class="tot">' + clp(p.p * l.q) + '</div><button class="rm" data-rm="' + KC + '" data-s="' + l.s + '" aria-label="Quitar">×</button></div>';
    }).join('') + '<p style="margin-top:16px"><a class="link" href="/productos/">← Seguir comprando</a></p></div>' +
      '<aside class="sum"><h2>Resumen</h2><div class="r"><span>Subtotal neto</span><b>' + clp(s) + '</b></div><div class="r"><span>IVA (19%)</span><span>' + clp(s * IVA) + '</span></div>' +
      '<div class="r t"><span>Total</span><span>' + clp(s * (1 + IVA)) + '</span></div><p class="note">El despacho se calcula en el siguiente paso según tu región.</p>' +
      '<a class="btn btn-red btn-block" href="/checkout/">Finalizar compra</a><a class="btn btn-out btn-block" style="margin-top:10px" href="/cotizador/" data-cart-to-quote>Cotizar estos productos</a></aside></div>';
    var tq = $('[data-cart-to-quote]', root);
    tq.addEventListener('click', function () { cart().forEach(function (l) { add(KQ, l.s, l.q); }); });
  }

  /* ---------- RUT ---------- */
  function rutOk(v) {
    v = String(v || '').replace(/[.\s-]/g, '').toUpperCase(); if (!/^\d{7,8}[0-9K]$/.test(v)) return false;
    var b = v.slice(0, -1), d = v.slice(-1), s = 0, m = 2;
    for (var i = b.length - 1; i >= 0; i--) { s += int(b[i], 0) * m; m = m === 7 ? 2 : m + 1; }
    var r = 11 - (s % 11), dv = r === 11 ? '0' : r === 10 ? 'K' : String(r);
    return dv === d;
  }
  function rutFmt(v) {
    v = String(v || '').replace(/[^0-9kK]/g, '').toUpperCase(); if (v.length < 2) return v;
    var b = v.slice(0, -1), d = v.slice(-1); return b.replace(/\B(?=(\d{3})+(?!\d))/g, '.') + '-' + d;
  }
  $$('[data-rut]').forEach(function (i) { i.addEventListener('blur', function () { if (i.value) i.value = rutFmt(i.value); }); });

  /* ---------- validación de formularios ---------- */
  function validate(form) {
    var ok = true, first = null;
    $$('.f', form).forEach(function (f) {
      var i = $('input,select,textarea', f);
      if (!i || i.type === 'hidden' || f.closest('[hidden]')) { f.classList.remove('err'); return; }
      var v = (i.value || '').trim(), bad = false;
      if (i.required && !v) bad = true;
      else if (v && i.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v)) bad = true;
      else if (v && i.hasAttribute('data-rut') && !rutOk(v)) bad = true;
      else if (v && i.type === 'tel' && v.replace(/\D/g, '').length < 8) bad = true;
      f.classList.toggle('err', bad); if (bad) { ok = false; if (!first) first = i; }
    });
    if (first) { first.focus(); first.scrollIntoView({ block: 'center', behavior: 'smooth' }); }
    return ok;
  }
  function enc(fd) { var out = []; fd.forEach(function (v, k) { out.push(encodeURIComponent(k) + '=' + encodeURIComponent(v)); }); return out.join('&'); }
  function send(form, done) {
    var btn = $('button[type=submit]', form), err = $('[data-form-error]', form), txt = btn.textContent;
    btn.disabled = true; btn.textContent = 'Enviando…'; if (err) err.hidden = true;
    fetch('/', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: enc(new FormData(form)) })
      .then(function (r) { if (!r.ok) throw new Error(r.status); done(); })
      .catch(function () { btn.disabled = false; btn.textContent = txt; if (err) { err.hidden = false; err.scrollIntoView({ block: 'center' }); } });
  }
  function orderNo(prefix) {
    var d = new Date(), z = function (n) { return (n < 10 ? '0' : '') + n; };
    return prefix + '-' + String(d.getFullYear()).slice(2) + z(d.getMonth() + 1) + z(d.getDate()) + '-' + Math.random().toString(36).slice(2, 6).toUpperCase();
  }
  function stash(k, v) { try { sessionStorage.setItem(k, JSON.stringify(v)); } catch (e) { window.name = JSON.stringify(v); } }

  /* ---------- checkout ---------- */
  var co = $('[data-checkout]');
  if (co) {
    fillRegions($('#co-region', co));
    var comunaF = $('[data-comuna-rm]', co), comunaSel = $('#co-comuna-rm', co), comunaTxt = $('[data-comuna-txt]', co);
    SHIP.rm.forEach(function (c) { var o = document.createElement('option'); o.value = c; o.textContent = c; comunaSel.appendChild(o); });
    function syncComuna() {
      var rm = $('#co-region', co).value === 'RM';
      comunaF.hidden = !rm; comunaTxt.hidden = rm;
      comunaSel.required = rm; $('#co-comuna', co).required = !rm;
    }
    function syncDoc() { var fac = $('input[name=documento]:checked', co).value === 'Factura'; $('[data-factura]', co).hidden = !fac; $$('[data-factura] input', co).forEach(function (i) { i.required = fac; }); }
    $('#co-region', co).addEventListener('change', function () { syncComuna(); renderCheckout(); });
    comunaSel.addEventListener('change', renderCheckout);
    $$('input[name=documento]', co).forEach(function (r) { r.addEventListener('change', syncDoc); });
    syncComuna(); syncDoc();
    co.addEventListener('submit', function (e) {
      e.preventDefault();
      var c = cart(); if (!c.length) { location.href = '/carro/'; return; }
      if (!validate(co)) return;
      var t = totals(), n = orderNo('TFX');
      $('[name=numero]', co).value = n;
      $('[name=detalle]', co).value = c.map(function (l) { var p = P[l.s]; return l.q + ' × ' + p.n + ' (' + clp(p.p) + ' + IVA c/u) = ' + clp(p.p * l.q); }).join('\n');
      $('[name=subtotal_neto]', co).value = clp(t.s);
      $('[name=despacho_neto]', co).value = t.sh ? clp(t.sh.cost) + ' (' + t.sh.pct + '%)' : '';
      $('[name=iva]', co).value = clp(t.iva);
      $('[name=total]', co).value = clp(t.total);
      var rsel = $('#co-region', co); $('[name=region_nombre]', co).value = rsel.options[rsel.selectedIndex].text;
      $('[name=comuna_final]', co).value = comunaSel.required ? comunaSel.value : $('#co-comuna', co).value;
      send(co, function () {
        stash('tfx_last', { n: n, total: clp(t.total), email: $('#co-email', co).value, lines: c, s: t.s, sh: t.sh, iva: t.iva });
        save(KC, []); location.href = '/pedido-recibido/';
      });
    });
  }
  function totals() {
    var c = cart(), s = sub(c), reg = co ? $('#co-region', co).value : '', com = co && $('#co-comuna-rm', co) && $('#co-comuna-rm', co).required ? $('#co-comuna-rm', co).value : '';
    var sh = reg ? shipCost(reg, com, s) : null, base = s + (sh ? sh.cost : 0), iva = Math.round(base * IVA);
    return { s: s, sh: sh, iva: iva, total: base + iva };
  }
  function renderCheckout() {
    var box = $('[data-co-sum]'); if (!box) return;
    var c = cart();
    if (!c.length) { $('[data-co-wrap]').innerHTML = '<div class="empty"><p>Tu carro está vacío.</p><a class="btn btn-red" href="/productos/">Ver productos</a></div>'; return; }
    var t = totals();
    box.innerHTML = c.map(function (l) { var p = P[l.s]; return '<div class="mini"><img src="' + img(p.i) + '" alt=""><span>' + esc(p.n) + ' <b>× ' + l.q + '</b></span><b>' + clp(p.p * l.q) + '</b></div>'; }).join('') +
      '<div class="r" style="margin-top:8px"><span>Subtotal neto</span><b>' + clp(t.s) + '</b></div>' +
      '<div class="r"><span>Despacho' + (t.sh ? ' (' + esc(t.sh.dias) + ')' : '') + '</span><span>' + (t.sh ? clp(t.sh.cost) : 'Elige tu región') + '</span></div>' +
      '<div class="r"><span>IVA (19%)</span><span>' + clp(t.iva) + '</span></div>' +
      '<div class="r t"><span>Total</span><span data-co-total>' + clp(t.total) + '</span></div>';
  }

  /* ---------- cotizador ---------- */
  function renderQuotePage() {
    var root = $('[data-quote-list]'); if (!root) return;
    var q = quote(), form = $('[data-quote-form]');
    if (!q.length) { root.innerHTML = '<div class="empty"><p>Tu cotizador está vacío. Agrega productos desde la tienda.</p><a class="btn btn-red" href="/productos/">Ver productos</a></div>'; if (form) form.hidden = true; return; }
    if (form) form.hidden = false;
    root.innerHTML = '<div class="lines">' + q.map(function (l) {
      var p = P[l.s];
      return '<div class="line"><img src="' + img(p.i) + '" alt=""><div class="nm"><a href="' + url(l.s) + '">' + esc(p.n) + '</a>' + (p.p ? '<div class="u">' + clp(p.p) + ' + IVA c/u</div>' : '') + '</div>' +
        stepper(KQ, l) + '<div class="tot"></div><button class="rm" data-rm="' + KQ + '" data-s="' + l.s + '" aria-label="Quitar">×</button></div>';
    }).join('') + '</div>';
  }
  var qf = $('[data-quote-form]');
  if (qf) {
    fillRegions($('#qt-region', qf));
    qf.addEventListener('submit', function (e) {
      e.preventDefault();
      var q = quote(); if (!q.length) return;
      if (!validate(qf)) return;
      var n = orderNo('COT');
      $('[name=numero]', qf).value = n;
      $('[name=productos]', qf).value = q.map(function (l) { return l.q + ' × ' + P[l.s].n + (P[l.s].p ? ' (lista ' + clp(P[l.s].p) + ' + IVA c/u)' : ''); }).join('\n');
      var rs = $('#qt-region', qf); $('[name=region_nombre]', qf).value = rs.options[rs.selectedIndex].text;
      send(qf, function () { stash('tfx_lastq', { n: n, email: $('#qt-email', qf).value }); save(KQ, []); location.href = '/cotizacion-enviada/'; });
    });
  }

  /* ---------- formularios simples (contacto, distribuidores) ---------- */
  $$('[data-simple-form]').forEach(function (f) {
    f.addEventListener('submit', function (e) { e.preventDefault(); if (!validate(f)) return; send(f, function () { location.href = f.getAttribute('action') || '/mensaje-enviado/'; }); });
  });

  /* ---------- confirmaciones ---------- */
  function unstash(k) { try { return JSON.parse(sessionStorage.getItem(k) || 'null'); } catch (e) { try { return JSON.parse(window.name || 'null'); } catch (x) { return null; } } }
  var pr = $('[data-order-done]');
  if (pr) {
    var o = unstash('tfx_last');
    if (o) {
      $('[data-o-n]').textContent = o.n; $('[data-o-total]').textContent = o.total; $('[data-o-email]').textContent = o.email;
      $('[data-o-lines]').innerHTML = o.lines.filter(function (l) { return P[l.s]; }).map(function (l) { var p = P[l.s]; return '<div class="mini"><img src="' + img(p.i) + '" alt=""><span>' + esc(p.n) + ' <b>× ' + l.q + '</b></span><b>' + clp(p.p * l.q) + '</b></div>'; }).join('');
    } else { $('[data-o-box]').hidden = true; }
  }
  var qd = $('[data-quote-done]');
  if (qd) { var oq = unstash('tfx_lastq'); if (oq) { $('[data-q-n]').textContent = oq.n; $('[data-q-email]').textContent = oq.email; } else { $('[data-q-box]').hidden = true; } }

  /* ---------- búsqueda ---------- */
  var sr = $('[data-search]');
  if (sr) {
    var norm = function (s) { return String(s).toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); };
    var term = new URLSearchParams(location.search).get('q') || '';
    $('#q').value = term;
    var words = norm(term).split(/\s+/).filter(Boolean).map(function (w) { return w.replace(/(es|s)$/, ''); });
    var cards = $$('[data-card]', sr), hits = 0;
    cards.forEach(function (c) {
      var t = norm(c.getAttribute('data-name') + ' ' + c.getAttribute('data-cat')), ok = words.length && words.every(function (w) { return t.indexOf(w) > -1; });
      c.hidden = !ok; if (ok) hits++;
    });
    $('[data-search-h]').textContent = term ? (hits ? hits + (hits === 1 ? ' resultado' : ' resultados') + ' para “' + term + '”' : 'Sin resultados para “' + term + '”') : 'Busca un producto';
    $('[data-search-empty]').hidden = hits > 0;
  }

  /* ---------- orden en categoría ---------- */
  var so = $('[data-sort]');
  if (so) so.addEventListener('change', function () {
    var g = $('[data-sort-grid]'), cs = $$('[data-card]', g), v = so.value;
    cs.sort(function (a, b) {
      var pa = Number(a.getAttribute('data-price')) || Infinity, pb = Number(b.getAttribute('data-price')) || Infinity;
      if (v === 'asc') return pa - pb; if (v === 'desc') return (pb === Infinity ? -1 : pb) - (pa === Infinity ? -1 : pa);
      if (v === 'az') return a.getAttribute('data-name').localeCompare(b.getAttribute('data-name'), 'es');
      return int(a.getAttribute('data-i'), 0) - int(b.getAttribute('data-i'), 0);
    }).forEach(function (c) { g.appendChild(c); });
  });

  window.addEventListener('storage', function (e) { if (e.key === KC || e.key === KQ) refresh(); });
  refresh();
})();

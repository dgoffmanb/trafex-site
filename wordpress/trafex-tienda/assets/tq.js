/* Trafex Tienda: cotizador + calculador de despacho */
(function () {
  'use strict';
  if (!window.TQ) return;
  function $(s, r) { return (r || document).querySelector(s); }
  function $$(s, r) { return [].slice.call((r || document).querySelectorAll(s)); }
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function raw(action, data) {
    var fd = new FormData(); fd.append('action', action); fd.append('nonce', TQ.nonce);
    Object.keys(data || {}).forEach(function (k) { fd.append(k, data[k]); });
    return fetch(TQ.ajax, { method: 'POST', body: fd, credentials: 'same-origin', cache: 'no-store' });
  }
  /* la página puede venir de caché: pedimos nonces frescos para esta sesión */
  function refresh() {
    return raw('tq_nonces').then(function (r) { return r.json(); }).then(function (r) {
      if (r && r.success) {
        TQ.nonce = r.data.nonce;
        $$('input[name="tq_nonce_f"]').forEach(function (i) { i.value = r.data.submit; });
        $$('input[name="tq_form_nonce"]').forEach(function (i) { i.value = r.data.form; });
      }
    }).catch(function () {});
  }
  var ready = refresh();
  function post(action, data) {
    return ready.then(function () { return raw(action, data); }).then(function (r) {
      if (r.status === 403) { return refresh().then(function () { return raw(action, data); }); }
      return r;
    }).then(function (r) { return r.json(); });
  }
  var EMPTY = 'Tu cotizador está vacío. En cada producto encontrarás el botón “Agregar al cotizador”.';
  var modal = $('[data-tq-modal]'), scrim = $('[data-tq-scrim]'), last;
  function open() { last = document.activeElement; scrim.hidden = false; modal.hidden = false; requestAnimationFrame(function () { scrim.classList.add('on'); modal.classList.add('on'); }); var x = $('[data-tq-close]', modal); x && x.focus(); }
  function close() { scrim.classList.remove('on'); modal.classList.remove('on'); setTimeout(function () { scrim.hidden = true; modal.hidden = true; }, 200); last && last.focus && last.focus(); }
  if (scrim) scrim.addEventListener('click', close);
  $$('[data-tq-close]').forEach(function (b) { b.addEventListener('click', close); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && modal && !modal.hidden) close(); });

  function setCount(n) { $$('[data-tq-count]').forEach(function (e) { e.textContent = n; }); }
  function qtyBox(l) { return '<div class="tq-qty" data-id="' + l.id + '"><button type="button" data-step="-1" aria-label="Menos">−</button><input type="number" min="1" max="9999" value="' + l.qty + '" aria-label="Cantidad"><button type="button" data-step="1" aria-label="Más">+</button></div>'; }
  function renderModal(d) {
    var box = $('[data-tq-modal-lines]'); if (!box) return;
    box.innerHTML = d.lines.length ? d.lines.map(function (l) {
      return '<div class="tq-mline" data-id="' + l.id + '"><img src="' + esc(l.img) + '" alt=""><a href="' + esc(l.url) + '">' + esc(l.name) + '</a>' + qtyBox(l) + '<button type="button" class="tq-rm" aria-label="Quitar">×</button></div>';
    }).join('') : '<p class="tq-empty">' + EMPTY + '</p>';
  }
  function apply(d) { setCount(d.count); renderModal(d); $$('[data-tq-continue]').forEach(function (b) { b.hidden = !d.count; }); }

  document.addEventListener('click', function (e) {
    var add = e.target.closest('.tq-add');
    if (add) {
      e.preventDefault();
      var q = 1, sel = add.getAttribute('data-qty-from');
      if (sel) { var i = $(sel); q = Math.max(1, parseInt(i && i.value, 10) || 1); }
      add.disabled = true;
      post('tq_quote_add', { product_id: add.getAttribute('data-product'), qty: q }).then(function (r) { add.disabled = false; if (r.success) { apply(r.data); open(); } });
      return;
    }
    var st = e.target.closest('.tq-qty [data-step]');
    if (st) {
      var w = st.closest('.tq-qty'), inp = $('input', w), v = Math.max(1, Math.min(9999, (parseInt(inp.value, 10) || 1) + parseInt(st.getAttribute('data-step'), 10)));
      inp.value = v; update(w.getAttribute('data-id') || w.closest('[data-id]').getAttribute('data-id'), v);
      return;
    }
    var rm = e.target.closest('.tq-rm');
    if (rm) { var line = rm.closest('[data-id]'); update(line.getAttribute('data-id'), 0, line); }
  });
  document.addEventListener('change', function (e) {
    if (!e.target.matches('.tq-qty input')) return;
    var w = e.target.closest('.tq-qty'), v = Math.max(1, Math.min(9999, parseInt(e.target.value, 10) || 1)); e.target.value = v;
    update(w.getAttribute('data-id') || w.closest('[data-id]').getAttribute('data-id'), v);
  });
  function update(id, qty, line) {
    post('tq_quote_update', { product_id: id, qty: qty }).then(function (r) {
      if (!r.success) return; apply(r.data);
      if (line) {
        var onPage = $('.tq-lines');
        if (onPage) { var pl = $('.tq-line[data-id="' + id + '"]'); if (pl) pl.remove(); if (!r.data.count) location.reload(); }
      }
    });
  }
  post('tq_quote_get', {}).then(function (r) { if (r.success) apply(r.data); });

  /* RUT */
  function rutOk(v) {
    v = String(v || '').replace(/[.\s-]/g, '').toUpperCase(); if (!/^\d{7,8}[0-9K]$/.test(v)) return false;
    var b = v.slice(0, -1), d = v.slice(-1), s = 0, m = 2;
    for (var i = b.length - 1; i >= 0; i--) { s += +b[i] * m; m = m === 7 ? 2 : m + 1; }
    var r = 11 - (s % 11); return (r === 11 ? '0' : r === 10 ? 'K' : String(r)) === d;
  }
  function rutFmt(v) { v = String(v || '').replace(/[^0-9kK]/g, '').toUpperCase(); if (v.length < 2) return v; return v.slice(0, -1).replace(/\B(?=(\d{3})+(?!\d))/g, '.') + '-' + v.slice(-1); }
  $$('[data-rut]').forEach(function (i) { i.addEventListener('blur', function () { if (i.value) i.value = rutFmt(i.value); }); });
  var form = $('[data-tq-form]');
  if (form) form.addEventListener('submit', function (e) {
    var bad = null;
    $$('.tq-f', form).forEach(function (f) {
      var i = $('input,select,textarea', f), v = (i.value || '').trim(), err = false;
      if (i.required && !v) err = true;
      else if (v && i.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v)) err = true;
      else if (v && i.hasAttribute('data-rut') && !rutOk(v)) err = true;
      else if (v && i.type === 'tel' && v.replace(/\D/g, '').length < 8) err = true;
      f.classList.toggle('err', err); if (err && !bad) bad = i;
    });
    if (bad) { e.preventDefault(); bad.focus(); return; }
    var b = $('button[type=submit]', form); b.disabled = true; b.textContent = 'Enviando…';
  });

  /* Calculador de despacho en la ficha (delegado: sigue funcionando tras cambiar de color) */
  document.addEventListener('change', function (e) {
    var st = e.target.closest('.tq-ship__state'); if (!st) return;
    var city = $('.tq-ship__city', st.closest('.tq-ship')); if (city) city.hidden = st.value !== 'CL-RM';
  });
  document.addEventListener('click', function (e) {
    var bt = e.target.closest('.tq-ship__btn'); if (!bt) return;
    var box = bt.closest('.tq-ship'), st = $('.tq-ship__state', box), city = $('.tq-ship__city', box), out = $('.tq-ship__result', box);
    if (!st.value) { out.innerHTML = '<span class="tq-red">Selecciona una región.</span>'; return; }
    var q = $('form.cart input.qty'); out.textContent = 'Calculando…';
    post('tq_ship_estimate', { product_id: box.getAttribute('data-product'), qty: q ? q.value : 1, state: st.value, city: city && !city.hidden ? city.value : '' })
      .then(function (r) { out.innerHTML = r.data ? r.data.html : 'No pudimos calcular el despacho.'; });
  });
})();

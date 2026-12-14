(function () {
  'use strict';
  function $(s, r) { return (r || document).querySelector(s); }
  var scrim = $('[data-scrim]'), drawer = $('[data-drawer]');
  function openCart() { if (!drawer) return; scrim.classList.add('on'); drawer.classList.add('on'); drawer.setAttribute('aria-hidden', 'false'); }
  function closeCart() { if (!drawer) return; scrim.classList.remove('on'); drawer.classList.remove('on'); drawer.setAttribute('aria-hidden', 'true'); }
  if (scrim) scrim.addEventListener('click', closeCart);
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeCart(); });
  document.addEventListener('click', function (e) {
    if (e.target.closest('[data-drawer] [data-close]')) { closeCart(); return; }
    var oc = e.target.closest('[data-open-cart]');
    if (oc && !document.body.classList.contains('woocommerce-cart') && !document.body.classList.contains('woocommerce-checkout')) { e.preventDefault(); openCart(); return; }
    var b = e.target.closest('[data-burger]');
    if (b) { var n = $('[data-catnav]'), on = n.classList.toggle('open'); b.setAttribute('aria-expanded', on); }
    var t = e.target.closest('.thumbs button');
    if (t) { var m = $('.pdp .ph img'); if (m) { m.src = t.getAttribute('data-full'); m.removeAttribute('srcset'); } }
  });
  if (window.jQuery) {
    jQuery(document.body).on('added_to_cart', function () { openCart(); });
  }
  // Ficha: al agregar al carro con AJAX (productos simples), sin recargar. Delegado: sigue funcionando tras cambiar de color.
  document.addEventListener('submit', function (e) {
    var form = e.target.closest('.pdp form.cart');
    if (!form || !window.wc_add_to_cart_params || form.classList.contains('variations_form')) return;
    var btn = form.querySelector('[name=add-to-cart]'); if (!btn) return;
    e.preventDefault();
    var qty = (form.querySelector('input.qty') || {}).value || 1;
    btn.disabled = true;
    fetch(wc_add_to_cart_params.wc_ajax_url.toString().replace('%%endpoint%%', 'add_to_cart'), { method: 'POST', body: new URLSearchParams({ product_id: btn.value, quantity: qty }), credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (r) {
        btn.disabled = false;
        if (r && r.fragments) { jQuery.each(r.fragments, function (k, v) { jQuery(k).replaceWith(v); }); jQuery(document.body).trigger('wc_fragments_refreshed'); openCart(); }
        else if (r && r.error && r.product_url) { location = r.product_url; }
      }).catch(function () { btn.disabled = false; form.submit(); });
  });

  // Ficha: cambiar de color sin recargar la página (se reemplaza solo la ficha y la dirección).
  var cache = {};
  function getPage(url) { return cache[url] || (cache[url] = fetch(url, { credentials: 'same-origin' }).then(function (r) { if (!r.ok) throw 0; return r.text(); })); }
  function swap(url, push) {
    var cur = $('.pdp'); if (!cur) { location = url; return; }
    cur.classList.add('swapping');
    getPage(url).then(function (html) {
      var d = new DOMParser().parseFromString(html, 'text/html'), nu = d.querySelector('.pdp');
      if (!nu) throw 0;
      var img = new Image(), src = (nu.querySelector('.ph img') || {}).src;
      var done = function () {
        cur.replaceWith(nu);
        var bc = $('.woocommerce-breadcrumb'), nbc = d.querySelector('.woocommerce-breadcrumb'); if (bc && nbc) bc.replaceWith(nbc);
        document.title = d.title;
        if (push) history.pushState({ tfx: 1 }, '', url);
        document.dispatchEvent(new CustomEvent('tfx:pdp-swapped'));
      };
      if (src) { img.onload = img.onerror = done; img.src = src; } else done();
    }).catch(function () { location = url; });
  }
  document.addEventListener('click', function (e) {
    var c = e.target.closest('.pdp .chip');
    if (!c || e.metaKey || e.ctrlKey || e.shiftKey) return;
    e.preventDefault();
    if (c.getAttribute('aria-current') === 'true') return;
    swap(c.href, true);
  });
  document.addEventListener('mouseover', function (e) { var c = e.target.closest && e.target.closest('.pdp .chip'); if (c) getPage(c.href); });
  if ($('.pdp .chip')) { history.replaceState({ tfx: 1 }, ''); window.addEventListener('popstate', function (e) { if (e.state && e.state.tfx) swap(location.href, false); }); }
})();

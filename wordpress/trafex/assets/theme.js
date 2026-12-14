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
  // Ficha: al agregar al carro con AJAX desde la ficha (productos simples), sin recargar.
  var form = $('.pdp form.cart');
  if (form && window.wc_add_to_cart_params && !form.classList.contains('variations_form')) {
    form.addEventListener('submit', function (e) {
      var btn = form.querySelector('[name=add-to-cart]'); if (!btn) return;
      e.preventDefault();
      var fd = new FormData(form); fd.append('product_id', btn.value);
      btn.disabled = true;
      fetch(wc_add_to_cart_params.wc_ajax_url.toString().replace('%%endpoint%%', 'add_to_cart'), { method: 'POST', body: new URLSearchParams({ product_id: btn.value, quantity: fd.get('quantity') || 1 }), credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (r) {
          btn.disabled = false;
          if (r && r.fragments) { jQuery.each(r.fragments, function (k, v) { jQuery(k).replaceWith(v); }); jQuery(document.body).trigger('wc_fragments_refreshed'); openCart(); }
          else if (r && r.error && r.product_url) { location = r.product_url; }
        }).catch(function () { btn.disabled = false; form.submit(); });
    });
  }
})();

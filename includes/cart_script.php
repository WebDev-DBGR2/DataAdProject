<script>
/* ==========================================================================
   Clarkson — cart (jQuery)
   The cart lives in the visitor's browser until they check out. At checkout
   the items are sent to checkout.php, which saves them to the database as
   plan applications (login required). Prices are re-read from the database
   on the server, so nothing here can change what is actually charged.
   ========================================================================== */
(function ($) {
  var KEY = 'clarkson_cart';

  function load() {
    try { return JSON.parse(localStorage.getItem(KEY)) || []; } catch (e) { return []; }
  }
  function save(items) {
    try { localStorage.setItem(KEY, JSON.stringify(items)); } catch (e) { /* storage blocked: cart just won't persist */ }
  }
  function peso(n) {
    return '\u20B1' + Number(n).toLocaleString('en-PH', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
  }
  function esc(s) { return $('<div>').text(s == null ? '' : s).html(); }
  function lineKey(id, term) { return id + '-' + term; }

  function showMsg(type, html) {
    $('#checkoutMsg').removeClass('error success').addClass(type + ' show').html(html);
  }
  function clearMsg() { $('#checkoutMsg').removeClass('error success show').empty(); }

  function render() {
    var items = load();
    var count = 0, total = 0, html = '';

    items.forEach(function (it) {
      count += it.qty;
      total += it.price * it.qty;
      html +=
        '<div class="cart-line" data-key="' + esc(it.key) + '">' +
          '<div class="d-flex justify-content-between align-items-start gap-2">' +
            '<div>' +
              '<div class="cart-line-name">' + esc(it.name) + '</div>' +
              '<div class="cart-line-meta">' + esc(it.material) + ' &middot; ' + it.term + '-year plan &middot; ' + peso(it.price) + ' / month</div>' +
            '</div>' +
            '<div class="cart-line-total">' + peso(it.price * it.qty) + '</div>' +
          '</div>' +
          '<div class="d-flex justify-content-between align-items-center mt-2">' +
            '<div class="qty-stepper" role="group" aria-label="Quantity">' +
              '<button type="button" class="qty-btn" data-act="minus" aria-label="One less">&minus;</button>' +
              '<span class="qty-num">' + it.qty + '</span>' +
              '<button type="button" class="qty-btn" data-act="plus" aria-label="One more">+</button>' +
            '</div>' +
            '<button type="button" class="btn btn-link-gold cart-remove" data-act="remove">Remove</button>' +
          '</div>' +
        '</div>';
    });

    $('#cartItems').html(html);
    $('#cartEmpty').toggle(items.length === 0);
    $('#cartFooter').toggle(items.length > 0);
    $('#cartTotal').text(peso(total));
    $('#cartCount').text(count).toggle(count > 0);
  }

  function add(item) {
    var items = load();
    var key = lineKey(item.id, item.term);
    var found = null;
    items.forEach(function (it) { if (it.key === key) found = it; });
    if (found) { found.qty = Math.min(10, found.qty + 1); }
    else {
      items.push({ key: key, id: item.id, name: item.name, material: item.material, term: item.term, price: item.price, qty: 1 });
    }
    save(items);
    render();
  }

  /* ---- Plan cards: switching the term updates the price shown ---- */
  $(document).on('change', '.term-select', function () {
    var $card = $(this).closest('.product-card');
    var price = Number($(this).find(':selected').data('price'));
    $card.find('.price-amount').text(peso(price));
    $card.find('.price-term').text('for ' + $(this).val() + ' years');
  });

  /* ---- Add to cart ---- */
  $(document).on('click', '.add-cart-btn', function () {
    var $btn = $(this);
    var $card = $btn.closest('.product-card');
    var $sel = $card.find('.term-select');
    var term = $sel.length ? Number($sel.val()) : 5;
    var price = $sel.length ? Number($sel.find(':selected').data('price')) : Number($btn.data('price'));

    add({ id: Number($btn.data('id')), name: String($btn.data('name')), material: String($btn.data('material')), term: term, price: price });
    clearMsg();

    var el = document.getElementById('cartOffcanvas');
    if (el && window.bootstrap) { bootstrap.Offcanvas.getOrCreateInstance(el).show(); }
  });

  /* ---- Quantity / remove inside the cart ---- */
  $(document).on('click', '#cartItems [data-act]', function () {
    var act = $(this).data('act');
    var key = $(this).closest('.cart-line').data('key');
    var items = load();
    items = items.map(function (it) {
      if (it.key === key) {
        if (act === 'plus') it.qty = Math.min(10, it.qty + 1);
        if (act === 'minus') it.qty = it.qty - 1;
      }
      return it;
    }).filter(function (it) {
      if (it.key === key && act === 'remove') return false;
      return it.qty > 0;
    });
    save(items);
    clearMsg();
    render();
  });

  /* ---- Checkout: save as plan applications ---- */
  $(document).on('click', '#checkoutBtn', function () {
    var items = load();
    if (!items.length) { return; }
    var $btn = $(this).prop('disabled', true).text('Sending\u2026');

    $.ajax({
      url: 'checkout.php',
      type: 'POST',
      contentType: 'application/json',
      dataType: 'json',
      data: JSON.stringify({ items: items.map(function (i) { return { id: i.id, term: i.term, qty: i.qty }; }) })
    }).done(function (res) {
      if (res.status === 'success') {
        save([]);
        render();
        $('#cartFooter').show();
        showMsg('success', esc(res.message) + ' <a href="profile.php" class="btn-link-gold">View it on your profile</a>');
        $('#cartFooter .btn, #cartFooter .cart-note, #cartFooter .d-flex').hide();
      } else if (res.status === 'login_required') {
        showMsg('error', esc(res.message) + ' <a href="login.php" class="btn-link-gold">Log in</a> or <a href="signup.php" class="btn-link-gold">register</a>. Your cart will still be here.');
      } else {
        showMsg('error', esc(res.message));
      }
    }).fail(function (xhr) {
      var m = (xhr.responseJSON && xhr.responseJSON.message) || 'Something went wrong. Please try again.';
      showMsg('error', esc(m));
    }).always(function () {
      $btn.prop('disabled', false).html('Reserve &amp; Checkout');
    });
  });

  /* Re-show the footer pieces if the cart panel is opened again later */
  document.addEventListener('show.bs.offcanvas', function () {
    $('#cartFooter .btn, #cartFooter .cart-note, #cartFooter .d-flex').show();
    render();
  });

  $(render);
})(jQuery);

</script>

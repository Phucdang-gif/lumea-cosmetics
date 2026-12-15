/**
 * Lumea Cosmetics — Tương tác giỏ hàng AJAX (Thêm vào giỏ, cập nhật số lượng, xoá, làm trống).
 */
(function () {
  'use strict';

  var baseUrl = document.body.dataset.baseUrl || '';
  var apiUrl = baseUrl + '/api/cart.php';

  function getCartCsrf() {
    var meta = document.querySelector('meta[name="csrf-cart"]');
    return meta ? meta.getAttribute('content') || '' : '';
  }

  function showToast(message) {
    var container = document.getElementById('toastContainer');
    if (!container) return;
    var el = document.createElement('div');
    el.className = 'toast-msg';
    el.textContent = message;
    container.appendChild(el);
    setTimeout(function () { el.remove(); }, 3200);
  }

  function updateBadge(totalQuantity) {
    var badge = document.getElementById('headerCartBadge');
    if (badge) {
      badge.textContent = String(totalQuantity);
    }
  }

  function formatMoney(amount) {
    return Math.round(Number(amount || 0)).toLocaleString('vi-VN') + '₫';
  }

  async function postCart(payload) {
    var res = await fetch(apiUrl, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-Token': getCartCsrf()
      },
      credentials: 'same-origin',
      body: JSON.stringify(payload)
    });
    var data = await res.json();
    return { status: res.status, data: data };
  }

  // 1. Nút "Thêm vào giỏ hàng" trên product_detail.php
  var detailAddBtn = document.getElementById('detailAddCartBtn');
  if (detailAddBtn) {
    detailAddBtn.addEventListener('click', async function () {
      var variantId = parseInt(detailAddBtn.getAttribute('data-variant-id') || '0', 10);
      var qtyInput = document.getElementById('detailQtyInput');
      var quantity = qtyInput ? parseInt(qtyInput.value || '1', 10) : 1;

      if (!variantId || variantId <= 0) {
        showToast('Vui lòng chọn phiên bản sản phẩm.');
        return;
      }
      if (!quantity || quantity < 1) {
        quantity = 1;
      }

      var origText = detailAddBtn.textContent;
      detailAddBtn.disabled = true;
      detailAddBtn.textContent = 'Đang thêm...';

      try {
        var result = await postCart({
          action: 'add',
          variant_id: variantId,
          quantity: quantity
        });

        if (result.data && result.data.cart) {
          updateBadge(result.data.cart.total_quantity);
        }
        showToast((result.data && result.data.message) || 'Đã cập nhật giỏ hàng.');
      } catch (err) {
        showToast('Không thể kết nối máy chủ. Vui lòng thử lại.');
      } finally {
        detailAddBtn.disabled = false;
        detailAddBtn.textContent = origText;
      }
    });
  }

  // 2. Trang cart.php — Cập nhật số lượng, xoá từng mục, xoá toàn bộ
  var cartList = document.getElementById('cartItemsList');
  var clearBtn = document.getElementById('clearCartBtn');
  var cartAlert = document.getElementById('cartAlert');

  function showCartAlert(message, isError) {
    if (!cartAlert) return;
    cartAlert.textContent = message;
    cartAlert.className = 'form-alert ' + (isError ? 'form-alert-error' : 'form-alert-success');
    cartAlert.hidden = false;
  }

  function syncCartSummary(cart) {
    if (!cart) return;
    updateBadge(cart.total_quantity);

    var subEl = document.getElementById('cartSubtotalText');
    if (subEl) subEl.textContent = cart.formatted_subtotal;

    var countSub = document.getElementById('cartCountSubtitle');
    if (countSub) {
      countSub.innerHTML = 'Hiện có <strong>' + cart.total_quantity + '</strong> sản phẩm trong giỏ hàng.';
    }

    var freeBox = document.getElementById('freeShipBox');
    if (freeBox) {
      var threshold = Number(cart.free_shipping_threshold || 500000);
      var pct = threshold > 0 ? Math.min(100, Math.round((Number(cart.subtotal || 0) / threshold) * 100)) : 100;
      var remain = Number(cart.amount_to_free_ship || 0);
      var msgHtml = remain <= 0
        ? '<p class="freeship-text is-unlocked">Bạn đã đủ điều kiện <strong>Miễn phí vận chuyển</strong> toàn quốc!</p>'
        : '<p class="freeship-text">Mua thêm <strong>' + formatMoney(remain) + '</strong> để được <strong>Miễn phí giao hàng</strong></p>';
      freeBox.innerHTML = msgHtml + '<div class="freeship-bar"><span style="width:' + pct + '%"></span></div>';
    }

    if (Array.isArray(cart.items)) {
      cart.items.forEach(function (item) {
        var lineEl = document.querySelector('[data-line-total="' + item.variant_id + '"]');
        if (lineEl) lineEl.textContent = item.formatted_line_total;
      });
    }

    if (!cart.items || cart.items.length === 0) {
      window.location.reload();
    }
  }

  if (cartList) {
    cartList.addEventListener('click', async function (e) {
      var stepBtn = e.target.closest('[data-qty-step]');
      if (stepBtn) {
        var stepper = stepBtn.closest('.qty-stepper');
        if (!stepper) return;
        var vid = parseInt(stepper.getAttribute('data-variant-id') || '0', 10);
        var maxStock = parseInt(stepper.getAttribute('data-max-stock') || '99', 10);
        var input = stepper.querySelector('.qty-input');
        var step = parseInt(stepBtn.getAttribute('data-qty-step') || '0', 10);
        var nextQty = parseInt(input.value || '1', 10) + step;

        if (nextQty < 1) nextQty = 1;
        if (maxStock > 0 && nextQty > maxStock) {
          showCartAlert('Chỉ còn ' + maxStock + ' sản phẩm trong kho cho phiên bản này.', true);
          input.value = String(maxStock);
          return;
        }

        input.value = String(nextQty);
        try {
          var res = await postCart({ action: 'update', variant_id: vid, quantity: nextQty });
          if (!res.data.ok) {
            showCartAlert(res.data.message || 'Không thể cập nhật số lượng.', true);
          } else if (cartAlert) {
            cartAlert.hidden = true;
          }
          if (res.data.cart) syncCartSummary(res.data.cart);
        } catch (err) {
          showCartAlert('Lỗi kết nối khi cập nhật giỏ hàng.', true);
        }
        return;
      }

      var remBtn = e.target.closest('[data-remove-variant]');
      if (remBtn) {
        var removeVid = parseInt(remBtn.getAttribute('data-remove-variant') || '0', 10);
        try {
          var r = await postCart({ action: 'remove', variant_id: removeVid });
          var card = document.querySelector('[data-cart-item="' + removeVid + '"]');
          if (card) card.remove();
          if (r.data.cart) syncCartSummary(r.data.cart);
          showToast((r.data && r.data.message) || 'Đã xoá sản phẩm khỏi giỏ.');
        } catch (err) {
          showCartAlert('Không thể xoá sản phẩm lúc này.', true);
        }
      }
    });

    cartList.addEventListener('change', async function (e) {
      var input = e.target.closest('.qty-input');
      if (!input) return;
      var stepper = input.closest('.qty-stepper');
      if (!stepper) return;
      var vid = parseInt(stepper.getAttribute('data-variant-id') || '0', 10);
      var qty = parseInt(input.value || '1', 10);
      if (isNaN(qty) || qty < 1) {
        qty = 1;
        input.value = '1';
      }

      try {
        var res = await postCart({ action: 'update', variant_id: vid, quantity: qty });
        if (!res.data.ok) {
          showCartAlert(res.data.message || 'Số lượng không hợp lệ.', true);
          if (res.data.cart && Array.isArray(res.data.cart.items)) {
            var found = res.data.cart.items.find(function (it) { return it.variant_id === vid; });
            if (found) input.value = String(found.quantity);
          }
        } else if (cartAlert) {
          cartAlert.hidden = true;
        }
        if (res.data.cart) syncCartSummary(res.data.cart);
      } catch (err) {
        showCartAlert('Lỗi kết nối khi cập nhật số lượng.', true);
      }
    });
  }

  if (clearBtn) {
    clearBtn.addEventListener('click', async function () {
      if (!window.confirm('Bạn có chắc muốn xoá toàn bộ sản phẩm trong giỏ hàng?')) {
        return;
      }
      try {
        var res = await postCart({ action: 'clear' });
        if (res.data && res.data.cart) {
          syncCartSummary(res.data.cart);
        }
      } catch (err) {
        showCartAlert('Không thể xoá giỏ hàng lúc này.', true);
      }
    });
  }
})();

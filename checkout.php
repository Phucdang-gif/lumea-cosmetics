<?php

declare(strict_types=1);

use App\Entities\UserAddress;
use App\Helpers\CsrfHelper;
use App\Helpers\FormatHelper;
use App\Services\AuthService;
use App\Services\CartService;
use App\Services\OrderService;

require_once __DIR__ . '/config/database.php';

$pdo          = get_pdo();
$authService  = new AuthService($pdo);
$cartService  = new CartService($pdo);
$orderService = new OrderService($pdo);

// Bắt buộc đăng nhập trước khi thanh toán
$customer = $authService->getCurrentCustomer(true);
if ($customer === null) {
    header('Location: ' . app_url('login.php?login_required=1&redirect=checkout.php'));
    exit;
}

// Đảm bảo giỏ khách vãng lai (nếu còn sót) đã được gộp vào DB
$cartService->mergeSessionCartToUser($customer->getId());
$cart = $cartService->getCartDetails($customer->getId());

if (empty($cart['items'])) {
    header('Location: ' . app_url('cart.php'));
    exit;
}

$addresses      = $customer->getAddresses();
$defaultAddress = $customer->getDefaultAddress();

$errorMessage  = '';
$couponMessage = '';
$couponSuccess = false;
$fieldErrors   = [];

$selectedAddressMode = $defaultAddress !== null ? (string) $defaultAddress->getId() : 'new';
$formData = [
    'recipient_name'    => $defaultAddress ? $defaultAddress->getRecipientName() : $customer->getFullName(),
    'recipient_phone'   => $defaultAddress ? $defaultAddress->getRecipientPhone() : $customer->getPhone(),
    'shipping_address'  => $defaultAddress ? $defaultAddress->getAddressDetail() : '',
    'shipping_ward'     => $defaultAddress ? (string) ($defaultAddress->getWard() ?? '') : '',
    'shipping_district' => $defaultAddress ? $defaultAddress->getDistrict() : '',
    'shipping_province' => $defaultAddress ? $defaultAddress->getProvince() : 'TP. Hồ Chí Minh',
    'payment_method'    => 'cod',
    'coupon_code'       => '',
    'note'              => '',
    'save_address'      => 0,
];

$appliedDiscount = 0.0;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $selectedAddressMode = (string) ($_POST['address_mode'] ?? 'new');
    $formData = [
        'recipient_name'    => trim((string) ($_POST['recipient_name'] ?? '')),
        'recipient_phone'   => trim((string) ($_POST['recipient_phone'] ?? '')),
        'shipping_address'  => trim((string) ($_POST['shipping_address'] ?? '')),
        'shipping_ward'     => trim((string) ($_POST['shipping_ward'] ?? '')),
        'shipping_district' => trim((string) ($_POST['shipping_district'] ?? '')),
        'shipping_province' => trim((string) ($_POST['shipping_province'] ?? '')),
        'payment_method'    => (string) ($_POST['payment_method'] ?? 'cod'),
        'coupon_code'       => strtoupper(trim((string) ($_POST['coupon_code'] ?? ''))),
        'note'              => trim((string) ($_POST['note'] ?? '')),
        'save_address'      => ($selectedAddressMode === 'new' && !empty($_POST['save_address'])) ? 1 : 0,
    ];

    // Nếu chọn địa chỉ có sẵn từ sổ địa chỉ, lấy dữ liệu chính xác từ DB
    if ($selectedAddressMode !== 'new' && ctype_digit($selectedAddressMode)) {
        $chosenId = (int) $selectedAddressMode;
        foreach ($addresses as $addr) {
            if ($addr->getId() === $chosenId) {
                $formData['recipient_name']    = $addr->getRecipientName();
                $formData['recipient_phone']   = $addr->getRecipientPhone();
                $formData['shipping_address']  = $addr->getAddressDetail();
                $formData['shipping_ward']     = (string) ($addr->getWard() ?? '');
                $formData['shipping_district'] = $addr->getDistrict();
                $formData['shipping_province'] = $addr->getProvince();
                break;
            }
        }
    }

    if (!CsrfHelper::verifyRequest('checkout')) {
        $errorMessage = 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang và thử lại.';
    } else {
        $intent = (string) ($_POST['intent'] ?? 'place_order');

        if ($intent === 'apply_coupon') {
            if ($formData['coupon_code'] === '') {
                $couponMessage = 'Đã gỡ mã giảm giá.';
                $couponSuccess = true;
            } else {
                $chk = $orderService->validateCoupon($formData['coupon_code'], $customer->getId(), (float) $cart['subtotal']);
                $couponMessage = $chk['message'];
                $couponSuccess = $chk['ok'];
                if ($chk['ok']) {
                    $appliedDiscount = (float) ($chk['discount'] ?? 0);
                }
            }
        } else {
            $res = $orderService->placeOrder($customer->getId(), $formData);
            if ($res['ok']) {
                header('Location: ' . app_url('invoice.php?id=' . (int) $res['order_id'] . '&placed=1'));
                exit;
            }
            $errorMessage = $res['message'];
            $fieldErrors  = $res['errors'] ?? [];

            if ($formData['coupon_code'] !== '' && !isset($fieldErrors['coupon_code'])) {
                $chk = $orderService->validateCoupon($formData['coupon_code'], $customer->getId(), (float) $cart['subtotal']);
                if ($chk['ok']) {
                    $appliedDiscount = (float) ($chk['discount'] ?? 0);
                }
            }
        }
    }
}

$subtotal    = (float) $cart['subtotal'];
$shippingFee = OrderService::calculateShippingFee($subtotal, $formData['shipping_province']);
$grandTotal  = max(0.0, $subtotal + $shippingFee - $appliedDiscount);

$freeThreshold = (float) env('FREE_SHIPPING_THRESHOLD', '500000');
$innerCityFee  = (float) env('SHIPPING_FEE_INNER_CITY', '20000');
$otherProvFee  = (float) env('SHIPPING_FEE_OTHER_PROVINCE', '35000');

$pageTitle = 'Thanh toán đơn hàng';
require __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="<?= FormatHelper::e(app_url('index.php')) ?>">Trang chủ</a>
            <span>/</span>
            <a href="<?= FormatHelper::e(app_url('cart.php')) ?>">Giỏ hàng</a>
            <span>/</span>
            <span>Thanh toán</span>
        </nav>

        <div class="section-head">
            <div>
                <h1 class="section-title">Thanh toán đơn hàng</h1>
                <p class="section-subtitle">Kiểm tra thông tin nhận hàng và phương thức thanh toán trước khi xác nhận đặt mua.</p>
            </div>
        </div>

        <?php if ($errorMessage !== ''): ?>
            <div class="form-alert form-alert-error" role="alert">
                <?= FormatHelper::e($errorMessage) ?>
            </div>
        <?php endif; ?>

        <form
            action="<?= FormatHelper::e(app_url('checkout.php')) ?>"
            method="post"
            id="checkoutForm"
            class="checkout-layout"
            data-subtotal="<?= (float) $subtotal ?>"
            data-discount="<?= (float) $appliedDiscount ?>"
            data-free-threshold="<?= (float) $freeThreshold ?>"
            data-inner-fee="<?= (float) $innerCityFee ?>"
            data-other-fee="<?= (float) $otherProvFee ?>"
            novalidate
        >
            <?= CsrfHelper::input('checkout') ?>

            <div class="checkout-main">
                <!-- 1. Địa chỉ giao hàng -->
                <div class="profile-card">
                    <div class="profile-card-head">
                        <div>
                            <h2>1. Thông tin giao hàng</h2>
                            <p>Chọn từ sổ địa chỉ đã lưu hoặc nhập địa chỉ nhận hàng mới.</p>
                        </div>
                        <a href="<?= FormatHelper::e(app_url('profile.php#addresses')) ?>" class="btn btn-outline btn-sm">Quản lý sổ địa chỉ</a>
                    </div>

                    <?php if (!empty($addresses)): ?>
                        <div class="checkout-address-list">
                            <?php foreach ($addresses as $addr): ?>
                                <?php /** @var UserAddress $addr */ ?>
                                <label class="checkout-radio-card <?= $selectedAddressMode === (string) $addr->getId() ? 'is-selected' : '' ?>">
                                    <input
                                        type="radio"
                                        name="address_mode"
                                        value="<?= $addr->getId() ?>"
                                        <?= $selectedAddressMode === (string) $addr->getId() ? 'checked' : '' ?>
                                        data-addr-name="<?= FormatHelper::e($addr->getRecipientName()) ?>"
                                        data-addr-phone="<?= FormatHelper::e($addr->getRecipientPhone()) ?>"
                                        data-addr-detail="<?= FormatHelper::e($addr->getAddressDetail()) ?>"
                                        data-addr-ward="<?= FormatHelper::e((string) ($addr->getWard() ?? '')) ?>"
                                        data-addr-district="<?= FormatHelper::e($addr->getDistrict()) ?>"
                                        data-addr-province="<?= FormatHelper::e($addr->getProvince()) ?>"
                                    >
                                    <div>
                                        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                            <strong><?= FormatHelper::e($addr->getRecipientName()) ?></strong>
                                            <span>· <?= FormatHelper::e($addr->getRecipientPhone()) ?></span>
                                            <?php if ($addr->isDefault()): ?>
                                                <span class="address-badge">Mặc định</span>
                                            <?php endif; ?>
                                        </div>
                                        <p class="address-text"><?= FormatHelper::e($addr->getFullAddress()) ?></p>
                                    </div>
                                </label>
                            <?php endforeach; ?>

                            <label class="checkout-radio-card <?= $selectedAddressMode === 'new' ? 'is-selected' : '' ?>">
                                <input type="radio" name="address_mode" value="new" <?= $selectedAddressMode === 'new' ? 'checked' : '' ?>>
                                <div>
                                    <strong>Nhập địa chỉ giao hàng mới</strong>
                                    <p class="address-text">Giao đến người nhận hoặc địa chỉ khác.</p>
                                </div>
                            </label>
                        </div>
                    <?php else: ?>
                        <input type="hidden" name="address_mode" value="new">
                    <?php endif; ?>

                    <div class="auth-form" id="shippingFieldsWrap" style="margin-top:16px;">
                        <div class="form-row-2">
                            <div class="form-field">
                                <label for="chkName">Họ tên người nhận <span class="req">*</span></label>
                                <input
                                    type="text"
                                    id="chkName"
                                    name="recipient_name"
                                    value="<?= FormatHelper::e($formData['recipient_name']) ?>"
                                    class="<?= isset($fieldErrors['recipient_name']) ? 'is-invalid' : '' ?>"
                                    required
                                >
                                <small class="field-error"><?= FormatHelper::e($fieldErrors['recipient_name'] ?? '') ?></small>
                            </div>
                            <div class="form-field">
                                <label for="chkPhone">Số điện thoại nhận hàng <span class="req">*</span></label>
                                <input
                                    type="tel"
                                    id="chkPhone"
                                    name="recipient_phone"
                                    value="<?= FormatHelper::e($formData['recipient_phone']) ?>"
                                    class="<?= isset($fieldErrors['recipient_phone']) ? 'is-invalid' : '' ?>"
                                    required
                                >
                                <small class="field-error"><?= FormatHelper::e($fieldErrors['recipient_phone'] ?? '') ?></small>
                            </div>
                        </div>

                        <div class="form-field">
                            <label for="chkAddress">Số nhà, tên đường <span class="req">*</span></label>
                            <input
                                type="text"
                                id="chkAddress"
                                name="shipping_address"
                                value="<?= FormatHelper::e($formData['shipping_address']) ?>"
                                placeholder="Ví dụ: 273 An Dương Vương"
                                class="<?= isset($fieldErrors['shipping_address']) ? 'is-invalid' : '' ?>"
                                required
                            >
                            <small class="field-error"><?= FormatHelper::e($fieldErrors['shipping_address'] ?? '') ?></small>
                        </div>

                        <div class="form-row-3">
                            <div class="form-field">
                                <label for="chkWard">Phường / Xã <span class="req">*</span></label>
                                <input
                                    type="text"
                                    id="chkWard"
                                    name="shipping_ward"
                                    value="<?= FormatHelper::e($formData['shipping_ward']) ?>"
                                    placeholder="Phường 3"
                                    class="<?= isset($fieldErrors['shipping_ward']) ? 'is-invalid' : '' ?>"
                                    required
                                >
                                <small class="field-error"><?= FormatHelper::e($fieldErrors['shipping_ward'] ?? '') ?></small>
                            </div>
                            <div class="form-field">
                                <label for="chkDistrict">Quận / Huyện <span class="req">*</span></label>
                                <input
                                    type="text"
                                    id="chkDistrict"
                                    name="shipping_district"
                                    value="<?= FormatHelper::e($formData['shipping_district']) ?>"
                                    placeholder="Quận 5"
                                    class="<?= isset($fieldErrors['shipping_district']) ? 'is-invalid' : '' ?>"
                                    required
                                >
                                <small class="field-error"><?= FormatHelper::e($fieldErrors['shipping_district'] ?? '') ?></small>
                            </div>
                            <div class="form-field">
                                <label for="chkProvince">Tỉnh / Thành phố <span class="req">*</span></label>
                                <input
                                    type="text"
                                    id="chkProvince"
                                    name="shipping_province"
                                    value="<?= FormatHelper::e($formData['shipping_province']) ?>"
                                    placeholder="TP. Hồ Chí Minh"
                                    class="<?= isset($fieldErrors['shipping_province']) ? 'is-invalid' : '' ?>"
                                    required
                                >
                                <small class="field-error"><?= FormatHelper::e($fieldErrors['shipping_province'] ?? '') ?></small>
                            </div>
                        </div>

                        <label class="checkbox-inline" id="saveAddressRow" <?= $selectedAddressMode === 'new' ? '' : 'hidden' ?>>
                            <input type="checkbox" name="save_address" value="1" <?= !empty($formData['save_address']) ? 'checked' : '' ?>>
                            <span>Lưu địa chỉ mới này vào sổ địa chỉ của tôi</span>
                        </label>

                        <div class="form-field">
                            <label for="chkNote">Ghi chú đơn hàng (tuỳ chọn)</label>
                            <input
                                type="text"
                                id="chkNote"
                                name="note"
                                value="<?= FormatHelper::e($formData['note']) ?>"
                                placeholder="Ví dụ: Giao giờ hành chính, gọi trước khi giao..."
                            >
                        </div>
                    </div>
                </div>

                <!-- 2. Phương thức thanh toán -->
                <div class="profile-card">
                    <div class="profile-card-head">
                        <div>
                            <h2>2. Phương thức thanh toán</h2>
                            <p>Chọn thanh toán khi nhận hàng hoặc chuyển khoản trực tuyến (kèm mã QR trên hoá đơn).</p>
                        </div>
                    </div>

                    <div class="payment-options">
                        <label class="checkout-radio-card <?= $formData['payment_method'] === 'cod' ? 'is-selected' : '' ?>">
                            <input type="radio" name="payment_method" value="cod" <?= $formData['payment_method'] === 'cod' ? 'checked' : '' ?>>
                            <div>
                                <strong>Thanh toán khi nhận hàng (COD)</strong>
                                <p class="address-text">Kiểm tra sản phẩm chính hãng trước khi thanh toán tiền mặt cho nhân viên giao hàng.</p>
                            </div>
                        </label>

                        <label class="checkout-radio-card <?= $formData['payment_method'] === 'online' ? 'is-selected' : '' ?>">
                            <input type="radio" name="payment_method" value="online" <?= $formData['payment_method'] === 'online' ? 'checked' : '' ?>>
                            <div>
                                <strong>Thanh toán trực tuyến / Chuyển khoản QR</strong>
                                <p class="address-text">Hiển thị thông tin chuyển khoản và mã QR kèm mã đơn hàng ngay trên hoá đơn.</p>
                            </div>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Cột phải: Tóm tắt đơn & Mã giảm giá -->
            <aside class="cart-summary-card checkout-summary">
                <h2>Đơn hàng (<?= (int) $cart['total_quantity'] ?> sản phẩm)</h2>

                <div class="checkout-mini-items">
                    <?php foreach ($cart['items'] as $item): ?>
                        <div class="checkout-mini-item">
                            <img src="<?= FormatHelper::e($item['image_url']) ?>" alt="<?= FormatHelper::e($item['product_name']) ?>">
                            <div class="checkout-mini-meta">
                                <strong><?= FormatHelper::e($item['product_name']) ?></strong>
                                <small><?= FormatHelper::e($item['variant_name']) ?> × <?= (int) $item['quantity'] ?></small>
                            </div>
                            <span class="checkout-mini-price"><?= FormatHelper::e($item['formatted_line_total']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Mã giảm giá -->
                <div class="coupon-box">
                    <label for="chkCoupon" style="font-size:13.5px; font-weight:600; display:block; margin-bottom:6px;">
                        Mã giảm giá
                    </label>
                    <div class="coupon-input-row">
                        <input
                            type="text"
                            id="chkCoupon"
                            name="coupon_code"
                            value="<?= FormatHelper::e($formData['coupon_code']) ?>"
                            placeholder="Nhập mã (VD: LUMEA10, FREESHIP30)"
                            class="filter-input"
                        >
                        <button type="submit" name="intent" value="apply_coupon" class="btn btn-outline btn-sm">Áp dụng</button>
                    </div>
                    <?php if ($couponMessage !== ''): ?>
                        <small class="coupon-msg <?= $couponSuccess ? 'is-ok' : 'is-err' ?>">
                            <?= FormatHelper::e($couponMessage) ?>
                        </small>
                    <?php elseif (isset($fieldErrors['coupon_code'])): ?>
                        <small class="coupon-msg is-err">
                            <?= FormatHelper::e($fieldErrors['coupon_code']) ?>
                        </small>
                    <?php endif; ?>
                </div>

                <div class="summary-rows">
                    <div class="summary-row">
                        <span>Tạm tính</span>
                        <strong><?= FormatHelper::money($subtotal) ?></strong>
                    </div>
                    <div class="summary-row">
                        <span>Phí vận chuyển</span>
                        <strong id="chkShippingFeeText"><?= $shippingFee > 0 ? FormatHelper::money($shippingFee) : 'Miễn phí' ?></strong>
                    </div>
                    <?php if ($appliedDiscount > 0): ?>
                        <div class="summary-row summary-discount">
                            <span>Giảm giá (<?= FormatHelper::e($formData['coupon_code']) ?>)</span>
                            <strong>−<?= FormatHelper::money($appliedDiscount) ?></strong>
                        </div>
                    <?php endif; ?>
                    <div class="summary-row summary-total">
                        <span>Tổng thanh toán</span>
                        <strong id="chkGrandTotalText"><?= FormatHelper::money($grandTotal) ?></strong>
                    </div>
                </div>

                <button type="submit" name="intent" value="place_order" class="btn btn-primary btn-block" <?= $cart['has_stock_issue'] ? 'disabled' : '' ?>>
                    Xác nhận đặt hàng
                </button>
                <a href="<?= FormatHelper::e(app_url('cart.php')) ?>" class="btn btn-outline btn-block" style="margin-top:10px;">
                    Quay lại giỏ hàng
                </a>
            </aside>
        </form>
    </div>
</section>

<script>
(function () {
  var form = document.getElementById('checkoutForm');
  if (!form) return;

  var subtotal = Number(form.dataset.subtotal || 0);
  var discount = Number(form.dataset.discount || 0);
  var freeThreshold = Number(form.dataset.freeThreshold || 500000);
  var innerFee = Number(form.dataset.innerFee || 20000);
  var otherFee = Number(form.dataset.otherFee || 35000);

  var nameEl = document.getElementById('chkName');
  var phoneEl = document.getElementById('chkPhone');
  var addrEl = document.getElementById('chkAddress');
  var wardEl = document.getElementById('chkWard');
  var distEl = document.getElementById('chkDistrict');
  var provEl = document.getElementById('chkProvince');
  var saveRow = document.getElementById('saveAddressRow');
  var shipText = document.getElementById('chkShippingFeeText');
  var totalText = document.getElementById('chkGrandTotalText');

  function fmt(v) {
    return Math.round(v).toLocaleString('vi-VN') + '₫';
  }

  function recalcShipping() {
    var prov = (provEl ? provEl.value : '').trim().toLowerCase();
    var fee = 0;
    if (subtotal > 0 && subtotal < freeThreshold) {
      var isHcm = prov === '' || prov.indexOf('hồ chí minh') !== -1 || prov.indexOf('ho chi minh') !== -1 || prov.indexOf('tphcm') !== -1 || prov.indexOf('tp.hcm') !== -1;
      fee = isHcm ? innerFee : otherFee;
    }
    var grand = Math.max(0, subtotal + fee - discount);
    if (shipText) shipText.textContent = fee > 0 ? fmt(fee) : 'Miễn phí';
    if (totalText) totalText.textContent = fmt(grand);
  }

  form.querySelectorAll('input[name="address_mode"]').forEach(function (radio) {
    radio.addEventListener('change', function () {
      form.querySelectorAll('input[name="address_mode"]').forEach(function (r) {
        var card = r.closest('.checkout-radio-card');
        if (card) card.classList.toggle('is-selected', r.checked);
      });
      if (radio.value === 'new') {
        if (saveRow) saveRow.hidden = false;
        if (addrEl) addrEl.value = '';
        if (wardEl) wardEl.value = '';
        if (distEl) distEl.value = '';
        if (provEl) provEl.value = '';
      } else {
        if (saveRow) saveRow.hidden = true;
        if (nameEl) nameEl.value = radio.dataset.addrName || '';
        if (phoneEl) phoneEl.value = radio.dataset.addrPhone || '';
        if (addrEl) addrEl.value = radio.dataset.addrDetail || '';
        if (wardEl) wardEl.value = radio.dataset.addrWard || '';
        if (distEl) distEl.value = radio.dataset.addrDistrict || '';
        if (provEl) provEl.value = radio.dataset.addrProvince || '';
      }
      recalcShipping();
    });
  });

  form.querySelectorAll('input[name="payment_method"]').forEach(function (radio) {
    radio.addEventListener('change', function () {
      form.querySelectorAll('input[name="payment_method"]').forEach(function (r) {
        var card = r.closest('.checkout-radio-card');
        if (card) card.classList.toggle('is-selected', r.checked);
      });
    });
  });

  if (provEl) {
    provEl.addEventListener('input', recalcShipping);
  }
})();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>

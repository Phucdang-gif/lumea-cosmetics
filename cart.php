<?php

declare(strict_types=1);

use App\Helpers\FormatHelper;
use App\Services\AuthService;
use App\Services\CartService;

require_once __DIR__ . '/config/database.php';

$pdo         = get_pdo();
$authService = new AuthService($pdo);
$cartService = new CartService($pdo);

$customerSession = $authService->getCurrentCustomerSession();
$userId          = $customerSession !== null ? (int) $customerSession['id'] : null;
$cart            = $cartService->getCartDetails($userId);

$freeShipThreshold = (float) $cart['free_shipping_threshold'];
$freeShipPercent   = $freeShipThreshold > 0
    ? min(100, (int) round(((float) $cart['subtotal'] / $freeShipThreshold) * 100))
    : 100;

$pageTitle = 'Giỏ hàng của bạn';
require __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="<?= FormatHelper::e(app_url('index.php')) ?>">Trang chủ</a>
            <span>/</span>
            <span>Giỏ hàng</span>
        </nav>

        <div class="section-head">
            <div>
                <h1 class="section-title">Giỏ hàng của bạn</h1>
                <p class="section-subtitle" id="cartCountSubtitle">
                    Hiện có <strong><?= (int) $cart['total_quantity'] ?></strong> sản phẩm trong giỏ hàng.
                </p>
            </div>
            <?php if (!empty($cart['items'])): ?>
                <button type="button" class="btn btn-outline btn-sm" id="clearCartBtn">Xoá toàn bộ giỏ</button>
            <?php endif; ?>
        </div>

        <div id="cartAlert" class="form-alert" role="alert" hidden></div>

        <?php if (empty($cart['items'])): ?>
            <div class="empty-state cart-empty-box" id="cartEmptyBox">
                <p><strong>Giỏ hàng của bạn đang trống.</strong></p>
                <p style="color:var(--text-muted); margin-bottom:18px;">Hãy khám phá các sản phẩm mỹ phẩm chính hãng phù hợp với nhu cầu của bạn.</p>
                <div style="display:flex; gap:12px; justify-content:center; flex-wrap:wrap;">
                    <a href="<?= FormatHelper::e(app_url('category.php')) ?>" class="btn btn-primary">Khám phá sản phẩm</a>
                    <a href="<?= FormatHelper::e(app_url('routine_quiz.php')) ?>" class="btn btn-outline">Tư vấn chọn mỹ phẩm</a>
                </div>
            </div>
        <?php else: ?>
            <div class="cart-layout" id="cartMainLayout">
                <div class="cart-items-col" id="cartItemsList">
                    <?php foreach ($cart['items'] as $item): ?>
                        <article class="cart-item-card" data-cart-item="<?= (int) $item['variant_id'] ?>">
                            <a href="<?= FormatHelper::e($item['detail_url']) ?>" class="cart-item-thumb">
                                <img src="<?= FormatHelper::e($item['image_url']) ?>" alt="<?= FormatHelper::e($item['product_name']) ?>">
                            </a>

                            <div class="cart-item-info">
                                <span class="cart-item-brand"><?= FormatHelper::e($item['brand_name']) ?></span>
                                <h2 class="cart-item-title">
                                    <a href="<?= FormatHelper::e($item['detail_url']) ?>"><?= FormatHelper::e($item['product_name']) ?></a>
                                </h2>
                                <div class="cart-item-variant">
                                    <?php if (!empty($item['shade_hex'])): ?>
                                        <span class="swatch-dot" style="background:<?= FormatHelper::e($item['shade_hex']) ?>"></span>
                                    <?php endif; ?>
                                    <span>Phiên bản: <?= FormatHelper::e($item['variant_name']) ?></span>
                                </div>

                                <div class="cart-item-price-row">
                                    <strong><?= FormatHelper::e($item['formatted_unit_price']) ?></strong>
                                    <?php if ($item['sale_price'] !== null): ?>
                                        <del class="price-old"><?= FormatHelper::e($item['formatted_old_price']) ?></del>
                                    <?php endif; ?>
                                    <span class="cart-stock-note <?= $item['exceeds_stock'] ? 'is-warning' : '' ?>">
                                        <?php if ($item['stock'] <= 0): ?>
                                            Tạm hết hàng
                                        <?php elseif ($item['exceeds_stock']): ?>
                                            Số lượng vượt quá hàng sẵn có
                                        <?php else: ?>
                                            Còn hàng
                                        <?php endif; ?>
                                    </span>
                                </div>
                            </div>

                            <div class="cart-item-controls">
                                <div class="qty-stepper" data-variant-id="<?= (int) $item['variant_id'] ?>" data-max-stock="<?= (int) $item['stock'] ?>">
                                    <button type="button" class="qty-btn" data-qty-step="-1" aria-label="Giảm số lượng">−</button>
                                    <input
                                        type="number"
                                        class="qty-input"
                                        min="1"
                                        max="<?= max(1, (int) $item['stock']) ?>"
                                        value="<?= (int) $item['quantity'] ?>"
                                        aria-label="Số lượng"
                                    >
                                    <button type="button" class="qty-btn" data-qty-step="1" aria-label="Tăng số lượng">+</button>
                                </div>

                                <div class="cart-line-total" data-line-total="<?= (int) $item['variant_id'] ?>">
                                    <?= FormatHelper::e($item['formatted_line_total']) ?>
                                </div>

                                <button type="button" class="cart-remove-btn" data-remove-variant="<?= (int) $item['variant_id'] ?>">
                                    Xoá
                                </button>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>

                <aside class="cart-summary-card">
                    <h2>Tóm tắt đơn hàng</h2>

                    <div class="freeship-box" id="freeShipBox">
                        <?php if ((float) $cart['amount_to_free_ship'] <= 0): ?>
                            <p class="freeship-text is-unlocked">Bạn đã đủ điều kiện <strong>Miễn phí vận chuyển</strong> toàn quốc!</p>
                        <?php else: ?>
                            <p class="freeship-text">
                                Mua thêm <strong><?= FormatHelper::money((float) $cart['amount_to_free_ship']) ?></strong> để được <strong>Miễn phí giao hàng</strong>
                            </p>
                        <?php endif; ?>
                        <div class="freeship-bar">
                            <span style="width:<?= $freeShipPercent ?>%"></span>
                        </div>
                    </div>

                    <div class="summary-rows">
                        <div class="summary-row">
                            <span>Tạm tính</span>
                            <strong id="cartSubtotalText"><?= FormatHelper::e($cart['formatted_subtotal']) ?></strong>
                        </div>
                        <div class="summary-row">
                            <span>Phí vận chuyển</span>
                            <span class="text-muted">Tính ở bước thanh toán</span>
                        </div>
                    </div>

                    <?php if ($cart['has_stock_issue']): ?>
                        <div class="form-alert form-alert-error" style="margin-bottom:14px;">
                            Một số sản phẩm vượt quá tồn kho hiện tại. Vui lòng điều chỉnh số lượng trước khi thanh toán.
                        </div>
                    <?php endif; ?>

                    <a href="<?= FormatHelper::e(app_url('checkout.php')) ?>" class="btn btn-primary btn-block" id="proceedCheckoutBtn">
                        Tiến hành thanh toán
                    </a>
                    <a href="<?= FormatHelper::e(app_url('category.php')) ?>" class="btn btn-outline btn-block" style="margin-top:10px;">
                        Tiếp tục mua sắm
                    </a>

                    <?php if ($customerSession === null): ?>
                        <p class="cart-login-hint">
                            Bạn chưa đăng nhập. Khi bấm thanh toán, hệ thống sẽ chuyển tới trang <a href="<?= FormatHelper::e(app_url('login.php?redirect=checkout.php')) ?>">Đăng nhập</a> và giữ nguyên giỏ hàng hiện tại.
                        </p>
                    <?php endif; ?>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

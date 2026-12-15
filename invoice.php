<?php

declare(strict_types=1);

use App\Entities\Order;
use App\Entities\OrderItem;
use App\Helpers\CsrfHelper;
use App\Helpers\FormatHelper;
use App\Services\AuthService;
use App\Services\OrderService;

require_once __DIR__ . '/config/database.php';

$pdo          = get_pdo();
$authService  = new AuthService($pdo);
$orderService = new OrderService($pdo);

$orderId = (int) ($_GET['id'] ?? 0);
$customer = $authService->getCurrentCustomer();

if ($customer === null) {
    $redir = 'invoice.php' . ($orderId > 0 ? '?id=' . $orderId : '');
    header('Location: ' . app_url('login.php?login_required=1&redirect=' . rawurlencode($redir)));
    exit;
}

$data = $orderId > 0 ? $orderService->getOrderForCustomer($orderId, $customer->getId()) : null;

if ($data === null) {
    http_response_code(404);
    $pageTitle = 'Không tìm thấy hoá đơn';
    require __DIR__ . '/includes/header.php';
    ?>
    <section class="section">
        <div class="container">
            <div class="empty-state" style="max-width:560px; margin:0 auto;">
                <h1 style="margin-top:0;">Không tìm thấy hoá đơn</h1>
                <p style="color:var(--text-muted); margin-bottom:18px;">
                    Đơn hàng không tồn tại hoặc không thuộc tài khoản của bạn.
                </p>
                <a href="<?= FormatHelper::e(app_url('order_history.php')) ?>" class="btn btn-primary">Xem lịch sử đơn hàng</a>
            </div>
        </div>
    </section>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

/** @var Order $order */
$order       = $data['order'];
$raw         = $data['raw'];
/** @var OrderItem[] $items */
$items       = $data['items'];
$history     = $data['history'];
$couponCode  = $data['coupon_code'];
$justPlaced  = isset($_GET['placed']);

$pageTitle = 'Hoá đơn ' . $order->getOrderCode();
require __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <nav class="breadcrumb no-print" aria-label="Breadcrumb">
            <a href="<?= FormatHelper::e(app_url('index.php')) ?>">Trang chủ</a>
            <span>/</span>
            <a href="<?= FormatHelper::e(app_url('order_history.php')) ?>">Lịch sử đơn hàng</a>
            <span>/</span>
            <span>Hoá đơn <?= FormatHelper::e($order->getOrderCode()) ?></span>
        </nav>

        <?php if ($justPlaced): ?>
            <div class="form-alert form-alert-success no-print" role="status">
                Đặt hàng thành công! Cảm ơn bạn đã mua sắm tại <strong><?= FormatHelper::e(APP_NAME) ?></strong>. Mã đơn hàng của bạn là <strong><?= FormatHelper::e($order->getOrderCode()) ?></strong>.
            </div>
        <?php endif; ?>

        <div class="invoice-actions-bar no-print">
            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">In hoá đơn</button>
                <a href="<?= FormatHelper::e(app_url('order_history.php')) ?>" class="btn btn-outline btn-sm">Lịch sử đơn hàng</a>
                <a href="<?= FormatHelper::e(app_url('category.php')) ?>" class="btn btn-outline btn-sm">Tiếp tục mua sắm</a>
            </div>

            <?php if ($order->canBeCancelledBy('customer')): ?>
                <form action="<?= FormatHelper::e(app_url('order_history.php')) ?>" method="post" onsubmit="return confirm('Bạn có chắc muốn huỷ đơn hàng <?= FormatHelper::e($order->getOrderCode()) ?>?');">
                    <?= CsrfHelper::input('order_cancel') ?>
                    <input type="hidden" name="action" value="cancel_order">
                    <input type="hidden" name="order_id" value="<?= $order->getId() ?>">
                    <button type="submit" class="btn btn-danger-outline btn-sm">Huỷ đơn hàng</button>
                </form>
            <?php endif; ?>
        </div>

        <article class="invoice-paper">
            <header class="invoice-head">
                <div>
                    <div class="brand-logo">
                        <span class="brand-mark">L</span>
                        <span class="brand-text">
                            <strong>Lumea</strong>
                            <small>Cosmetics</small>
                        </span>
                    </div>
                    <p class="invoice-store-meta">
                        273 An Dương Vương, Quận 5, TP. Hồ Chí Minh<br>
                        Hotline: 1900 6868 · Email: care@lumea.vn
                    </p>
                </div>

                <div class="invoice-code-box">
                    <h1>HOÁ ĐƠN ĐẶT HÀNG</h1>
                    <p>Mã đơn: <strong><?= FormatHelper::e($order->getOrderCode()) ?></strong></p>
                    <p>Ngày đặt: <?= FormatHelper::e(date('d/m/Y H:i', strtotime((string) $raw['created_at']))) ?></p>
                    <div class="invoice-badges">
                        <span class="status-badge status-<?= FormatHelper::e($order->getOrderStatus()) ?>">
                            <?= FormatHelper::e(OrderService::orderStatusLabel($order->getOrderStatus())) ?>
                        </span>
                        <span class="status-badge pay-<?= FormatHelper::e($order->getPaymentStatus()) ?>">
                            <?= FormatHelper::e(OrderService::paymentStatusLabel($order->getPaymentStatus())) ?>
                        </span>
                    </div>
                </div>
            </header>

            <div class="invoice-meta-grid">
                <div class="invoice-meta-block">
                    <h3>Thông tin nhận hàng</h3>
                    <p><strong><?= FormatHelper::e((string) $raw['recipient_name']) ?></strong></p>
                    <p>SĐT: <?= FormatHelper::e((string) $raw['recipient_phone']) ?></p>
                    <p><?= FormatHelper::e($order->getFullShippingAddress()) ?></p>
                    <?php if (!empty($raw['note'])): ?>
                        <p class="invoice-note">Ghi chú: <?= FormatHelper::e((string) $raw['note']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="invoice-meta-block">
                    <h3>Thanh toán</h3>
                    <p><strong><?= FormatHelper::e(OrderService::paymentMethodLabel($order->getPaymentMethod())) ?></strong></p>
                    <p>Trạng thái: <?= FormatHelper::e(OrderService::paymentStatusLabel($order->getPaymentStatus())) ?></p>
                    <?php if ($couponCode): ?>
                        <p>Mã giảm giá: <strong><?= FormatHelper::e($couponCode) ?></strong></p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="invoice-table-wrap">
                <table class="invoice-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Sản phẩm / Phiên bản</th>
                            <th>SKU</th>
                            <th class="num">Đơn giá</th>
                            <th class="num">SL</th>
                            <th class="num">Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $idx => $item): ?>
                            <tr>
                                <td><?= $idx + 1 ?></td>
                                <td>
                                    <strong><?= FormatHelper::e($item->getProductName()) ?></strong>
                                    <div class="invoice-item-sub"><?= FormatHelper::e($item->getVariantName()) ?></div>
                                </td>
                                <td><code><?= FormatHelper::e($item->getSku()) ?></code></td>
                                <td class="num"><?= FormatHelper::money($item->getUnitPrice()) ?></td>
                                <td class="num"><?= $item->getQuantity() ?></td>
                                <td class="num"><strong><?= FormatHelper::money($item->getSubtotal()) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="invoice-bottom-grid">
                <div>
                    <?php if ($order->getPaymentMethod() === 'online' && $order->getOrderStatus() !== 'cancelled'): ?>
                        <div class="qr-payment-box">
                            <div class="qr-svg-frame" aria-label="Mã QR chuyển khoản thanh toán">
                                <!-- QR minh hoạ nội bộ hoạt động 100% offline trên XAMPP -->
                                <svg viewBox="0 0 120 120" width="112" height="112" role="img" aria-label="QR Thanh toán Lumea">
                                    <rect width="120" height="120" fill="#ffffff"/>
                                    <rect x="8" y="8" width="30" height="30" fill="none" stroke="#1b4332" stroke-width="5"/>
                                    <rect x="16" y="16" width="14" height="14" fill="#1b4332"/>
                                    <rect x="82" y="8" width="30" height="30" fill="none" stroke="#1b4332" stroke-width="5"/>
                                    <rect x="90" y="16" width="14" height="14" fill="#1b4332"/>
                                    <rect x="8" y="82" width="30" height="30" fill="none" stroke="#1b4332" stroke-width="5"/>
                                    <rect x="16" y="90" width="14" height="14" fill="#1b4332"/>
                                    <rect x="48" y="12" width="8" height="8" fill="#1b4332"/>
                                    <rect x="64" y="12" width="8" height="16" fill="#1b4332"/>
                                    <rect x="48" y="28" width="12" height="8" fill="#1b4332"/>
                                    <rect x="12" y="48" width="16" height="8" fill="#1b4332"/>
                                    <rect x="36" y="48" width="12" height="12" fill="#1b4332"/>
                                    <rect x="56" y="46" width="18" height="18" fill="#1b4332"/>
                                    <rect x="82" y="48" width="10" height="16" fill="#1b4332"/>
                                    <rect x="100" y="48" width="12" height="8" fill="#1b4332"/>
                                    <rect x="12" y="64" width="10" height="10" fill="#1b4332"/>
                                    <rect x="48" y="72" width="10" height="10" fill="#1b4332"/>
                                    <rect x="66" y="72" width="14" height="8" fill="#1b4332"/>
                                    <rect x="88" y="72" width="22" height="10" fill="#1b4332"/>
                                    <rect x="48" y="90" width="16" height="12" fill="#1b4332"/>
                                    <rect x="72" y="88" width="10" height="22" fill="#1b4332"/>
                                    <rect x="90" y="92" width="20" height="18" fill="#1b4332"/>
                                </svg>
                            </div>
                            <div class="qr-payment-info">
                                <strong>Thông tin chuyển khoản nhanh (VietQR)</strong>
                                <p>Ngân hàng: <strong>Vietcombank — CN TP.HCM</strong></p>
                                <p>Số tài khoản: <strong>1028 6868 9999</strong> (LUMEA COSMETICS)</p>
                                <p>Số tiền: <strong><?= FormatHelper::money($order->getTotalAmount()) ?></strong></p>
                                <p>Nội dung CK: <code>LUMEA <?= FormatHelper::e($order->getOrderCode()) ?></code></p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($history)): ?>
                        <div class="invoice-timeline">
                            <h3>Lịch sử trạng thái đơn hàng</h3>
                            <ul>
                                <?php foreach ($history as $h): ?>
                                    <li>
                                        <span class="timeline-time"><?= FormatHelper::e(date('d/m/Y H:i', strtotime((string) $h['created_at']))) ?></span>
                                        <strong><?= FormatHelper::e(OrderService::orderStatusLabel((string) $h['to_status'])) ?></strong>
                                        <?php if (!empty($h['note'])): ?>
                                            <span>— <?= FormatHelper::e((string) $h['note']) ?></span>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="invoice-totals">
                    <div class="summary-row">
                        <span>Tạm tính</span>
                        <strong><?= FormatHelper::money($order->getSubtotalAmount()) ?></strong>
                    </div>
                    <div class="summary-row">
                        <span>Phí vận chuyển</span>
                        <strong><?= $order->getShippingFee() > 0 ? FormatHelper::money($order->getShippingFee()) : 'Miễn phí' ?></strong>
                    </div>
                    <?php if ($order->getDiscountAmount() > 0): ?>
                        <div class="summary-row summary-discount">
                            <span>Giảm giá<?= $couponCode ? ' (' . FormatHelper::e($couponCode) . ')' : '' ?></span>
                            <strong>−<?= FormatHelper::money($order->getDiscountAmount()) ?></strong>
                        </div>
                    <?php endif; ?>
                    <div class="summary-row summary-total">
                        <span>Tổng thanh toán</span>
                        <strong><?= FormatHelper::money($order->getTotalAmount()) ?></strong>
                    </div>
                </div>
            </div>
        </article>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

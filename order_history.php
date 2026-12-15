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

$customer = $authService->getCurrentCustomer();
if ($customer === null) {
    header('Location: ' . app_url('login.php?login_required=1&redirect=order_history.php'));
    exit;
}

$flashSuccess = '';
$flashError   = '';

if (!empty($_SESSION['_order_flash']) && is_array($_SESSION['_order_flash'])) {
    $flashSuccess = (string) ($_SESSION['_order_flash']['success'] ?? '');
    $flashError   = (string) ($_SESSION['_order_flash']['error'] ?? '');
    unset($_SESSION['_order_flash']);
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'cancel_order') {
    if (!CsrfHelper::verifyRequest('order_cancel')) {
        $_SESSION['_order_flash'] = ['error' => 'Phiên làm việc đã hết hạn. Vui lòng thử lại.'];
    } else {
        $orderId = (int) ($_POST['order_id'] ?? 0);
        $res = $orderService->cancelOrderByCustomer($orderId, $customer->getId());
        $_SESSION['_order_flash'] = [
            'success' => $res['ok'] ? $res['message'] : '',
            'error'   => $res['ok'] ? '' : $res['message'],
        ];
    }
    header('Location: ' . app_url('order_history.php'));
    exit;
}

$statusFilter = trim((string) ($_GET['status'] ?? ''));
$orders = $orderService->getCustomerOrders($customer->getId(), $statusFilter);

$tabs = [
    ''          => 'Tất cả',
    'pending'   => 'Chờ xác nhận',
    'confirmed' => 'Đã xác nhận',
    'shipping'  => 'Đang giao',
    'delivered' => 'Đã giao',
    'cancelled' => 'Đã huỷ',
];

$pageTitle = 'Lịch sử mua hàng';
require __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="<?= FormatHelper::e(app_url('index.php')) ?>">Trang chủ</a>
            <span>/</span>
            <a href="<?= FormatHelper::e(app_url('profile.php')) ?>">Tài khoản</a>
            <span>/</span>
            <span>Lịch sử mua hàng</span>
        </nav>

        <div class="section-head">
            <div>
                <h1 class="section-title">Lịch sử mua hàng</h1>
                <p class="section-subtitle">Theo dõi trạng thái đơn hàng, xem lại hoá đơn hoặc huỷ đơn đang chờ xác nhận.</p>
            </div>
            <a href="<?= FormatHelper::e(app_url('category.php')) ?>" class="btn btn-outline btn-sm">Tiếp tục mua sắm</a>
        </div>

        <?php if ($flashSuccess !== ''): ?>
            <div class="form-alert form-alert-success" role="status"><?= FormatHelper::e($flashSuccess) ?></div>
        <?php endif; ?>
        <?php if ($flashError !== ''): ?>
            <div class="form-alert form-alert-error" role="alert"><?= FormatHelper::e($flashError) ?></div>
        <?php endif; ?>

        <div class="order-tabs" role="tablist">
            <?php foreach ($tabs as $key => $label): ?>
                <?php $tabUrl = $key === '' ? app_url('order_history.php') : app_url('order_history.php?status=' . $key); ?>
                <a href="<?= FormatHelper::e($tabUrl) ?>" class="order-tab-btn <?= $statusFilter === $key ? 'is-active' : '' ?>">
                    <?= FormatHelper::e($label) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if (empty($orders)): ?>
            <div class="empty-state">
                <p><strong>Chưa có đơn hàng nào<?= $statusFilter !== '' ? ' ở trạng thái này' : '' ?>.</strong></p>
                <p style="color:var(--text-muted); margin-bottom:16px;">Khám phá các sản phẩm chăm sóc da, trang điểm và nước hoa chính hãng tại Lumea.</p>
                <a href="<?= FormatHelper::e(app_url('category.php')) ?>" class="btn btn-primary">Mua sắm ngay</a>
            </div>
        <?php else: ?>
            <div class="order-history-list">
                <?php foreach ($orders as $row): ?>
                    <?php
                    /** @var Order $order */
                    $order = $row['entity'];
                    /** @var OrderItem[] $orderItems */
                    $orderItems = $row['items'];
                    ?>
                    <article class="order-card">
                        <div class="order-card-head">
                            <div>
                                <strong><?= FormatHelper::e($order->getOrderCode()) ?></strong>
                                <span class="order-date">· <?= FormatHelper::e(date('d/m/Y H:i', strtotime((string) $row['created_at']))) ?></span>
                            </div>
                            <div class="invoice-badges">
                                <span class="status-badge status-<?= FormatHelper::e($order->getOrderStatus()) ?>">
                                    <?= FormatHelper::e(OrderService::orderStatusLabel($order->getOrderStatus())) ?>
                                </span>
                                <span class="status-badge pay-<?= FormatHelper::e($order->getPaymentStatus()) ?>">
                                    <?= FormatHelper::e(OrderService::paymentStatusLabel($order->getPaymentStatus())) ?>
                                </span>
                            </div>
                        </div>

                        <div class="order-card-items">
                            <?php foreach ($orderItems as $it): ?>
                                <div class="order-card-item-row">
                                    <div>
                                        <strong><?= FormatHelper::e($it->getProductName()) ?></strong>
                                        <span class="order-item-var"> — <?= FormatHelper::e($it->getVariantName()) ?> × <?= $it->getQuantity() ?></span>
                                    </div>
                                    <span><?= FormatHelper::money($it->getSubtotal()) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="order-card-foot">
                            <div class="order-card-meta">
                                <span><?= FormatHelper::e(OrderService::paymentMethodLabel($order->getPaymentMethod())) ?></span>
                                <span class="order-card-total">Tổng cộng: <strong><?= FormatHelper::money($order->getTotalAmount()) ?></strong></span>
                            </div>
                            <div class="order-card-actions">
                                <a href="<?= FormatHelper::e(app_url('invoice.php?id=' . $order->getId())) ?>" class="btn btn-primary btn-sm">
                                    Xem hoá đơn
                                </a>
                                <?php if ($order->canBeCancelledBy('customer')): ?>
                                    <form action="<?= FormatHelper::e(app_url('order_history.php')) ?>" method="post" onsubmit="return confirm('Bạn có chắc muốn huỷ đơn hàng <?= FormatHelper::e($order->getOrderCode()) ?>?');">
                                        <?= CsrfHelper::input('order_cancel') ?>
                                        <input type="hidden" name="action" value="cancel_order">
                                        <input type="hidden" name="order_id" value="<?= $order->getId() ?>">
                                        <button type="submit" class="btn btn-danger-outline btn-sm">Huỷ đơn</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

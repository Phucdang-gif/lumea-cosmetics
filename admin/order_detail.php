<?php

declare(strict_types=1);

use App\Entities\Order;
use App\Entities\OrderItem;
use App\Helpers\CsrfHelper;
use App\Helpers\FormatHelper;
use App\Services\OrderAdminService;
use App\Services\OrderService;

require_once __DIR__ . '/includes/auth_guard.php';

$currentAdmin = require_admin_page();
$orderAdmin   = new OrderAdminService(get_pdo());

$orderId = (int) ($_GET['id'] ?? $_POST['order_id'] ?? 0);
$flashSuccess = '';
$flashError   = '';

if (!empty($_SESSION['_admin_order_flash']) && is_array($_SESSION['_admin_order_flash'])) {
    $flashSuccess = (string) ($_SESSION['_admin_order_flash']['success'] ?? '');
    $flashError   = (string) ($_SESSION['_admin_order_flash']['error'] ?? '');
    unset($_SESSION['_admin_order_flash']);
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    if (!CsrfHelper::verifyRequest('admin_order_status')) {
        $_SESSION['_admin_order_flash'] = ['error' => 'Phiên làm việc đã hết hạn. Vui lòng thử lại.'];
    } else {
        $nextStatus = trim((string) ($_POST['next_status'] ?? ''));
        $note       = trim((string) ($_POST['note'] ?? ''));
        $res        = $orderAdmin->updateOrderStatus($orderId, $nextStatus, $currentAdmin->getId(), $note);
        $_SESSION['_admin_order_flash'] = [
            'success' => $res['ok'] ? $res['message'] : '',
            'error'   => $res['ok'] ? '' : $res['message'],
        ];
    }
    header('Location: ' . app_url('admin/order_detail.php?id=' . $orderId));
    exit;
}

$detail = $orderId > 0 ? $orderAdmin->getOrderDetail($orderId) : null;
if ($detail === null) {
    header('Location: ' . app_url('admin/orders.php'));
    exit;
}

/** @var Order $order */
$order          = $detail['order'];
$raw            = $detail['raw'];
/** @var OrderItem[] $items */
$items          = $detail['items'];
$history        = $detail['history'];
$couponCode     = $detail['coupon_code'];
$allowedNext    = $order->getAllowedNextStatuses();

$adminPageTitle  = 'Chi tiết đơn ' . $order->getOrderCode();
$adminActiveMenu = 'orders';
require __DIR__ . '/includes/header.php';
?>

<div style="margin-bottom:14px;">
    <a href="<?= FormatHelper::e(app_url('admin/orders.php')) ?>" class="admin-btn admin-btn-outline admin-btn-sm">
        ← Quay lại danh sách đơn hàng
    </a>
</div>

<?php if ($flashSuccess !== ''): ?>
    <div class="admin-alert admin-alert-success"><?= FormatHelper::e($flashSuccess) ?></div>
<?php endif; ?>
<?php if ($flashError !== ''): ?>
    <div class="admin-alert admin-alert-error"><?= FormatHelper::e($flashError) ?></div>
<?php endif; ?>

<div class="admin-form-grid">
    <!-- Cột trái: Chi tiết sản phẩm & Lịch sử trạng thái -->
    <div class="admin-form-main">
        <section class="admin-card">
            <div class="admin-card-head">
                <div>
                    <h2>Đơn hàng <?= FormatHelper::e($order->getOrderCode()) ?></h2>
                    <div class="admin-sub-cell">
                        Đặt lúc <?= FormatHelper::e(date('d/m/Y H:i', strtotime((string) $raw['created_at']))) ?>
                        · Tài khoản: @<?= FormatHelper::e((string) $raw['username']) ?> (<?= FormatHelper::e((string) $raw['user_email']) ?>)
                    </div>
                </div>
                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                    <span class="admin-badge status-<?= FormatHelper::e($order->getOrderStatus()) ?>">
                        <?= FormatHelper::e(OrderService::orderStatusLabel($order->getOrderStatus())) ?>
                    </span>
                    <span class="admin-badge <?= $order->getPaymentStatus() === 'paid' ? 'badge-success' : 'badge-neutral' ?>">
                        <?= FormatHelper::e(OrderService::paymentStatusLabel($order->getPaymentStatus())) ?>
                    </span>
                </div>
            </div>

            <div class="admin-grid-2" style="margin-bottom:18px;">
                <div class="admin-info-box">
                    <strong>Người nhận &amp; Địa chỉ giao hàng</strong>
                    <p><?= FormatHelper::e((string) $raw['recipient_name']) ?> · <?= FormatHelper::e((string) $raw['recipient_phone']) ?></p>
                    <p><?= FormatHelper::e($order->getFullShippingAddress()) ?></p>
                    <?php if (!empty($raw['note'])): ?>
                        <p class="admin-sub-cell">Ghi chú: <?= FormatHelper::e((string) $raw['note']) ?></p>
                    <?php endif; ?>
                </div>
                <div class="admin-info-box">
                    <strong>Thanh toán &amp; Tổng tiền</strong>
                    <p>Phương thức: <?= FormatHelper::e(OrderService::paymentMethodLabel($order->getPaymentMethod())) ?></p>
                    <p>Tạm tính: <?= FormatHelper::money($order->getSubtotalAmount()) ?> · Ship: <?= FormatHelper::money($order->getShippingFee()) ?></p>
                    <?php if ($order->getDiscountAmount() > 0): ?>
                        <p>Giảm giá<?= $couponCode ? ' (' . FormatHelper::e($couponCode) . ')' : '' ?>: −<?= FormatHelper::money($order->getDiscountAmount()) ?></p>
                    <?php endif; ?>
                    <p><strong>Tổng cộng: <?= FormatHelper::money($order->getTotalAmount()) ?></strong></p>
                </div>
            </div>

            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Sản phẩm / Phiên bản (Snapshot)</th>
                            <th>SKU</th>
                            <th class="num">Đơn giá</th>
                            <th class="num">SL</th>
                            <th class="num">Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $idx => $it): ?>
                            <tr>
                                <td><?= $idx + 1 ?></td>
                                <td>
                                    <strong><?= FormatHelper::e($it->getProductName()) ?></strong>
                                    <div class="admin-sub-cell"><?= FormatHelper::e($it->getVariantName()) ?></div>
                                </td>
                                <td><code><?= FormatHelper::e($it->getSku()) ?></code></td>
                                <td class="num"><?= FormatHelper::money($it->getUnitPrice()) ?></td>
                                <td class="num"><?= $it->getQuantity() ?></td>
                                <td class="num"><strong><?= FormatHelper::money($it->getSubtotal()) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="admin-card">
            <div class="admin-card-head">
                <h2>Lịch sử chuyển trạng thái</h2>
            </div>
            <?php if (empty($history)): ?>
                <p class="admin-sub-cell">Chưa có lịch sử.</p>
            <?php else: ?>
                <ul class="admin-timeline">
                    <?php foreach ($history as $h): ?>
                        <li>
                            <span class="admin-sub-cell"><?= FormatHelper::e(date('d/m/Y H:i', strtotime((string) $h['created_at']))) ?></span>
                            <strong><?= FormatHelper::e(OrderService::orderStatusLabel((string) $h['to_status'])) ?></strong>
                            <?php if (!empty($h['actor_name'])): ?>
                                <span class="admin-sub-cell">bởi <?= FormatHelper::e((string) $h['actor_name']) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($h['note'])): ?>
                                <div><?= FormatHelper::e((string) $h['note']) ?></div>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>

    <!-- Cột phải: Cập nhật trạng thái xuôi chiều (T5.7) -->
    <div class="admin-form-side">
        <section class="admin-card">
            <div class="admin-card-head">
                <h2>Cập nhật trạng thái đơn</h2>
            </div>

            <?php if (empty($allowedNext)): ?>
                <div class="admin-alert admin-alert-info" style="margin-bottom:0;">
                    Đơn hàng đang ở trạng thái cuối (<strong><?= FormatHelper::e(OrderService::orderStatusLabel($order->getOrderStatus())) ?></strong>), không thể chuyển đổi thêm.
                </div>
            <?php else: ?>
                <p class="admin-sub-cell" style="margin-top:0;">
                    Quy tắc xuôi chiều: <code>Chờ xác nhận → Đã xác nhận → Đang giao → Đã giao</code> (chỉ được huỷ khi còn <em>Chờ xác nhận</em> hoặc <em>Đã xác nhận</em>; huỷ sẽ tự hoàn tồn kho).
                </p>

                <form action="<?= FormatHelper::e(app_url('admin/order_detail.php?id=' . $order->getId())) ?>" method="post" class="admin-form">
                    <?= CsrfHelper::input('admin_order_status') ?>
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="order_id" value="<?= $order->getId() ?>">

                    <div class="admin-field">
                        <label for="nextStatus">Trạng thái tiếp theo</label>
                        <select id="nextStatus" name="next_status" required>
                            <?php foreach ($allowedNext as $st): ?>
                                <option value="<?= FormatHelper::e($st) ?>">
                                    <?= FormatHelper::e(OrderService::orderStatusLabel($st)) ?>
                                    <?= $st === 'cancelled' ? ' (Hoàn tồn kho)' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="admin-field">
                        <label for="statusNote">Ghi chú xử lý (tuỳ chọn)</label>
                        <textarea id="statusNote" name="note" rows="3" placeholder="Ví dụ: Đã đóng gói & bàn giao GHN..."></textarea>
                    </div>

                    <button type="submit" class="admin-btn admin-btn-primary admin-btn-block">
                        Xác nhận cập nhật trạng thái
                    </button>
                </form>
            <?php endif; ?>
        </section>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

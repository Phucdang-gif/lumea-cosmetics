<?php

declare(strict_types=1);

use App\Helpers\FormatHelper;
use App\Services\OrderAdminService;
use App\Services\OrderService;

require_once __DIR__ . '/includes/auth_guard.php';

$currentAdmin = require_admin_page();
$orderAdmin   = new OrderAdminService(get_pdo());
$stats        = $orderAdmin->getDashboardStats();

$adminPageTitle  = 'Tổng quan hệ thống';
$adminActiveMenu = 'dashboard';
require __DIR__ . '/includes/header.php';
?>

<div class="admin-kpi-grid">
    <div class="admin-kpi-card">
        <span class="kpi-label">Doanh thu đã giao</span>
        <strong class="kpi-value"><?= FormatHelper::money((float) $stats['delivered_rev']) ?></strong>
        <small class="kpi-sub">Tính trên các đơn hoàn tất</small>
    </div>
    <div class="admin-kpi-card">
        <span class="kpi-label">Đơn chờ xác nhận</span>
        <strong class="kpi-value"><?= (int) $stats['pending_orders'] ?></strong>
        <small class="kpi-sub">Tổng <?= (int) $stats['total_orders'] ?> đơn hàng</small>
    </div>
    <div class="admin-kpi-card">
        <span class="kpi-label">Sản phẩm đang bán</span>
        <strong class="kpi-value"><?= (int) $stats['active_products'] ?></strong>
        <small class="kpi-sub"><a href="<?= FormatHelper::e(app_url('admin/product_form.php')) ?>">+ Thêm sản phẩm mới</a></small>
    </div>
    <div class="admin-kpi-card">
        <span class="kpi-label">Khách hàng</span>
        <strong class="kpi-value"><?= (int) $stats['total_customers'] ?></strong>
        <small class="kpi-sub"><a href="<?= FormatHelper::e(app_url('admin/users.php')) ?>">Quản lý tài khoản →</a></small>
    </div>
</div>

<div class="admin-grid-2">
    <section class="admin-card">
        <div class="admin-card-head">
            <h2>Đơn hàng mới nhất</h2>
            <a href="<?= FormatHelper::e(app_url('admin/orders.php')) ?>" class="admin-btn admin-btn-outline admin-btn-xs">Xem tất cả</a>
        </div>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Mã đơn</th>
                        <th>Khách hàng</th>
                        <th class="num">Tổng tiền</th>
                        <th>Trạng thái</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($stats['recent_orders'])): ?>
                        <tr><td colspan="4" class="admin-empty">Chưa có đơn hàng.</td></tr>
                    <?php else: ?>
                        <?php foreach ($stats['recent_orders'] as $ro): ?>
                            <tr>
                                <td>
                                    <a href="<?= FormatHelper::e(app_url('admin/order_detail.php?id=' . (int) $ro['id'])) ?>" class="admin-link">
                                        <strong><?= FormatHelper::e((string) $ro['order_code']) ?></strong>
                                    </a>
                                    <div class="admin-sub-cell"><?= FormatHelper::e(date('d/m/Y H:i', strtotime((string) $ro['created_at']))) ?></div>
                                </td>
                                <td><?= FormatHelper::e((string) $ro['recipient_name']) ?></td>
                                <td class="num"><strong><?= FormatHelper::money((float) $ro['total_amount']) ?></strong></td>
                                <td>
                                    <span class="admin-badge status-<?= FormatHelper::e((string) $ro['order_status']) ?>">
                                        <?= FormatHelper::e(OrderService::orderStatusLabel((string) $ro['order_status'])) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="admin-card">
        <div class="admin-card-head">
            <h2>Cảnh báo sắp hết hàng (≤ 10)</h2>
            <a href="<?= FormatHelper::e(app_url('admin/products.php')) ?>" class="admin-btn admin-btn-outline admin-btn-xs">Quản lý kho</a>
        </div>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Sản phẩm / Biến thể</th>
                        <th>SKU</th>
                        <th class="num">Tồn kho</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($stats['low_stock'])): ?>
                        <tr><td colspan="3" class="admin-empty">Tất cả biến thể đều đang còn đủ hàng.</td></tr>
                    <?php else: ?>
                        <?php foreach ($stats['low_stock'] as $ls): ?>
                            <tr>
                                <td>
                                    <a href="<?= FormatHelper::e(app_url('admin/product_form.php?id=' . (int) $ls['product_id'])) ?>" class="admin-link">
                                        <strong><?= FormatHelper::e((string) $ls['product_name']) ?></strong>
                                    </a>
                                    <div class="admin-sub-cell"><?= FormatHelper::e((string) $ls['variant_name']) ?></div>
                                </td>
                                <td><code><?= FormatHelper::e((string) $ls['sku']) ?></code></td>
                                <td class="num">
                                    <span class="admin-badge <?= (int) $ls['stock'] <= 3 ? 'badge-danger' : 'badge-warning' ?>">
                                        <?= (int) $ls['stock'] ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

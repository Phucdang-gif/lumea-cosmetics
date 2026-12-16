<?php

declare(strict_types=1);

use App\Helpers\FormatHelper;
use App\Services\OrderAdminService;
use App\Services\OrderService;

require_once __DIR__ . '/includes/auth_guard.php';

$currentAdmin = require_admin_page();
$orderAdmin   = new OrderAdminService(get_pdo());

$filters = [
    'q'         => trim((string) ($_GET['q'] ?? '')),
    'status'    => trim((string) ($_GET['status'] ?? '')),
    'date_from' => trim((string) ($_GET['date_from'] ?? '')),
    'date_to'   => trim((string) ($_GET['date_to'] ?? '')),
    'province'  => trim((string) ($_GET['province'] ?? '')),
    'district'  => trim((string) ($_GET['district'] ?? '')),
];

$orders    = $orderAdmin->listOrders($filters);
$provinces = $orderAdmin->getDistinctProvinces();
$districts = $orderAdmin->getDistinctDistricts();

$adminPageTitle  = 'Quản lý đơn hàng';
$adminActiveMenu = 'orders';
require __DIR__ . '/includes/header.php';
?>

<section class="admin-card">
    <div class="admin-card-head">
        <h2>Danh sách đơn hàng (<?= count($orders) ?>)</h2>
    </div>

    <form action="<?= FormatHelper::e(app_url('admin/orders.php')) ?>" method="get" class="admin-filter-grid">
        <div class="admin-field">
            <label>Từ khoá</label>
            <input type="search" name="q" value="<?= FormatHelper::e($filters['q']) ?>" placeholder="Mã đơn, người nhận, SĐT...">
        </div>
        <div class="admin-field">
            <label>Trạng thái đơn</label>
            <select name="status">
                <option value="">Tất cả trạng thái</option>
                <?php foreach (['pending', 'confirmed', 'shipping', 'delivered', 'cancelled'] as $st): ?>
                    <option value="<?= $st ?>" <?= $filters['status'] === $st ? 'selected' : '' ?>>
                        <?= FormatHelper::e(OrderService::orderStatusLabel($st)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="admin-field">
            <label>Từ ngày</label>
            <input type="date" name="date_from" value="<?= FormatHelper::e($filters['date_from']) ?>">
        </div>
        <div class="admin-field">
            <label>Đến ngày</label>
            <input type="date" name="date_to" value="<?= FormatHelper::e($filters['date_to']) ?>">
        </div>
        <div class="admin-field">
            <label>Tỉnh / Thành phố</label>
            <input type="text" name="province" list="provinceList" value="<?= FormatHelper::e($filters['province']) ?>" placeholder="TP. Hồ Chí Minh, Hà Nội...">
            <datalist id="provinceList">
                <?php foreach ($provinces as $prov): ?>
                    <option value="<?= FormatHelper::e((string) $prov) ?>">
                <?php endforeach; ?>
            </datalist>
        </div>
        <div class="admin-field">
            <label>Quận / Huyện</label>
            <input type="text" name="district" list="districtList" value="<?= FormatHelper::e($filters['district']) ?>" placeholder="Quận 1, Quận 5...">
            <datalist id="districtList">
                <?php foreach ($districts as $dist): ?>
                    <option value="<?= FormatHelper::e((string) $dist) ?>">
                <?php endforeach; ?>
            </datalist>
        </div>
        <div class="admin-filter-actions">
            <button type="submit" class="admin-btn admin-btn-primary admin-btn-sm">Lọc đơn hàng</button>
            <a href="<?= FormatHelper::e(app_url('admin/orders.php')) ?>" class="admin-btn admin-btn-outline admin-btn-sm">Đặt lại</a>
        </div>
    </form>

    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Mã đơn / Ngày đặt</th>
                    <th>Khách hàng / Địa chỉ</th>
                    <th>Thanh toán</th>
                    <th class="num">Tổng tiền</th>
                    <th>Trạng thái</th>
                    <th class="num">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr><td colspan="6" class="admin-empty">Không tìm thấy đơn hàng nào khớp bộ lọc.</td></tr>
                <?php else: ?>
                    <?php foreach ($orders as $o): ?>
                        <tr>
                            <td>
                                <strong><?= FormatHelper::e((string) $o['order_code']) ?></strong>
                                <div class="admin-sub-cell"><?= FormatHelper::e(date('d/m/Y H:i', strtotime((string) $o['created_at']))) ?></div>
                            </td>
                            <td>
                                <strong><?= FormatHelper::e((string) $o['recipient_name']) ?></strong>
                                <span class="admin-sub-cell">· <?= FormatHelper::e((string) $o['recipient_phone']) ?></span>
                                <div class="admin-sub-cell">
                                    <?= FormatHelper::e((string) $o['shipping_district'] . ', ' . (string) $o['shipping_province']) ?>
                                </div>
                            </td>
                            <td>
                                <div><?= $o['payment_method'] === 'online' ? 'Trực tuyến' : 'COD' ?></div>
                                <span class="admin-badge <?= $o['payment_status'] === 'paid' ? 'badge-success' : 'badge-neutral' ?>">
                                    <?= FormatHelper::e(OrderService::paymentStatusLabel((string) $o['payment_status'])) ?>
                                </span>
                            </td>
                            <td class="num">
                                <strong><?= FormatHelper::money((float) $o['total_amount']) ?></strong>
                                <div class="admin-sub-cell"><?= (int) $o['total_qty'] ?> sản phẩm</div>
                            </td>
                            <td>
                                <span class="admin-badge status-<?= FormatHelper::e((string) $o['order_status']) ?>">
                                    <?= FormatHelper::e(OrderService::orderStatusLabel((string) $o['order_status'])) ?>
                                </span>
                            </td>
                            <td class="num">
                                <a href="<?= FormatHelper::e(app_url('admin/order_detail.php?id=' . (int) $o['id'])) ?>" class="admin-btn admin-btn-primary admin-btn-xs">
                                    Chi tiết &amp; Xử lý
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

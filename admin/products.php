<?php

declare(strict_types=1);

use App\Helpers\FormatHelper;
use App\Services\ProductAdminService;

require_once __DIR__ . '/includes/auth_guard.php';

$currentAdmin = require_admin_page();
$prodService  = new ProductAdminService(get_pdo());

$flashSuccess = '';
if (!empty($_SESSION['_admin_prod_flash'])) {
    $flashSuccess = (string) $_SESSION['_admin_prod_flash'];
    unset($_SESSION['_admin_prod_flash']);
}

$filters = [
    'q'           => trim((string) ($_GET['q'] ?? '')),
    'category_id' => (int) ($_GET['category_id'] ?? 0),
    'brand_id'    => (int) ($_GET['brand_id'] ?? 0),
    'visibility'  => trim((string) ($_GET['visibility'] ?? '')),
];

$products   = $prodService->listProducts($filters);
$categories = $prodService->getLevel3Categories();
$brands     = $prodService->getBrands();

$adminPageTitle  = 'Quản lý sản phẩm';
$adminActiveMenu = 'products';
require __DIR__ . '/includes/header.php';
?>

<?php if ($flashSuccess !== ''): ?>
    <div class="admin-alert admin-alert-success"><?= FormatHelper::e($flashSuccess) ?></div>
<?php endif; ?>

<div id="productActionAlert" class="admin-alert" hidden></div>

<section class="admin-card">
    <div class="admin-card-head">
        <h2>Danh sách sản phẩm (<?= count($products) ?>)</h2>
        <a href="<?= FormatHelper::e(app_url('admin/product_form.php')) ?>" class="admin-btn admin-btn-primary btn-sm">
            + Thêm sản phẩm mới
        </a>
    </div>

    <form action="<?= FormatHelper::e(app_url('admin/products.php')) ?>" method="get" class="admin-filter-bar">
        <input type="search" name="q" value="<?= FormatHelper::e($filters['q']) ?>" placeholder="Tìm tên sản phẩm, thương hiệu...">
        <select name="category_id">
            <option value="0">Tất cả danh mục (Cấp 3)</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= (int) $cat['id'] ?>" <?= $filters['category_id'] === (int) $cat['id'] ? 'selected' : '' ?>>
                    <?= FormatHelper::e($cat['parent_l1'] . ' › ' . $cat['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="brand_id">
            <option value="0">Tất cả thương hiệu</option>
            <?php foreach ($brands as $b): ?>
                <option value="<?= (int) $b['id'] ?>" <?= $filters['brand_id'] === (int) $b['id'] ? 'selected' : '' ?>>
                    <?= FormatHelper::e($b['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="visibility">
            <option value="">Tất cả hiển thị</option>
            <option value="visible" <?= $filters['visibility'] === 'visible' ? 'selected' : '' ?>>Đang bán</option>
            <option value="hidden" <?= $filters['visibility'] === 'hidden' ? 'selected' : '' ?>>Đang ẩn</option>
        </select>
        <button type="submit" class="admin-btn admin-btn-primary admin-btn-sm">Lọc</button>
        <a href="<?= FormatHelper::e(app_url('admin/products.php')) ?>" class="admin-btn admin-btn-outline admin-btn-sm">Đặt lại</a>
    </form>

    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Sản phẩm</th>
                    <th>Danh mục</th>
                    <th class="num">Giá từ</th>
                    <th class="num">Biến thể / Tồn</th>
                    <th>Phát sinh đơn</th>
                    <th>Hiển thị</th>
                    <th class="num">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($products)): ?>
                    <tr><td colspan="7" class="admin-empty">Chưa có sản phẩm nào phù hợp.</td></tr>
                <?php else: ?>
                    <?php foreach ($products as $p): ?>
                        <?php
                        $imgUrl = app_url(!empty($p['primary_image']) ? (string) $p['primary_image'] : 'uploads/products/prod_cream.jpg');
                        $hasOrders = ((int) $p['order_item_count']) > 0;
                        $isHidden  = !empty($p['is_hidden']);
                        ?>
                        <tr data-product-row="<?= (int) $p['id'] ?>">
                            <td>
                                <div class="admin-prod-cell">
                                    <img src="<?= FormatHelper::e($imgUrl) ?>" alt="" class="admin-prod-thumb">
                                    <div>
                                        <strong><?= FormatHelper::e((string) $p['name']) ?></strong>
                                        <div class="admin-sub-cell"><?= FormatHelper::e((string) $p['brand_name']) ?> · #<?= (int) $p['id'] ?></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div><?= FormatHelper::e((string) $p['category_name']) ?></div>
                                <div class="admin-sub-cell"><?= FormatHelper::e(FormatHelper::productTypeLabel((string) $p['product_type'])) ?></div>
                            </td>
                            <td class="num"><strong><?= FormatHelper::money((float) $p['min_price']) ?></strong></td>
                            <td class="num">
                                <div><?= (int) $p['variant_count'] ?> phiên bản</div>
                                <div class="admin-sub-cell <?= (int) $p['total_stock'] <= 5 ? 'text-danger' : '' ?>">
                                    Tồn: <?= (int) $p['total_stock'] ?>
                                </div>
                            </td>
                            <td>
                                <?php if ($hasOrders): ?>
                                    <span class="admin-badge badge-info">Đã bán (<?= (int) $p['order_item_count'] ?>)</span>
                                <?php else: ?>
                                    <span class="admin-badge badge-neutral">Chưa bán</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="admin-badge <?= $isHidden ? 'badge-warning' : 'badge-success' ?>" data-vis-badge="<?= (int) $p['id'] ?>">
                                    <?= $isHidden ? 'Đang ẩn' : 'Đang bán' ?>
                                </span>
                            </td>
                            <td class="num">
                                <div class="admin-row-actions">
                                    <a href="<?= FormatHelper::e(app_url('admin/product_form.php?id=' . (int) $p['id'])) ?>" class="admin-btn admin-btn-outline admin-btn-xs">
                                        Sửa
                                    </a>
                                    <?php if ($isHidden): ?>
                                        <button type="button" class="admin-btn admin-btn-primary admin-btn-xs" data-toggle-vis="<?= (int) $p['id'] ?>">
                                            Hiện lại
                                        </button>
                                    <?php endif; ?>
                                    <button
                                        type="button"
                                        class="admin-btn admin-btn-danger admin-btn-xs"
                                        data-delete-product="<?= (int) $p['id'] ?>"
                                        data-product-name="<?= FormatHelper::e((string) $p['name']) ?>"
                                    >
                                        <?= $hasOrders ? 'Ẩn SP' : 'Xoá' ?>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<script>
(function () {
  var baseUrl = document.body.dataset.baseUrl || '';
  var apiUrl = baseUrl + '/api/admin_product_delete.php';
  var alertBox = document.getElementById('productActionAlert');

  function getCsrf() {
    var m = document.querySelector('meta[name="csrf-admin"]');
    return m ? m.getAttribute('content') || '' : '';
  }

  function showAlert(msg, ok) {
    if (!alertBox) return;
    alertBox.textContent = msg;
    alertBox.className = 'admin-alert ' + (ok ? 'admin-alert-success' : 'admin-alert-error');
    alertBox.hidden = false;
  }

  async function callApi(payload) {
    var res = await fetch(apiUrl, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-Token': getCsrf()
      },
      credentials: 'same-origin',
      body: JSON.stringify(payload)
    });
    return await res.json();
  }

  document.addEventListener('click', async function (e) {
    var delBtn = e.target.closest('[data-delete-product]');
    if (delBtn) {
      var pid = parseInt(delBtn.getAttribute('data-delete-product') || '0', 10);
      var pname = delBtn.getAttribute('data-product-name') || '';
      if (!window.confirm('Bạn muốn thực hiện xoá/ẩn sản phẩm "' + pname + '"?')) return;

      try {
        var data = await callApi({ action: 'delete', product_id: pid, confirmed: false });
        if (!data.ok) {
          showAlert(data.message || 'Thao tác thất bại.', false);
          return;
        }
        if (data.needs_confirm) {
          // Bước xác nhận lần 2 cho sản phẩm chưa bán trước khi xoá vĩnh viễn (Rubric T5.5)
          if (!window.confirm(data.message)) return;
          var data2 = await callApi({ action: 'delete', product_id: pid, confirmed: true });
          showAlert(data2.message || 'Đã xoá sản phẩm.', !!data2.ok);
          if (data2.ok && data2.action === 'deleted') {
            var row = document.querySelector('[data-product-row="' + pid + '"]');
            if (row) row.remove();
          }
          return;
        }
        if (data.action === 'hidden') {
          showAlert(data.message, true);
          window.location.reload();
        }
      } catch (err) {
        showAlert('Lỗi kết nối máy chủ.', false);
      }
      return;
    }

    var visBtn = e.target.closest('[data-toggle-vis]');
    if (visBtn) {
      var vpid = parseInt(visBtn.getAttribute('data-toggle-vis') || '0', 10);
      try {
        var r = await callApi({ action: 'toggle_visibility', product_id: vpid });
        showAlert(r.message || 'Đã cập nhật hiển thị.', !!r.ok);
        if (r.ok) window.location.reload();
      } catch (err) {
        showAlert('Lỗi kết nối máy chủ.', false);
      }
    }
  });
})();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>

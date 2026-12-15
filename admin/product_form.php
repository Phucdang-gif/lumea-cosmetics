<?php

declare(strict_types=1);

use App\Helpers\CsrfHelper;
use App\Helpers\FormatHelper;
use App\Services\ProductAdminService;

require_once __DIR__ . '/includes/auth_guard.php';

$currentAdmin = require_admin_page();
$prodService  = new ProductAdminService(get_pdo());

$editId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit = $editId > 0;

$categories      = $prodService->getLevel3Categories();
$brands          = $prodService->getBrands();
$concernsGrouped = $prodService->getConcernsGrouped();

$errorMessage = '';
$fieldErrors  = [];

// Giá trị mặc định cho form
$productData = [
    'id'             => 0,
    'name'           => '',
    'brand_id'       => (int) ($brands[0]['id'] ?? 0),
    'category_id'    => (int) ($categories[0]['id'] ?? 0),
    'product_type'   => (string) ($categories[0]['product_type'] ?? 'skincare'),
    'origin_country' => '',
    'pao_months'     => '',
    'description'    => '',
    'ingredients'    => '',
    'is_hidden'      => 0,
];
$selectedConcerns = [];
$specsData        = [];
$variantsData     = [
    [
        'id'           => 0,
        'variant_name' => '',
        'sku'          => '',
        'shade_hex'    => '',
        'price'        => '',
        'sale_price'   => '',
        'stock'        => 10,
        'batch_no'     => '',
        'expiry_date'  => '',
    ],
];
$existingImagePath = null;

if ($isEdit) {
    $loaded = $prodService->getProductForEdit($editId);
    if ($loaded === null) {
        header('Location: ' . app_url('admin/products.php'));
        exit;
    }
    $p = $loaded['product'];
    $productData = [
        'id'             => (int) $p['id'],
        'name'           => (string) $p['name'],
        'brand_id'       => (int) $p['brand_id'],
        'category_id'    => (int) $p['category_id'],
        'product_type'   => (string) $p['product_type'],
        'origin_country' => (string) ($p['origin_country'] ?? ''),
        'pao_months'     => $p['pao_months'] !== null ? (string) $p['pao_months'] : '',
        'description'    => (string) ($p['description'] ?? ''),
        'ingredients'    => (string) ($p['ingredients'] ?? ''),
        'is_hidden'      => (int) $p['is_hidden'],
    ];
    $selectedConcerns  = $loaded['concern_ids'];
    $specsData         = $loaded['specs'];
    $variantsData      = !empty($loaded['variants']) ? $loaded['variants'] : $variantsData;
    $existingImagePath = $loaded['primary_image']['image_path'] ?? null;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!CsrfHelper::verifyRequest('admin_product_form')) {
        $errorMessage = 'Phiên làm việc đã hết hạn. Vui lòng thử lại.';
    } else {
        $res = $prodService->saveProduct(
            $isEdit ? $editId : null,
            $_POST,
            $_FILES['product_image'] ?? null
        );

        if ($res['ok']) {
            $_SESSION['_admin_prod_flash'] = $res['message'];
            header('Location: ' . app_url('admin/products.php'));
            exit;
        }

        $errorMessage = $res['message'];
        $fieldErrors  = $res['errors'] ?? [];

        // Giữ lại dữ liệu người dùng vừa nhập
        $productData['name']           = trim((string) ($_POST['name'] ?? ''));
        $productData['brand_id']       = (int) ($_POST['brand_id'] ?? 0);
        $productData['category_id']    = (int) ($_POST['category_id'] ?? 0);
        $productData['origin_country'] = trim((string) ($_POST['origin_country'] ?? ''));
        $productData['pao_months']     = trim((string) ($_POST['pao_months'] ?? ''));
        $productData['description']    = trim((string) ($_POST['description'] ?? ''));
        $productData['ingredients']    = trim((string) ($_POST['ingredients'] ?? ''));
        $productData['is_hidden']      = !empty($_POST['is_hidden']) ? 1 : 0;
        $selectedConcerns              = array_map('intval', (array) ($_POST['concern_ids'] ?? []));
        if (!empty($_POST['variants']) && is_array($_POST['variants'])) {
            $variantsData = array_values($_POST['variants']);
        }
        foreach ($categories as $c) {
            if ((int) $c['id'] === $productData['category_id']) {
                $productData['product_type'] = (string) $c['product_type'];
                break;
            }
        }
    }
}

$previewUrl = $existingImagePath ? app_url($existingImagePath) : '';

$adminPageTitle  = $isEdit ? 'Sửa sản phẩm #' . $editId : 'Thêm sản phẩm mới';
$adminActiveMenu = 'products';
require __DIR__ . '/includes/header.php';
?>

<div style="margin-bottom:14px;">
    <a href="<?= FormatHelper::e(app_url('admin/products.php')) ?>" class="admin-btn admin-btn-outline admin-btn-sm">
        ← Quay lại danh sách sản phẩm
    </a>
</div>

<?php if ($errorMessage !== ''): ?>
    <div class="admin-alert admin-alert-error"><?= FormatHelper::e($errorMessage) ?></div>
<?php endif; ?>

<form
    action="<?= FormatHelper::e(app_url('admin/product_form.php' . ($isEdit ? '?id=' . $editId : ''))) ?>"
    method="post"
    enctype="multipart/form-data"
    class="admin-form"
    novalidate
>
    <?= CsrfHelper::input('admin_product_form') ?>

    <div class="admin-form-grid">
        <!-- Cột trái: Thông tin chính + EER Specs + Biến thể -->
        <div class="admin-form-main">
            <section class="admin-card">
                <div class="admin-card-head">
                    <h2>1. Thông tin cơ bản &amp; Phân loại</h2>
                </div>

                <div class="admin-field">
                    <label for="pName">Tên sản phẩm *</label>
                    <input type="text" id="pName" name="name" value="<?= FormatHelper::e($productData['name']) ?>" required>
                    <?php if (isset($fieldErrors['name'])): ?><small class="admin-err"><?= FormatHelper::e($fieldErrors['name']) ?></small><?php endif; ?>
                </div>

                <div class="admin-grid-2">
                    <div class="admin-field">
                        <label for="pCategory">Danh mục (Cấp 3) *</label>
                        <select id="pCategory" name="category_id" required>
                            <?php foreach ($categories as $cat): ?>
                                <option
                                    value="<?= (int) $cat['id'] ?>"
                                    data-product-type="<?= FormatHelper::e((string) $cat['product_type']) ?>"
                                    <?= $productData['category_id'] === (int) $cat['id'] ? 'selected' : '' ?>
                                >
                                    <?= FormatHelper::e($cat['parent_l1'] . ' › ' . $cat['parent_l2'] . ' › ' . $cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($fieldErrors['category_id'])): ?><small class="admin-err"><?= FormatHelper::e($fieldErrors['category_id']) ?></small><?php endif; ?>
                    </div>

                    <div class="admin-field">
                        <label for="pBrand">Thương hiệu *</label>
                        <select id="pBrand" name="brand_id" required>
                            <?php foreach ($brands as $b): ?>
                                <option value="<?= (int) $b['id'] ?>" <?= $productData['brand_id'] === (int) $b['id'] ? 'selected' : '' ?>>
                                    <?= FormatHelper::e((string) $b['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($fieldErrors['brand_id'])): ?><small class="admin-err"><?= FormatHelper::e($fieldErrors['brand_id']) ?></small><?php endif; ?>
                    </div>
                </div>

                <div class="admin-grid-2">
                    <div class="admin-field">
                        <label for="pOrigin">Xuất xứ</label>
                        <input type="text" id="pOrigin" name="origin_country" value="<?= FormatHelper::e($productData['origin_country']) ?>" placeholder="Pháp, Hàn Quốc, Nhật Bản...">
                    </div>
                    <div class="admin-field">
                        <label for="pPao">Hạn dùng sau mở nắp (PAO — tháng)</label>
                        <input type="number" id="pPao" name="pao_months" min="0" value="<?= FormatHelper::e($productData['pao_months']) ?>" placeholder="12">
                    </div>
                </div>

                <div class="admin-field">
                    <label for="pDesc">Mô tả sản phẩm</label>
                    <textarea id="pDesc" name="description" rows="4" placeholder="Công dụng nổi bật, hướng dẫn sử dụng..."><?= FormatHelper::e($productData['description']) ?></textarea>
                </div>

                <div class="admin-field">
                    <label for="pIng">Bảng thành phần</label>
                    <textarea id="pIng" name="ingredients" rows="3" placeholder="Aqua, Niacinamide, Glycerin..."><?= FormatHelper::e($productData['ingredients']) ?></textarea>
                </div>
            </section>

            <!-- 2. Thông số đặc thù theo ngành hàng (EER Subtype) -->
            <section class="admin-card">
                <div class="admin-card-head">
                    <h2>2. Thông số đặc thù theo ngành hàng</h2>
                    <span class="admin-badge badge-info" id="activeTypeBadge"><?= FormatHelper::e(FormatHelper::productTypeLabel($productData['product_type'])) ?></span>
                </div>

                <div class="spec-panel" data-spec-type="skincare" <?= $productData['product_type'] === 'skincare' ? '' : 'hidden' ?>>
                    <div class="admin-grid-3">
                        <div class="admin-field">
                            <label>Hoạt chất chính</label>
                            <input type="text" name="spec_key_ingredients" value="<?= FormatHelper::e((string) ($specsData['key_ingredients'] ?? '')) ?>" placeholder="Niacinamide 10%, Zinc 1%...">
                        </div>
                        <div class="admin-field">
                            <label>Chỉ số chống nắng (SPF)</label>
                            <input type="text" name="spec_spf_rating" value="<?= FormatHelper::e((string) ($specsData['spf_rating'] ?? '')) ?>" placeholder="SPF50+ PA++++">
                        </div>
                        <div class="admin-field">
                            <label>Thời điểm sử dụng</label>
                            <input type="text" name="spec_usage_time" value="<?= FormatHelper::e((string) ($specsData['usage_time'] ?? '')) ?>" placeholder="Sáng & Tối">
                        </div>
                    </div>
                </div>

                <div class="spec-panel" data-spec-type="makeup" <?= $productData['product_type'] === 'makeup' ? '' : 'hidden' ?>>
                    <div class="admin-grid-2">
                        <div class="admin-field">
                            <label>Hiệu ứng (Finish)</label>
                            <input type="text" name="spec_finish_type" value="<?= FormatHelper::e((string) ($specsData['finish_type'] ?? '')) ?>" placeholder="Lì mịn (Matte), Căng bóng (Dewy)...">
                        </div>
                        <div class="admin-field" style="justify-content:flex-end;">
                            <label class="admin-checkbox">
                                <input type="checkbox" name="spec_is_waterproof" value="1" <?= !empty($specsData['is_waterproof']) ? 'checked' : '' ?>>
                                <span>Chống nước / Lâu trôi</span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="spec-panel" data-spec-type="fragrance" <?= $productData['product_type'] === 'fragrance' ? '' : 'hidden' ?>>
                    <div class="admin-grid-2">
                        <div class="admin-field">
                            <label>Nồng độ tinh dầu</label>
                            <?php $curConc = (string) ($specsData['concentration'] ?? 'EDP'); ?>
                            <select name="spec_concentration">
                                <?php foreach (['EDT', 'EDP', 'Parfum', 'Cologne'] as $cOpt): ?>
                                    <option value="<?= $cOpt ?>" <?= $curConc === $cOpt ? 'selected' : '' ?>><?= $cOpt ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="admin-field">
                            <label>Giới tính / Phong cách</label>
                            <?php $curGen = (string) ($specsData['gender_target'] ?? 'unisex'); ?>
                            <select name="spec_gender_target">
                                <option value="female" <?= $curGen === 'female' ? 'selected' : '' ?>>Nữ</option>
                                <option value="male" <?= $curGen === 'male' ? 'selected' : '' ?>>Nam</option>
                                <option value="unisex" <?= $curGen === 'unisex' ? 'selected' : '' ?>>Unisex</option>
                            </select>
                        </div>
                    </div>
                    <div class="admin-grid-3">
                        <div class="admin-field">
                            <label>Hương đầu</label>
                            <input type="text" name="spec_top_notes" value="<?= FormatHelper::e((string) ($specsData['top_notes'] ?? '')) ?>">
                        </div>
                        <div class="admin-field">
                            <label>Hương giữa</label>
                            <input type="text" name="spec_heart_notes" value="<?= FormatHelper::e((string) ($specsData['heart_notes'] ?? '')) ?>">
                        </div>
                        <div class="admin-field">
                            <label>Hương cuối</label>
                            <input type="text" name="spec_base_notes" value="<?= FormatHelper::e((string) ($specsData['base_notes'] ?? '')) ?>">
                        </div>
                    </div>
                </div>

                <div class="spec-panel" data-spec-type="hair" <?= $productData['product_type'] === 'hair' ? '' : 'hidden' ?>>
                    <div class="admin-grid-2">
                        <div class="admin-field">
                            <label>Loại tóc phù hợp</label>
                            <input type="text" name="spec_hair_type" value="<?= FormatHelper::e((string) ($specsData['hair_type'] ?? '')) ?>" placeholder="Tóc yếu, dễ gãy rụng...">
                        </div>
                        <div class="admin-field" style="justify-content:flex-end;">
                            <label class="admin-checkbox">
                                <input type="checkbox" name="spec_is_sulfate_free" value="1" <?= !empty($specsData['is_sulfate_free']) ? 'checked' : '' ?>>
                                <span>Không chứa Sulfate (Sulfate-free)</span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="spec-panel" data-spec-type="tools" <?= $productData['product_type'] === 'tools' ? '' : 'hidden' ?>>
                    <div class="admin-grid-3">
                        <div class="admin-field">
                            <label>Chất liệu</label>
                            <input type="text" name="spec_material" value="<?= FormatHelper::e((string) ($specsData['material'] ?? '')) ?>">
                        </div>
                        <div class="admin-field">
                            <label>Nguồn điện</label>
                            <input type="text" name="spec_power_source" value="<?= FormatHelper::e((string) ($specsData['power_source'] ?? '')) ?>" placeholder="Pin sạc USB / Thủ công">
                        </div>
                        <div class="admin-field">
                            <label>Bảo hành (tháng)</label>
                            <input type="number" name="spec_warranty_months" min="0" value="<?= FormatHelper::e((string) ($specsData['warranty_months'] ?? '')) ?>">
                        </div>
                    </div>
                </div>

                <div class="spec-panel" data-spec-type="body" <?= $productData['product_type'] === 'body' ? '' : 'hidden' ?>>
                    <p class="admin-sub-cell" style="margin:0;">Nhóm Chăm sóc cơ thể dùng trực tiếp thông tin cơ bản và thành phần, không có bảng thông số đặc thù riêng.</p>
                </div>
            </section>

            <!-- 3. Biến thể (SKU, Giá, Tồn kho, Số lô, HSD) -->
            <section class="admin-card">
                <div class="admin-card-head">
                    <h2>3. Biến thể sản phẩm (Phiên bản / Dung tích / Màu sắc) *</h2>
                    <button type="button" class="admin-btn admin-btn-outline admin-btn-xs" id="addVariantRowBtn">+ Thêm biến thể</button>
                </div>
                <?php if (isset($fieldErrors['variants'])): ?>
                    <div class="admin-alert admin-alert-error"><?= FormatHelper::e($fieldErrors['variants']) ?></div>
                <?php endif; ?>

                <div id="variantsContainer" class="admin-variants-list">
                    <?php foreach ($variantsData as $idx => $v): ?>
                        <div class="admin-variant-row" data-variant-row>
                            <input type="hidden" name="variants[<?= $idx ?>][id]" value="<?= (int) ($v['id'] ?? 0) ?>">
                            <div class="admin-grid-3">
                                <div class="admin-field">
                                    <label>Tên phiên bản *</label>
                                    <input type="text" name="variants[<?= $idx ?>][variant_name]" value="<?= FormatHelper::e((string) ($v['variant_name'] ?? '')) ?>" placeholder="Chai 200ml / #Daffodil" required>
                                </div>
                                <div class="admin-field">
                                    <label>Mã SKU *</label>
                                    <input type="text" name="variants[<?= $idx ?>][sku]" value="<?= FormatHelper::e((string) ($v['sku'] ?? '')) ?>" placeholder="LRP-EFF-200" required>
                                </div>
                                <div class="admin-field">
                                    <label>Mã màu (tuỳ chọn)</label>
                                    <input type="text" name="variants[<?= $idx ?>][shade_hex]" value="<?= FormatHelper::e((string) ($v['shade_hex'] ?? '')) ?>" placeholder="#B0413E">
                                </div>
                            </div>
                            <div class="admin-grid-4">
                                <div class="admin-field">
                                    <label>Giá gốc (VNĐ) *</label>
                                    <input type="number" name="variants[<?= $idx ?>][price]" min="1000" step="1000" value="<?= FormatHelper::e((string) ($v['price'] ?? '')) ?>" required>
                                </div>
                                <div class="admin-field">
                                    <label>Giá khuyến mãi</label>
                                    <input type="number" name="variants[<?= $idx ?>][sale_price]" min="0" step="1000" value="<?= FormatHelper::e((string) ($v['sale_price'] ?? '')) ?>">
                                </div>
                                <div class="admin-field">
                                    <label>Tồn kho *</label>
                                    <input type="number" name="variants[<?= $idx ?>][stock]" min="0" value="<?= FormatHelper::e((string) ($v['stock'] ?? 0)) ?>" required>
                                </div>
                                <div class="admin-field">
                                    <label>Số lô / HSD</label>
                                    <div style="display:flex; gap:6px;">
                                        <input type="text" name="variants[<?= $idx ?>][batch_no]" value="<?= FormatHelper::e((string) ($v['batch_no'] ?? '')) ?>" placeholder="Số lô">
                                        <input type="date" name="variants[<?= $idx ?>][expiry_date]" value="<?= FormatHelper::e((string) ($v['expiry_date'] ?? '')) ?>">
                                    </div>
                                </div>
                            </div>
                            <?php if ($idx > 0): ?>
                                <button type="button" class="admin-btn admin-btn-danger admin-btn-xs" data-remove-variant-row>Xoá biến thể này</button>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        </div>

        <!-- Cột phải: Ảnh đại diện (Upload + Preview) + Tình trạng phù hợp + Lưu -->
        <div class="admin-form-side">
            <section class="admin-card">
                <div class="admin-card-head">
                    <h2>Ảnh sản phẩm</h2>
                </div>

                <div class="admin-image-preview-box">
                    <img
                        id="productImagePreview"
                        src="<?= FormatHelper::e($previewUrl) ?>"
                        alt="Xem trước ảnh sản phẩm"
                        <?= $previewUrl === '' ? 'hidden' : '' ?>
                    >
                    <span id="productImagePlaceholder" <?= $previewUrl !== '' ? 'hidden' : '' ?>>
                        Chưa chọn ảnh (xem trước tại đây)
                    </span>
                </div>

                <div class="admin-field" style="margin-top:12px;">
                    <label for="productImageInput">Chọn ảnh (JPG, PNG, WEBP, SVG — tối đa 5MB)</label>
                    <input type="file" id="productImageInput" name="product_image" accept=".jpg,.jpeg,.png,.webp,.svg,image/*">
                    <?php if ($isEdit && $existingImagePath): ?>
                        <small class="admin-sub-cell">Để trống nếu muốn giữ nguyên ảnh hiện tại.</small>
                    <?php endif; ?>
                    <?php if (isset($fieldErrors['product_image'])): ?><small class="admin-err"><?= FormatHelper::e($fieldErrors['product_image']) ?></small><?php endif; ?>
                </div>
            </section>

            <section class="admin-card">
                <div class="admin-card-head">
                    <h2>Tình trạng phù hợp (Concerns)</h2>
                </div>
                <div class="admin-concerns-box">
                    <?php foreach ($concernsGrouped as $grp => $rows): ?>
                        <div class="admin-concern-group">
                            <strong><?= FormatHelper::e(FormatHelper::concernGroupLabel($grp)) ?></strong>
                            <?php foreach ($rows as $c): ?>
                                <label class="admin-checkbox">
                                    <input
                                        type="checkbox"
                                        name="concern_ids[]"
                                        value="<?= (int) $c['id'] ?>"
                                        <?= in_array((int) $c['id'], $selectedConcerns, true) ? 'checked' : '' ?>
                                    >
                                    <span><?= FormatHelper::e((string) $c['name']) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="admin-card">
                <label class="admin-checkbox" style="margin-bottom:14px;">
                    <input type="checkbox" name="is_hidden" value="1" <?= !empty($productData['is_hidden']) ? 'checked' : '' ?>>
                    <span>Ẩn sản phẩm khỏi cửa hàng</span>
                </label>

                <button type="submit" class="admin-btn admin-btn-primary admin-btn-block">
                    <?= $isEdit ? 'Lưu cập nhật sản phẩm' : 'Thêm sản phẩm' ?>
                </button>
            </section>
        </div>
    </div>
</form>

<script>
(function () {
  // 1. Preview ảnh trước khi lưu (Rubric T5.3 & T5.4)
  var fileInput = document.getElementById('productImageInput');
  var previewImg = document.getElementById('productImagePreview');
  var placeholder = document.getElementById('productImagePlaceholder');

  if (fileInput && previewImg) {
    fileInput.addEventListener('change', function () {
      var file = fileInput.files && fileInput.files[0];
      if (!file) return;
      var reader = new FileReader();
      reader.onload = function (ev) {
        previewImg.src = ev.target.result;
        previewImg.hidden = false;
        if (placeholder) placeholder.hidden = true;
      };
      reader.readAsDataURL(file);
    });
  }

  // 2. Tự động đổi bảng EER specs khi chọn danh mục cấp 3 khác ngành hàng
  var catSelect = document.getElementById('pCategory');
  var typeBadge = document.getElementById('activeTypeBadge');
  var typeLabels = {
    skincare: 'Chăm sóc da',
    makeup: 'Trang điểm',
    body: 'Chăm sóc cơ thể',
    hair: 'Chăm sóc tóc',
    fragrance: 'Nước hoa',
    tools: 'Dụng cụ & Phụ kiện'
  };

  function syncSpecPanels() {
    if (!catSelect) return;
    var opt = catSelect.options[catSelect.selectedIndex];
    var ptype = opt ? (opt.getAttribute('data-product-type') || 'skincare') : 'skincare';
    document.querySelectorAll('[data-spec-type]').forEach(function (el) {
      el.hidden = (el.getAttribute('data-spec-type') !== ptype);
    });
    if (typeBadge) typeBadge.textContent = typeLabels[ptype] || ptype;
  }

  if (catSelect) {
    catSelect.addEventListener('change', syncSpecPanels);
    syncSpecPanels();
  }

  // 3. Thêm / xoá dòng biến thể động
  var addBtn = document.getElementById('addVariantRowBtn');
  var container = document.getElementById('variantsContainer');
  var nextIndex = container ? container.querySelectorAll('[data-variant-row]').length : 1;

  if (addBtn && container) {
    addBtn.addEventListener('click', function () {
      var idx = nextIndex++;
      var div = document.createElement('div');
      div.className = 'admin-variant-row';
      div.setAttribute('data-variant-row', '');
      div.innerHTML =
        '<input type="hidden" name="variants[' + idx + '][id]" value="0">' +
        '<div class="admin-grid-3">' +
          '<div class="admin-field"><label>Tên phiên bản *</label><input type="text" name="variants[' + idx + '][variant_name]" required></div>' +
          '<div class="admin-field"><label>Mã SKU *</label><input type="text" name="variants[' + idx + '][sku]" required></div>' +
          '<div class="admin-field"><label>Mã màu (tuỳ chọn)</label><input type="text" name="variants[' + idx + '][shade_hex]" placeholder="#B0413E"></div>' +
        '</div>' +
        '<div class="admin-grid-4">' +
          '<div class="admin-field"><label>Giá gốc (VNĐ) *</label><input type="number" name="variants[' + idx + '][price]" min="1000" step="1000" required></div>' +
          '<div class="admin-field"><label>Giá khuyến mãi</label><input type="number" name="variants[' + idx + '][sale_price]" min="0" step="1000"></div>' +
          '<div class="admin-field"><label>Tồn kho *</label><input type="number" name="variants[' + idx + '][stock]" min="0" value="10" required></div>' +
          '<div class="admin-field"><label>Số lô / HSD</label><div style="display:flex; gap:6px;"><input type="text" name="variants[' + idx + '][batch_no]" placeholder="Số lô"><input type="date" name="variants[' + idx + '][expiry_date]"></div></div>' +
        '</div>' +
        '<button type="button" class="admin-btn admin-btn-danger admin-btn-xs" data-remove-variant-row>Xoá biến thể này</button>';
      container.appendChild(div);
    });

    container.addEventListener('click', function (e) {
      var rm = e.target.closest('[data-remove-variant-row]');
      if (rm) {
        var row = rm.closest('[data-variant-row]');
        if (row) row.remove();
      }
    });
  }
})();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>

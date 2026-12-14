<?php

declare(strict_types=1);

use App\Entities\FragranceProduct;
use App\Entities\HairProduct;
use App\Entities\MakeupProduct;
use App\Entities\SkincareProduct;
use App\Entities\ToolProduct;
use App\Helpers\FormatHelper;
use App\Services\CatalogService;

require_once __DIR__ . '/config/database.php';

$catalogService = new CatalogService(get_pdo());
$productId      = (int) ($_GET['id'] ?? 0);
$detail         = $productId > 0 ? $catalogService->getProductDetail($productId) : null;

if ($detail === null) {
    http_response_code(404);
    $pageTitle = 'Không tìm thấy sản phẩm';
    require __DIR__ . '/includes/header.php';
    ?>
    <section class="section">
        <div class="container">
            <div class="empty-state">
                <h1>Không tìm thấy sản phẩm</h1>
                <p style="color:var(--text-muted); margin-bottom:16px;">Sản phẩm này không tồn tại hoặc hiện đang tạm ẩn.</p>
                <a href="<?= FormatHelper::e(app_url('category.php')) ?>" class="btn btn-primary btn-sm">Quay lại cửa hàng</a>
            </div>
        </div>
    </section>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

$product         = $detail['product'];
$breadcrumb      = $detail['category_breadcrumb'];
$reviews         = $detail['reviews'];
$ratingBreakdown = $detail['rating_breakdown'] ?? [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
$related         = $detail['related'];
$variants        = $product->getVariants();
$images          = $product->getImages();
$concerns        = $product->getConcerns();

$firstVariant = $variants[0] ?? null;
$primaryImg   = $product->getPrimaryImage($firstVariant ? $firstVariant->getId() : null);
$mainImgUrl   = app_url($primaryImg ? $primaryImg->getImagePath() : 'uploads/products/prod_cream.jpg');

$initEffPrice = $firstVariant ? $firstVariant->getEffectivePrice() : $product->getMinPrice();
$initOrigPrice = $firstVariant ? $firstVariant->getPrice() : $product->getMinPrice();
$initDiscount = FormatHelper::discountPercent($initOrigPrice, $initEffPrice);

// Xây dựng thông số đặc thù EER theo subtype
$specRows = [];
$specRows[] = ['Ngành hàng', FormatHelper::productTypeLabel($product->getProductType())];
if ($product->getOriginCountry()) {
    $specRows[] = ['Xuất xứ', $product->getOriginCountry()];
}
if ($product->getPaoMonths() !== null) {
    $specRows[] = ['Hạn dùng sau mở nắp (PAO)', $product->getPaoMonths() . ' tháng'];
}

if ($product instanceof SkincareProduct) {
    if ($product->getKeyIngredients()) $specRows[] = ['Hoạt chất chính', $product->getKeyIngredients()];
    if ($product->getSpfRating())      $specRows[] = ['Chỉ số chống nắng', $product->getSpfRating()];
    if ($product->getUsageTime())      $specRows[] = ['Thời điểm sử dụng', $product->getUsageTime()];
} elseif ($product instanceof MakeupProduct) {
    if ($product->getFinishType()) $specRows[] = ['Hiệu ứng lớp nền/son', $product->getFinishType()];
    $specRows[] = ['Chống nước / Lâu trôi', $product->isWaterproof() ? 'Có' : 'Không'];
} elseif ($product instanceof FragranceProduct) {
    $specRows[] = ['Nồng độ tinh dầu', $product->getConcentration()];
    $genderMap = ['female' => 'Nữ', 'male' => 'Nam', 'unisex' => 'Unisex'];
    $specRows[] = ['Phong cách / Giới tính', $genderMap[$product->getGenderTarget()] ?? 'Unisex'];
    if ($product->getTopNotes())   $specRows[] = ['Hương đầu', $product->getTopNotes()];
    if ($product->getHeartNotes()) $specRows[] = ['Hương giữa', $product->getHeartNotes()];
    if ($product->getBaseNotes())  $specRows[] = ['Hương cuối', $product->getBaseNotes()];
} elseif ($product instanceof HairProduct) {
    if ($product->getHairType()) $specRows[] = ['Phù hợp loại tóc', $product->getHairType()];
    $specRows[] = ['Không chứa Sulfate', $product->isSulfateFree() ? 'Có (Sulfate-free)' : 'Không'];
} elseif ($product instanceof ToolProduct) {
    if ($product->getMaterial())    $specRows[] = ['Chất liệu', $product->getMaterial()];
    if ($product->getPowerSource()) $specRows[] = ['Nguồn điện', $product->getPowerSource()];
    if ($product->getWarrantyMonths() !== null) $specRows[] = ['Bảo hành', $product->getWarrantyMonths() . ' tháng'];
}

$pageTitle = $product->getName();
require __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="<?= FormatHelper::e(app_url('index.php')) ?>">Trang chủ</a>
            <span>/</span>
            <a href="<?= FormatHelper::e(app_url('category.php')) ?>">Cửa hàng</a>
            <?php foreach ($breadcrumb as $bc): ?>
                <span>/</span>
                <a href="<?= FormatHelper::e(app_url('category.php?category_id=' . (int) $bc['id'])) ?>">
                    <?= FormatHelper::e($bc['name']) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="detail-grid">
            <!-- Gallery -->
            <div>
                <div class="gallery-main">
                    <img id="detailMainImage" src="<?= FormatHelper::e($mainImgUrl) ?>" alt="<?= FormatHelper::e($product->getName()) ?>">
                </div>
                <?php if (count($images) > 1): ?>
                    <div class="gallery-thumbs">
                        <?php foreach ($images as $idx => $img): ?>
                            <?php $thumbUrl = app_url($img->getImagePath()); ?>
                            <button
                                type="button"
                                class="thumb-btn <?= $thumbUrl === $mainImgUrl || ($idx === 0 && !$primaryImg) ? 'is-active' : '' ?>"
                                data-gallery-thumb="<?= FormatHelper::e($thumbUrl) ?>"
                            >
                                <img src="<?= FormatHelper::e($thumbUrl) ?>" alt="<?= FormatHelper::e($product->getName()) ?>">
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Info & Variants -->
            <div>
                <div class="detail-brand"><?= FormatHelper::e($product->getBrandName()) ?></div>
                <h1 class="detail-title"><?= FormatHelper::e($product->getName()) ?></h1>

                <div style="display:flex; gap:16px; align-items:center; flex-wrap:wrap; font-size:14px; color:var(--text-muted);">
                    <span class="rating-pill">
                        ★ <?= $product->getRatingAvg() > 0 ? number_format($product->getRatingAvg(), 1) : 'Chưa có đánh giá' ?>
                        <?php if ($product->getReviewCount() > 0): ?>
                            (<?= $product->getReviewCount() ?> đánh giá)
                        <?php endif; ?>
                    </span>
                    <span>Đã bán <?= $product->getSoldCount() ?></span>
                </div>

                <div class="detail-price-box">
                    <strong class="detail-price-now" id="detailPriceNow"><?= FormatHelper::money($initEffPrice) ?></strong>
                    <del class="detail-price-old" id="detailPriceOld" <?= $initDiscount > 0 ? '' : 'hidden' ?>>
                        <?= FormatHelper::money($initOrigPrice) ?>
                    </del>
                    <span class="badge-discount" style="position:static;" id="detailDiscountBadge" <?= $initDiscount > 0 ? '' : 'hidden' ?>>
                        -<?= $initDiscount ?>%
                    </span>
                </div>

                <?php if (!empty($variants)): ?>
                    <div>
                        <strong style="font-size:14px;">Chọn phiên bản / Màu sắc:</strong>
                        <div class="variant-list">
                            <?php foreach ($variants as $idx => $v): ?>
                                <?php
                                $vImg = $product->getPrimaryImage($v->getId());
                                $vImgUrl = $vImg ? app_url($vImg->getImagePath()) : $mainImgUrl;
                                $vEff = $v->getEffectivePrice();
                                $vOrig = $v->getPrice();
                                $vDisc = FormatHelper::discountPercent($vOrig, $vEff);
                                ?>
                                <button
                                    type="button"
                                    class="variant-btn <?= $idx === 0 ? 'is-active' : '' ?>"
                                    data-variant-btn
                                    data-variant-id="<?= $v->getId() ?>"
                                    data-sku="<?= FormatHelper::e($v->getSku()) ?>"
                                    data-stock="<?= $v->getStock() ?>"
                                    data-batch-no="<?= FormatHelper::e($v->getBatchNo() ?? '') ?>"
                                    data-expiry-date="<?= FormatHelper::e($v->getExpiryDate() ?? '') ?>"
                                    data-formatted-effective="<?= FormatHelper::e(FormatHelper::money($vEff)) ?>"
                                    data-formatted-price="<?= FormatHelper::e(FormatHelper::money($vOrig)) ?>"
                                    data-discount-percent="<?= $vDisc ?>"
                                    data-image-url="<?= FormatHelper::e($vImgUrl) ?>"
                                >
                                    <?php if ($v->getShadeHex()): ?>
                                        <span class="swatch-dot" style="background:<?= FormatHelper::e($v->getShadeHex()) ?>"></span>
                                    <?php endif; ?>
                                    <span><?= FormatHelper::e($v->getVariantName()) ?></span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="variant-meta">
                        <span>SKU: <strong id="detailSku"><?= FormatHelper::e($firstVariant->getSku()) ?></strong></span>
                        <span>Tồn kho: <strong id="detailStock"><?= $firstVariant->getStock() > 0 ? 'Còn ' . $firstVariant->getStock() . ' sản phẩm' : 'Tạm hết hàng' ?></strong></span>
                        <span>Số lô: <strong id="detailBatch"><?= FormatHelper::e($firstVariant->getBatchNo() ?: 'Đang cập nhật') ?></strong></span>
                        <span>HSD: <strong id="detailExpiry"><?= FormatHelper::e($firstVariant->getExpiryDate() ?: 'Không áp dụng') ?></strong></span>
                    </div>
                <?php endif; ?>

                <div style="display:flex; gap:12px; flex-wrap:wrap; margin-bottom:20px;">
                    <button
                        type="button"
                        id="detailAddCartBtn"
                        class="btn btn-primary"
                        data-variant-id="<?= $firstVariant ? $firstVariant->getId() : 0 ?>"
                        data-coming-soon="Chức năng Thêm vào giỏ hàng sẽ kích hoạt ở Giai đoạn 4"
                        <?= ($firstVariant && $firstVariant->getStock() <= 0) ? 'disabled' : '' ?>
                    >
                        Thêm vào giỏ hàng
                    </button>
                    <a href="<?= FormatHelper::e(app_url('routine_quiz.php')) ?>" class="btn btn-outline">Kiểm tra độ hợp da</a>
                </div>

                <?php if (!empty($concerns)): ?>
                    <div>
                        <strong style="font-size:14px;">Phù hợp cho tình trạng:</strong>
                        <div class="concern-tags">
                            <?php foreach ($concerns as $c): ?>
                                <a href="<?= FormatHelper::e(app_url('category.php?concern_id[]=' . (int) $c['id'])) ?>" class="concern-chip">
                                    <?= FormatHelper::e($c['name']) ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($product->getDescription()): ?>
                    <div style="margin-top:16px;">
                        <h2 style="font-size:16px; margin:0 0 6px;">Công dụng &amp; Mô tả</h2>
                        <p style="margin:0; color:var(--text-muted);"><?= nl2br(FormatHelper::e($product->getDescription())) ?></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Tabs: Thông số / Thành phần / Đánh giá -->
        <div class="detail-tabs" data-tabs>
            <div class="tab-list" role="tablist">
                <button type="button" class="tab-btn is-active" role="tab" aria-selected="true" data-tab-target="tabSpecs">
                    Thông số chi tiết
                </button>
                <button type="button" class="tab-btn" role="tab" aria-selected="false" data-tab-target="tabIngredients">
                    Bảng thành phần
                </button>
                <button type="button" class="tab-btn" role="tab" aria-selected="false" data-tab-target="tabReviews">
                    Đánh giá (<?= $product->getReviewCount() ?>)
                </button>
            </div>

            <div class="tab-panel" id="tabSpecs" role="tabpanel">
                <table class="specs-table">
                    <tbody>
                        <?php foreach ($specRows as [$label, $val]): ?>
                            <tr>
                                <th><?= FormatHelper::e($label) ?></th>
                                <td><?= FormatHelper::e((string) $val) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="tab-panel" id="tabIngredients" role="tabpanel" hidden>
                <p style="color:var(--text-muted); max-width:74ch; margin:0;">
                    <?= $product->getIngredients()
                        ? nl2br(FormatHelper::e($product->getIngredients()))
                        : 'Sản phẩm thuộc nhóm dụng cụ / phụ kiện hoặc đang cập nhật bảng thành phần chi tiết.' ?>
                </p>
            </div>

            <div class="tab-panel" id="tabReviews" role="tabpanel" hidden>
                <?php $totalRev = max(1, array_sum($ratingBreakdown)); ?>
                <div class="rating-summary">
                    <div class="rating-big">
                        <strong><?= $product->getRatingAvg() > 0 ? number_format($product->getRatingAvg(), 1) : '—' ?></strong>
                        <span><?= $product->getReviewCount() ?> đánh giá xác thực</span>
                    </div>
                    <div class="rating-bars">
                        <?php for ($s = 5; $s >= 1; $s--): ?>
                            <?php
                            $cnt = (int) ($ratingBreakdown[$s] ?? 0);
                            $pct = $product->getReviewCount() > 0 ? round(($cnt / $totalRev) * 100) : 0;
                            ?>
                            <div class="rating-bar-row">
                                <span><?= $s ?> ★</span>
                                <div class="rating-bar-track">
                                    <div class="rating-bar-fill" style="width:<?= $pct ?>%"></div>
                                </div>
                                <span><?= $cnt ?></span>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>

                <?php if (empty($reviews)): ?>
                    <p style="color:var(--text-muted);">Chưa có đánh giá nào cho sản phẩm này.</p>
                <?php else: ?>
                    <?php foreach ($reviews as $rev): ?>
                        <div class="review-item">
                            <div style="display:flex; justify-content:space-between; margin-bottom:4px;">
                                <strong><?= FormatHelper::e($rev['full_name']) ?></strong>
                                <span class="rating-pill"><?= str_repeat('★', (int) $rev['rating']) ?></span>
                            </div>
                            <p style="margin:0; color:var(--text-muted); font-size:14px;">
                                <?= FormatHelper::e($rev['comment'] ?? '') ?>
                            </p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($related)): ?>
            <div style="margin-top:48px;">
                <div class="section-head">
                    <h2 class="section-title">Sản phẩm liên quan</h2>
                    <a href="<?= FormatHelper::e(app_url('category.php?category_id=' . $product->getCategoryId())) ?>" class="section-link">Xem cùng danh mục</a>
                </div>
                <div class="product-grid">
                    <?php foreach ($related as $item): ?>
                        <?php require __DIR__ . '/includes/product_card.php'; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

<?php

declare(strict_types=1);

use App\Helpers\FormatHelper;

/**
 * Partial render thẻ sản phẩm dùng chung (Index, Category, Related, Routine Quiz).
 * Yêu cầu biến $item (mảng kết quả từ CatalogService).
 */
$imgPath = !empty($item['primary_image']) ? (string) $item['primary_image'] : 'uploads/products/prod_cream.svg';
$minPrice = (float) ($item['min_price'] ?? 0);
$origPrice = (float) ($item['original_min_price'] ?? $minPrice);
$discountPct = FormatHelper::discountPercent($origPrice, $minPrice);
$ratingAvg = (float) ($item['rating_avg'] ?? 0);
$reviewCount = (int) ($item['review_count'] ?? 0);
$soldCount = (int) ($item['sold_count'] ?? 0);
$detailUrl = app_url('product_detail.php?id=' . (int) $item['id']);
?>
<article class="product-card">
    <a href="<?= FormatHelper::e($detailUrl) ?>" class="product-thumb-wrap">
        <img
            src="<?= FormatHelper::e(app_url($imgPath)) ?>"
            alt="<?= FormatHelper::e($item['name']) ?>"
            class="product-thumb"
            loading="lazy"
        >
        <?php if ($discountPct > 0): ?>
            <span class="badge-discount">-<?= $discountPct ?>%</span>
        <?php endif; ?>
        <?php if (isset($item['total_stock']) && (int) $item['total_stock'] <= 0): ?>
            <span class="badge-soldout">Tạm hết hàng</span>
        <?php endif; ?>
    </a>
    <div class="product-card-body">
        <div class="product-brand-line">
            <span class="product-brand"><?= FormatHelper::e($item['brand_name'] ?? '') ?></span>
            <?php if (!empty($item['category_name'])): ?>
                <span class="product-cat-tag"><?= FormatHelper::e($item['category_name']) ?></span>
            <?php endif; ?>
        </div>
        <h3 class="product-title">
            <a href="<?= FormatHelper::e($detailUrl) ?>"><?= FormatHelper::e($item['name']) ?></a>
        </h3>
        <div class="product-stats">
            <span class="rating-pill" title="Đánh giá trung bình">
                ★ <?= $ratingAvg > 0 ? number_format($ratingAvg, 1) : 'Mới' ?>
                <?php if ($reviewCount > 0): ?>
                    <em>(<?= $reviewCount ?>)</em>
                <?php endif; ?>
            </span>
            <span class="sold-count">Đã bán <?= $soldCount ?></span>
        </div>
        <div class="product-price-row">
            <strong class="price-current"><?= FormatHelper::money($minPrice) ?></strong>
            <?php if ($discountPct > 0): ?>
                <del class="price-old"><?= FormatHelper::money($origPrice) ?></del>
            <?php endif; ?>
        </div>
    </div>
</article>

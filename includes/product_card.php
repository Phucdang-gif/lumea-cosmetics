<?php

declare(strict_types=1);

use App\Helpers\FormatHelper;

/**
 * Partial render thẻ sản phẩm editorial tối giản (không đóng khung cứng, có swatch biến thể).
 * Yêu cầu biến $item (mảng kết quả từ CatalogService).
 */
$imgPath     = !empty($item['primary_image']) ? (string) $item['primary_image'] : 'uploads/products/prod_cream.jpg';
$minPrice    = (float) ($item['min_price'] ?? 0);
$origPrice   = (float) ($item['original_min_price'] ?? $minPrice);
$discountPct = FormatHelper::discountPercent($origPrice, $minPrice);
$ratingAvg   = (float) ($item['rating_avg'] ?? 0);
$reviewCount = (int) ($item['review_count'] ?? 0);
$soldCount   = (int) ($item['sold_count'] ?? 0);
$shades      = isset($item['shades']) && is_array($item['shades']) ? $item['shades'] : [];
$variantCnt  = (int) ($item['variant_count'] ?? 0);
$detailUrl   = app_url('product_detail.php?id=' . (int) $item['id']);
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
        <span class="card-quick-cta">
            <?= $variantCnt > 1 ? 'Chọn phiên bản (' . $variantCnt . ')' : 'Xem chi tiết' ?>
        </span>
    </a>

    <div class="product-card-body">
        <div class="product-brand-line">
            <span class="product-brand"><?= FormatHelper::e($item['brand_name'] ?? '') ?></span>
            <?php if ($ratingAvg > 0): ?>
                <span class="rating-pill" title="Đánh giá trung bình">
                    ★ <?= number_format($ratingAvg, 1) ?><?php if ($reviewCount > 0): ?> <em>(<?= $reviewCount ?>)</em><?php endif; ?>
                </span>
            <?php endif; ?>
        </div>

        <h3 class="product-title">
            <a href="<?= FormatHelper::e($detailUrl) ?>"><?= FormatHelper::e($item['name']) ?></a>
        </h3>

        <?php if (!empty($shades)): ?>
            <div class="card-swatches" aria-label="Bảng màu biến thể">
                <?php foreach (array_slice($shades, 0, 5) as $sh): ?>
                    <span class="card-swatch-dot" style="background:<?= FormatHelper::e($sh['hex']) ?>" title="<?= FormatHelper::e($sh['name']) ?>"></span>
                <?php endforeach; ?>
                <?php if (count($shades) > 5): ?>
                    <span class="card-swatch-more">+<?= count($shades) - 5 ?></span>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="product-price-row">
            <strong class="price-current"><?= FormatHelper::money($minPrice) ?></strong>
            <?php if ($discountPct > 0): ?>
                <del class="price-old"><?= FormatHelper::money($origPrice) ?></del>
            <?php endif; ?>
            <?php if ($soldCount > 0): ?>
                <span class="sold-count">Đã bán <?= $soldCount ?></span>
            <?php endif; ?>
        </div>
    </div>
</article>

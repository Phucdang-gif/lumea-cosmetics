<?php

declare(strict_types=1);

use App\Helpers\FormatHelper;
use App\Services\CatalogService;

require_once __DIR__ . '/config/database.php';

$catalogService = new CatalogService(get_pdo());
$bestsellers    = $catalogService->getFeaturedProducts('bestseller', 8);
$topRated       = $catalogService->getFeaturedProducts('rating', 4);
$showcase       = array_slice($bestsellers, 0, 3);

$pageTitle = 'Trang chủ';
require __DIR__ . '/includes/header.php';
?>

<section class="hero-section">
    <div class="container hero-grid">
        <div>
            <h1 class="hero-title">Chăm sóc làn da chuẩn khoa học, minh bạch từng thành phần</h1>
            <p class="hero-lead">
                Khám phá mỹ phẩm chính hãng chọn lọc theo từng tình trạng da, tóc, môi và cơ thể. Theo dõi rõ bảng thành phần, số lô và hạn sử dụng trên từng biến thể.
            </p>
            <div class="hero-cta">
                <a href="<?= FormatHelper::e(app_url('category.php')) ?>" class="btn btn-primary">Khám phá sản phẩm</a>
                <a href="<?= FormatHelper::e(app_url('routine_quiz.php')) ?>" class="btn btn-outline">Tư vấn Routine cho bạn</a>
            </div>
        </div>

        <div class="hero-showcase">
            <?php foreach ($showcase as $item): ?>
                <?php $sImg = !empty($item['primary_image']) ? (string) $item['primary_image'] : 'uploads/products/prod_cream.svg'; ?>
                <a href="<?= FormatHelper::e(app_url('product_detail.php?id=' . (int) $item['id'])) ?>" class="hero-mini-card">
                    <img src="<?= FormatHelper::e(app_url($sImg)) ?>" alt="<?= FormatHelper::e($item['name']) ?>">
                    <div>
                        <small><?= FormatHelper::e($item['brand_name']) ?></small>
                        <strong><?= FormatHelper::e($item['name']) ?></strong>
                        <span><?= FormatHelper::money((float) $item['min_price']) ?></span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <h2 class="section-title">Ngành hàng chính</h2>
                <p class="section-subtitle">Duyệt nhanh 6 ngành hàng mỹ phẩm được phân loại theo công dụng và loại sản phẩm cụ thể.</p>
            </div>
            <a href="<?= FormatHelper::e(app_url('category.php')) ?>" class="section-link">Xem tất cả</a>
        </div>

        <div class="cat-strip-grid">
            <?php foreach ($navCategoryTree as $catL1): ?>
                <a href="<?= FormatHelper::e(app_url('category.php?category_id=' . (int) $catL1['id'])) ?>" class="cat-tile">
                    <strong><?= FormatHelper::e($catL1['name']) ?></strong>
                    <span><?= count($catL1['children'] ?? []) ?> nhóm công dụng</span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section-surface">
    <div class="container">
        <div class="section-head">
            <div>
                <h2 class="section-title">Sản phẩm bán chạy</h2>
                <p class="section-subtitle">Những lựa chọn được khách hàng Lumea tin dùng nhiều nhất.</p>
            </div>
            <a href="<?= FormatHelper::e(app_url('category.php?sort=bestseller')) ?>" class="section-link">Xem thêm</a>
        </div>

        <div class="product-grid">
            <?php foreach ($bestsellers as $item): ?>
                <?php require __DIR__ . '/includes/product_card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <h2 class="section-title">Đánh giá cao nhất</h2>
                <p class="section-subtitle">Tổng hợp phản hồi thực tế từ khách hàng đã nhận hàng.</p>
            </div>
            <a href="<?= FormatHelper::e(app_url('category.php?sort=rating')) ?>" class="section-link">Lọc theo đánh giá</a>
        </div>

        <div class="product-grid">
            <?php foreach ($topRated as $item): ?>
                <?php require __DIR__ . '/includes/product_card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="quiz-banner">
            <div>
                <h2>Chưa chắc sản phẩm nào hợp với làn da của bạn?</h2>
                <p>Chọn nhanh tình trạng da, tóc, môi hoặc cơ thể để Lumea đề xuất danh sách sản phẩm phù hợp nhất.</p>
            </div>
            <a href="<?= FormatHelper::e(app_url('routine_quiz.php')) ?>" class="btn">Bắt đầu tư vấn ngay</a>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

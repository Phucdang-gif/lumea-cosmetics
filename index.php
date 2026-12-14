<?php

declare(strict_types=1);

use App\Helpers\FormatHelper;
use App\Services\CatalogService;

require_once __DIR__ . '/config/database.php';

$catalogService = new CatalogService(get_pdo());
$bestsellers    = $catalogService->getFeaturedProducts('bestseller', 8);
$topRated       = $catalogService->getFeaturedProducts('rating', 4);

$pageTitle = 'Trang chủ';
require __DIR__ . '/includes/header.php';
?>

<section class="hero-editorial">
    <div class="container hero-editorial-grid">
        <div class="hero-editorial-copy">
            <h1 class="hero-title">Chăm sóc làn da chuẩn khoa học, minh bạch từng thành phần</h1>
            <p class="hero-lead">
                Tuyển chọn mỹ phẩm chính hãng theo từng tình trạng da, tóc, môi và cơ thể. Theo dõi rõ hoạt chất chính, số lô và hạn sử dụng trên từng biến thể.
            </p>
            <div class="hero-cta">
                <a href="<?= FormatHelper::e(app_url('category.php')) ?>" class="btn btn-primary">Khám phá sản phẩm</a>
                <a href="<?= FormatHelper::e(app_url('routine_quiz.php')) ?>" class="btn btn-outline">Tư vấn Routine</a>
            </div>
            <div class="hero-pillars">
                <div>
                    <strong>100% chính hãng</strong>
                    <span>Minh bạch số lô &amp; hạn dùng</span>
                </div>
                <div>
                    <strong>Lọc theo tình trạng</strong>
                    <span>16 nhóm da, tóc, môi &amp; cơ thể</span>
                </div>
                <div>
                    <strong>Giao nhanh toàn quốc</strong>
                    <span>Miễn phí đơn từ 500.000₫</span>
                </div>
            </div>
        </div>

        <div class="hero-editorial-media">
            <img
                src="<?= FormatHelper::e(app_url('assets/images/hero_editorial.jpg')) ?>"
                alt="Bộ sưu tập chăm sóc da Lumea Cosmetics"
                class="hero-photo"
            >
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <h2 class="section-title">Ngành hàng chính</h2>
                <p class="section-subtitle">Phân loại theo công dụng thực tế giúp bạn tìm đúng sản phẩm chỉ sau hai chạm.</p>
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
                <h2 class="section-title">Được chọn nhiều nhất</h2>
                <p class="section-subtitle">Những sản phẩm bán chạy và luôn có sẵn nhiều lựa chọn dung tích, màu sắc.</p>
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
                <p class="section-subtitle">Phản hồi xác thực từ khách hàng đã nhận và trải nghiệm sản phẩm.</p>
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
                <p>Chọn tình trạng da, tóc, môi hoặc cơ thể bạn đang quan tâm để Lumea lọc ra danh sách phù hợp nhất.</p>
            </div>
            <a href="<?= FormatHelper::e(app_url('routine_quiz.php')) ?>" class="btn">Bắt đầu tư vấn</a>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

<?php

declare(strict_types=1);

use App\Helpers\FormatHelper;
use App\Services\CatalogService;

require_once __DIR__ . '/config/database.php';

$catalogService  = new CatalogService(get_pdo());
$concernsGrouped = $catalogService->getConcernsGrouped();

$selectedConcerns = array_map('intval', (array) ($_GET['concern_id'] ?? []));
$maxPrice         = $_GET['max_price'] ?? '';
$submitted        = isset($_GET['submitted']) || !empty($selectedConcerns) || $maxPrice !== '';

$recommendations = [];
if ($submitted) {
    $res = $catalogService->searchProducts([
        'concern_id' => $selectedConcerns,
        'max_price'  => $maxPrice,
        'sort'       => 'rating',
    ], 1, 12);
    $recommendations = $res['items'];
}

$pageTitle = 'Tư vấn chọn mỹ phẩm theo tình trạng da & tóc';
require __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="<?= FormatHelper::e(app_url('index.php')) ?>">Trang chủ</a>
            <span>/</span>
            <span>Tư vấn Routine</span>
        </nav>

        <div class="section-head">
            <div>
                <h1 class="section-title">Tư vấn chọn mỹ phẩm phù hợp</h1>
                <p class="section-subtitle">Chọn tình trạng làn da, tóc, môi hoặc cơ thể bạn đang gặp phải để nhận gợi ý sản phẩm chính xác từ hệ thống.</p>
            </div>
        </div>

        <form action="<?= FormatHelper::e(app_url('routine_quiz.php')) ?>" method="get" class="quiz-card">
            <input type="hidden" name="submitted" value="1">

            <?php foreach ($concernsGrouped as $groupType => $concernRows): ?>
                <h2 class="quiz-step-title">Tình trạng <?= FormatHelper::e(FormatHelper::concernGroupLabel($groupType)) ?></h2>
                <div class="quiz-options">
                    <?php foreach ($concernRows as $c): ?>
                        <label class="quiz-chip">
                            <input
                                type="checkbox"
                                name="concern_id[]"
                                value="<?= (int) $c['id'] ?>"
                                <?= in_array((int) $c['id'], $selectedConcerns, true) ? 'checked' : '' ?>
                            >
                            <span><?= FormatHelper::e($c['name']) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>

            <h2 class="quiz-step-title">Ngân sách tối đa cho mỗi sản phẩm</h2>
            <div style="max-width:300px; margin-bottom:20px;">
                <select name="max_price" class="filter-select">
                    <option value="">Không giới hạn ngân sách</option>
                    <option value="300000" <?= $maxPrice === '300000' ? 'selected' : '' ?>>Dưới 300.000₫</option>
                    <option value="500000" <?= $maxPrice === '500000' ? 'selected' : '' ?>>Dưới 500.000₫</option>
                    <option value="1000000" <?= $maxPrice === '1000000' ? 'selected' : '' ?>>Dưới 1.000.000₫</option>
                </select>
            </div>

            <div style="display:flex; gap:12px; flex-wrap:wrap;">
                <button type="submit" class="btn btn-primary">Xem gợi ý phù hợp</button>
                <a href="<?= FormatHelper::e(app_url('routine_quiz.php')) ?>" class="btn btn-outline">Chọn lại</a>
            </div>
        </form>

        <?php if ($submitted): ?>
            <div class="section-head">
                <div>
                    <h2 class="section-title">Gợi ý dành riêng cho bạn (<?= count($recommendations) ?> sản phẩm)</h2>
                </div>
                <?php
                $filterQuery = http_build_query(array_filter([
                    'concern_id' => $selectedConcerns,
                    'max_price'  => $maxPrice,
                ]));
                ?>
                <a href="<?= FormatHelper::e(app_url('category.php' . ($filterQuery ? '?' . $filterQuery : ''))) ?>" class="section-link">
                    Mở trong bộ lọc nâng cao
                </a>
            </div>

            <?php if (empty($recommendations)): ?>
                <div class="empty-state">
                    <p><strong>Chưa có sản phẩm khớp toàn bộ tiêu chí này.</strong></p>
                    <p style="color:var(--text-muted); margin-bottom:14px;">Hãy thử nới rộng ngân sách hoặc bỏ bớt tình trạng ít ưu tiên hơn.</p>
                </div>
            <?php else: ?>
                <div class="product-grid">
                    <?php foreach ($recommendations as $item): ?>
                        <?php require __DIR__ . '/includes/product_card.php'; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

<?php

declare(strict_types=1);

use App\Helpers\FormatHelper;
use App\Services\CatalogService;

require_once __DIR__ . '/config/database.php';

$catalogService = new CatalogService(get_pdo());

$selectedCatId    = (int) ($_GET['category_id'] ?? 0);
$selectedBrands   = array_map('intval', (array) ($_GET['brand_id'] ?? []));
$selectedConcerns = array_map('intval', (array) ($_GET['concern_id'] ?? []));
$keyword          = trim((string) ($_GET['q'] ?? ''));
$minPrice         = $_GET['min_price'] ?? '';
$maxPrice         = $_GET['max_price'] ?? '';
$sort             = (string) ($_GET['sort'] ?? 'featured');
$page             = max(1, (int) ($_GET['page'] ?? 1));

$filters = [
    'q'           => $keyword,
    'category_id' => $selectedCatId,
    'brand_id'    => $selectedBrands,
    'concern_id'  => $selectedConcerns,
    'min_price'   => $minPrice,
    'max_price'   => $maxPrice,
    'sort'        => $sort,
];

$result          = $catalogService->searchProducts($filters, $page, 9);
$brands          = $catalogService->getBrands();
$concernsGrouped = $catalogService->getConcernsGrouped();
$breadcrumb      = $selectedCatId > 0 ? $catalogService->getCategoryBreadcrumb($selectedCatId) : [];

$headingTitle = 'Tất cả sản phẩm';
if (!empty($breadcrumb)) {
    $lastCat      = end($breadcrumb);
    $headingTitle = $lastCat['name'];
} elseif ($keyword !== '') {
    $headingTitle = 'Kết quả cho "' . $keyword . '"';
}

$pageTitle = $headingTitle;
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

        <div class="section-head">
            <div>
                <h1 class="section-title" id="catalogHeading"><?= FormatHelper::e($headingTitle) ?></h1>
                <p class="section-subtitle">Kết hợp lọc theo danh mục 3 tầng, thương hiệu, tình trạng da/tóc/môi/cơ thể và khoảng giá.</p>
            </div>
        </div>

        <div class="filter-drawer-backdrop" id="filterDrawerBackdrop" hidden></div>

        <div class="catalog-layout">
            <aside class="filter-sidebar" id="filterSidebar">
                <div class="filter-drawer-head">
                    <strong>Bộ lọc sản phẩm</strong>
                    <button type="button" class="drawer-close-btn" id="filterDrawerClose" aria-label="Đóng bộ lọc">&times;</button>
                </div>
                <form id="catalogFilterForm" action="<?= FormatHelper::e(app_url('category.php')) ?>" method="get">
                    <div class="filter-group">
                        <h2 class="filter-title">Từ khoá</h2>
                        <input
                            type="search"
                            name="q"
                            id="filterKeyword"
                            class="filter-input"
                            value="<?= FormatHelper::e($keyword) ?>"
                            placeholder="Tên sản phẩm hoặc hãng..."
                        >
                    </div>

                    <div class="filter-group">
                        <h2 class="filter-title">Danh mục 3 tầng</h2>
                        <select name="category_id" id="filterCategory" class="filter-select">
                            <option value="0">Tất cả ngành hàng</option>
                            <?php foreach ($navCategoryTree as $catL1): ?>
                                <option value="<?= (int) $catL1['id'] ?>" <?= $selectedCatId === (int) $catL1['id'] ? 'selected' : '' ?>>
                                    <?= FormatHelper::e($catL1['name']) ?>
                                </option>
                                <?php foreach ($catL1['children'] as $catL2): ?>
                                    <option value="<?= (int) $catL2['id'] ?>" <?= $selectedCatId === (int) $catL2['id'] ? 'selected' : '' ?>>
                                        &nbsp;&nbsp;▸ <?= FormatHelper::e($catL2['name']) ?>
                                    </option>
                                    <?php foreach ($catL2['children'] as $catL3): ?>
                                        <option value="<?= (int) $catL3['id'] ?>" <?= $selectedCatId === (int) $catL3['id'] ? 'selected' : '' ?>>
                                            &nbsp;&nbsp;&nbsp;&nbsp;• <?= FormatHelper::e($catL3['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <h2 class="filter-title">Khoảng giá (VNĐ)</h2>
                        <div class="price-inputs">
                            <input type="number" name="min_price" id="filterMinPrice" class="filter-input" min="0" step="10000"
                                   value="<?= FormatHelper::e((string) $minPrice) ?>" placeholder="Từ">
                            <input type="number" name="max_price" id="filterMaxPrice" class="filter-input" min="0" step="10000"
                                   value="<?= FormatHelper::e((string) $maxPrice) ?>" placeholder="Đến">
                        </div>
                    </div>

                    <div class="filter-group">
                        <h2 class="filter-title">Thương hiệu</h2>
                        <div class="filter-list">
                            <?php foreach ($brands as $brand): ?>
                                <label class="filter-check">
                                    <input
                                        type="checkbox"
                                        name="brand_id[]"
                                        value="<?= (int) $brand['id'] ?>"
                                        <?= in_array((int) $brand['id'], $selectedBrands, true) ? 'checked' : '' ?>
                                    >
                                    <span><?= FormatHelper::e($brand['name']) ?> (<?= (int) $brand['product_count'] ?>)</span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="filter-group">
                        <h2 class="filter-title">Tình trạng &amp; Nhu cầu</h2>
                        <div class="filter-list">
                            <?php foreach ($concernsGrouped as $groupType => $concernRows): ?>
                                <div class="concern-subhead"><?= FormatHelper::e(FormatHelper::concernGroupLabel($groupType)) ?></div>
                                <?php foreach ($concernRows as $c): ?>
                                    <label class="filter-check">
                                        <input
                                            type="checkbox"
                                            name="concern_id[]"
                                            value="<?= (int) $c['id'] ?>"
                                            <?= in_array((int) $c['id'], $selectedConcerns, true) ? 'checked' : '' ?>
                                        >
                                        <span><?= FormatHelper::e($c['name']) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div style="display:flex; gap:8px;">
                        <button type="submit" class="btn btn-primary btn-sm" style="flex:1;">Áp dụng lọc</button>
                        <button type="button" id="resetFiltersBtn" class="btn btn-outline btn-sm">Xoá lọc</button>
                    </div>
                </form>
            </aside>

            <div>
                <div class="catalog-toolbar">
                    <div style="display:flex; align-items:center; gap:10px;">
                        <button type="button" class="btn btn-outline btn-sm mobile-filter-toggle" id="filterDrawerOpen">
                            Bộ lọc
                        </button>
                        <span id="catalogResultCount">
                            Hiển thị <strong><?= count($result['items']) ?></strong> / <strong><?= (int) $result['total'] ?></strong> sản phẩm
                        </span>
                    </div>
                    <div style="display:flex; align-items:center; gap:8px;">
                        <label for="filterSort" style="font-size:13.5px; color:var(--text-muted);">Sắp xếp:</label>
                        <select id="filterSort" name="sort" form="catalogFilterForm" class="filter-select" style="width:auto;">
                            <option value="featured" <?= $sort === 'featured' ? 'selected' : '' ?>>Nổi bật</option>
                            <option value="bestseller" <?= $sort === 'bestseller' ? 'selected' : '' ?>>Bán chạy nhất</option>
                            <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>>Đánh giá cao</option>
                            <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Giá thấp đến cao</option>
                            <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Giá cao đến thấp</option>
                            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
                        </select>
                    </div>
                </div>

                <div class="active-chips" id="activeFilterChips" aria-label="Bộ lọc đang áp dụng"></div>

                <div class="product-grid catalog-grid" id="catalogGrid">
                    <?php if (empty($result['items'])): ?>
                        <div class="empty-state" style="grid-column: 1 / -1;">
                            <p><strong>Không tìm thấy sản phẩm phù hợp với bộ lọc hiện tại.</strong></p>
                            <p style="color:var(--text-muted); margin-bottom:14px;">Thử nới rộng khoảng giá hoặc xoá bớt điều kiện lọc.</p>
                            <a href="<?= FormatHelper::e(app_url('category.php')) ?>" class="btn btn-outline btn-sm">Xem toàn bộ sản phẩm</a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($result['items'] as $item): ?>
                            <?php require __DIR__ . '/includes/product_card.php'; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="pagination" id="catalogPagination">
                    <?php if ($result['total_pages'] > 1): ?>
                        <?php for ($p = 1; $p <= $result['total_pages']; $p++): ?>
                            <button
                                type="button"
                                class="page-btn <?= $p === $result['page'] ? 'is-active' : '' ?>"
                                data-page="<?= $p ?>"
                            ><?= $p ?></button>
                        <?php endfor; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

<?php

declare(strict_types=1);

use App\Helpers\CsrfHelper;
use App\Helpers\FormatHelper;
use App\Services\AuthService;
use App\Services\CartService;
use App\Services\CatalogService;

require_once __DIR__ . '/../config/database.php';

AuthService::ensureSession();

if (!isset($catalogService) || !($catalogService instanceof CatalogService)) {
    $catalogService = new CatalogService(get_pdo());
}
if (!isset($authService) || !($authService instanceof AuthService)) {
    $authService = new AuthService(get_pdo());
}
if (!isset($cartService) || !($cartService instanceof CartService)) {
    $cartService = new CartService(get_pdo());
}

$currentCustomerSession = $authService->getCurrentCustomerSession();
$currentUserId          = $currentCustomerSession !== null ? (int) $currentCustomerSession['id'] : null;
$navCategoryTree        = $catalogService->getCategoryTree();
$currentSearchQ         = trim((string) ($_GET['q'] ?? ''));
$currentCatId           = (int) ($_GET['category_id'] ?? 0);
$docTitle               = isset($pageTitle) && $pageTitle !== ''
    ? $pageTitle . ' — ' . APP_NAME
    : APP_NAME . ' — Mỹ phẩm chính hãng & Tư vấn làn da';
$cartCount              = $cartService->getCartCount($currentUserId);
$cartCsrfToken          = CsrfHelper::token('cart');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-cart" content="<?= FormatHelper::e($cartCsrfToken) ?>">
    <title><?= FormatHelper::e($docTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Cormorant+Garamond:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= FormatHelper::e(app_url('assets/css/style.css')) ?>">
</head>
<body data-base-url="<?= FormatHelper::e(BASE_URL) ?>">
    <div class="announcement-bar">
        <div class="container announcement-inner">
            <span>Miễn phí giao hàng toàn quốc cho đơn từ 500.000₫</span>
            <a href="<?= FormatHelper::e(app_url('routine_quiz.php')) ?>" class="announcement-link">Tư vấn chọn mỹ phẩm theo tình trạng da &amp; tóc</a>
        </div>
    </div>

    <header class="site-header" id="siteHeader">
        <div class="container header-main">
            <button type="button" class="mobile-menu-btn" id="mobileMenuOpen" aria-label="Mở menu danh mục">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="3" y1="6" x2="21" y2="6"></line>
                    <line x1="3" y1="12" x2="21" y2="12"></line>
                    <line x1="3" y1="18" x2="21" y2="18"></line>
                </svg>
            </button>

            <a href="<?= FormatHelper::e(app_url('index.php')) ?>" class="brand-logo" aria-label="Trang chủ Lumea Cosmetics">
                <span class="brand-mark">L</span>
                <span class="brand-text">
                    <strong>Lumea</strong>
                    <small>Cosmetics</small>
                </span>
            </a>

            <form action="<?= FormatHelper::e(app_url('category.php')) ?>" method="get" class="header-search" role="search">
                <input
                    type="search"
                    name="q"
                    value="<?= FormatHelper::e($currentSearchQ) ?>"
                    placeholder="Tìm sữa rửa mặt, serum Niacinamide, son 3CE, Dior..."
                    aria-label="Tìm kiếm sản phẩm"
                >
                <button type="submit" aria-label="Tìm kiếm">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                </button>
            </form>

            <div class="header-actions">
                <a href="<?= FormatHelper::e(app_url('routine_quiz.php')) ?>" class="header-action-link">
                    <span>Tư vấn Routine</span>
                </a>
                <?php if ($currentCustomerSession !== null): ?>
                    <div class="header-user-menu">
                        <a href="<?= FormatHelper::e(app_url('profile.php')) ?>" class="header-user-link" title="Quản lý tài khoản">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                            <span><?= FormatHelper::e((string) $currentCustomerSession['full_name']) ?></span>
                        </a>
                        <form action="<?= FormatHelper::e(app_url('logout.php')) ?>" method="post" class="header-logout-form">
                            <?= CsrfHelper::input('logout') ?>
                            <button type="submit" class="header-logout-btn">Đăng xuất</button>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="header-auth-links">
                        <a href="<?= FormatHelper::e(app_url('login.php')) ?>" class="header-action-link">Đăng nhập</a>
                        <a href="<?= FormatHelper::e(app_url('register.php')) ?>" class="header-register-btn">Đăng ký</a>
                    </div>
                <?php endif; ?>
                <a href="<?= FormatHelper::e(app_url('cart.php')) ?>" class="header-cart-btn" aria-label="Xem giỏ hàng">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                        <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <path d="M16 10a4 4 0 0 1-8 0"></path>
                    </svg>
                    <span class="cart-badge" id="headerCartBadge"><?= $cartCount ?></span>
                </a>
            </div>
        </div>

        <!-- Menu 3 tầng Desktop -->
        <nav class="main-nav" aria-label="Danh mục mỹ phẩm">
            <div class="container">
                <ul class="nav-level-1">
                    <li>
                        <a href="<?= FormatHelper::e(app_url('category.php')) ?>" class="nav-l1-link <?= $currentCatId === 0 ? 'is-active' : '' ?>">
                            Tất cả sản phẩm
                        </a>
                    </li>
                    <?php foreach ($navCategoryTree as $catL1): ?>
                        <li class="nav-item-has-mega">
                            <a href="<?= FormatHelper::e(app_url('category.php?category_id=' . $catL1['id'])) ?>"
                               class="nav-l1-link <?= $currentCatId === (int) $catL1['id'] ? 'is-active' : '' ?>">
                                <?= FormatHelper::e($catL1['name']) ?>
                            </a>
                            <?php if (!empty($catL1['children'])): ?>
                                <div class="mega-menu">
                                    <div class="mega-grid">
                                        <?php foreach ($catL1['children'] as $catL2): ?>
                                            <div class="mega-col">
                                                <a href="<?= FormatHelper::e(app_url('category.php?category_id=' . $catL2['id'])) ?>" class="mega-l2-title">
                                                    <?= FormatHelper::e($catL2['name']) ?>
                                                </a>
                                                <?php if (!empty($catL2['children'])): ?>
                                                    <ul class="mega-l3-list">
                                                        <?php foreach ($catL2['children'] as $catL3): ?>
                                                            <li>
                                                                <a href="<?= FormatHelper::e(app_url('category.php?category_id=' . $catL3['id'])) ?>">
                                                                    <?= FormatHelper::e($catL3['name']) ?>
                                                                </a>
                                                            </li>
                                                        <?php endforeach; ?>
                                                    </ul>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </nav>
    </header>

    <!-- Mobile Drawer Menu 3 tầng -->
    <div class="mobile-drawer-backdrop" id="mobileDrawerBackdrop" hidden></div>
    <aside class="mobile-drawer" id="mobileDrawer" aria-hidden="true">
        <div class="mobile-drawer-head">
            <strong>Danh mục mỹ phẩm</strong>
            <button type="button" class="drawer-close-btn" id="mobileMenuClose" aria-label="Đóng menu">&times;</button>
        </div>
        <div class="mobile-drawer-body">
            <div class="mobile-auth-box">
                <?php if ($currentCustomerSession !== null): ?>
                    <div class="mobile-auth-user">
                        <strong><?= FormatHelper::e((string) $currentCustomerSession['full_name']) ?></strong>
                        <small><?= FormatHelper::e((string) $currentCustomerSession['email']) ?></small>
                    </div>
                    <div class="mobile-auth-actions">
                        <a href="<?= FormatHelper::e(app_url('profile.php')) ?>" class="btn btn-outline btn-sm">Tài khoản</a>
                        <a href="<?= FormatHelper::e(app_url('order_history.php')) ?>" class="btn btn-outline btn-sm">Đơn hàng</a>
                        <form action="<?= FormatHelper::e(app_url('logout.php')) ?>" method="post">
                            <?= CsrfHelper::input('logout') ?>
                            <button type="submit" class="btn btn-primary btn-sm">Đăng xuất</button>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="mobile-auth-actions">
                        <a href="<?= FormatHelper::e(app_url('login.php')) ?>" class="btn btn-outline btn-sm">Đăng nhập</a>
                        <a href="<?= FormatHelper::e(app_url('register.php')) ?>" class="btn btn-primary btn-sm">Đăng ký</a>
                    </div>
                <?php endif; ?>
            </div>
            <a href="<?= FormatHelper::e(app_url('category.php')) ?>" class="mobile-l1-all">Xem tất cả sản phẩm</a>
            <?php foreach ($navCategoryTree as $catL1): ?>
                <details class="mobile-l1-group">
                    <summary>
                        <span><?= FormatHelper::e($catL1['name']) ?></span>
                        <span class="chevron">+</span>
                    </summary>
                    <div class="mobile-l2-wrap">
                        <a href="<?= FormatHelper::e(app_url('category.php?category_id=' . $catL1['id'])) ?>" class="mobile-view-branch">
                            Tất cả <?= FormatHelper::e($catL1['name']) ?>
                        </a>
                        <?php foreach ($catL1['children'] as $catL2): ?>
                            <div class="mobile-l2-block">
                                <a href="<?= FormatHelper::e(app_url('category.php?category_id=' . $catL2['id'])) ?>" class="mobile-l2-link">
                                    <?= FormatHelper::e($catL2['name']) ?>
                                </a>
                                <?php if (!empty($catL2['children'])): ?>
                                    <ul class="mobile-l3-list">
                                        <?php foreach ($catL2['children'] as $catL3): ?>
                                            <li>
                                                <a href="<?= FormatHelper::e(app_url('category.php?category_id=' . $catL3['id'])) ?>">
                                                    <?= FormatHelper::e($catL3['name']) ?>
                                                </a>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </details>
            <?php endforeach; ?>
        </div>
    </aside>

    <div id="toastContainer" class="toast-container" aria-live="polite"></div>
    <main class="site-main">

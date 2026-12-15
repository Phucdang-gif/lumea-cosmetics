<?php

declare(strict_types=1);

use App\Helpers\CsrfHelper;
use App\Helpers\FormatHelper;

/** @var \App\Entities\Admin $currentAdmin */
$adminTitle   = isset($adminPageTitle) && $adminPageTitle !== '' ? $adminPageTitle . ' — Lumea Admin' : 'Bảng điều khiển — Lumea Admin';
$activeMenu   = $adminActiveMenu ?? 'dashboard';
$adminInitial = mb_strtoupper(mb_substr($currentAdmin->getFullName(), 0, 1, 'UTF-8'), 'UTF-8');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-admin" content="<?= FormatHelper::e(CsrfHelper::token('admin_api')) ?>">
    <title><?= FormatHelper::e($adminTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Cormorant+Garamond:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= FormatHelper::e(app_url('assets/css/admin.css')) ?>">
</head>
<body class="admin-body" data-base-url="<?= FormatHelper::e(BASE_URL) ?>">
    <div class="admin-shell">
        <aside class="admin-sidebar" id="adminSidebar">
            <div class="admin-brand">
                <a href="<?= FormatHelper::e(app_url('admin/index.php')) ?>" class="admin-brand-link">
                    <span class="admin-brand-mark">L</span>
                    <span>
                        <strong>Lumea</strong>
                        <small>Admin Panel</small>
                    </span>
                </a>
                <button type="button" class="admin-sidebar-close" id="adminSidebarClose" aria-label="Đóng menu">&times;</button>
            </div>

            <nav class="admin-nav" aria-label="Điều hướng quản trị">
                <a href="<?= FormatHelper::e(app_url('admin/index.php')) ?>" class="admin-nav-link <?= $activeMenu === 'dashboard' ? 'is-active' : '' ?>">
                    <span>Tổng quan</span>
                </a>
                <a href="<?= FormatHelper::e(app_url('admin/products.php')) ?>" class="admin-nav-link <?= $activeMenu === 'products' ? 'is-active' : '' ?>">
                    <span>Quản lý sản phẩm</span>
                </a>
                <a href="<?= FormatHelper::e(app_url('admin/orders.php')) ?>" class="admin-nav-link <?= $activeMenu === 'orders' ? 'is-active' : '' ?>">
                    <span>Quản lý đơn hàng</span>
                </a>
                <a href="<?= FormatHelper::e(app_url('admin/users.php')) ?>" class="admin-nav-link <?= $activeMenu === 'users' ? 'is-active' : '' ?>">
                    <span>Quản lý người dùng</span>
                </a>
            </nav>

            <div class="admin-sidebar-foot">
                <a href="<?= FormatHelper::e(app_url('index.php')) ?>" class="admin-store-link" target="_blank" rel="noopener">
                    Xem trang cửa hàng ↗
                </a>
                <form action="<?= FormatHelper::e(app_url('admin/logout.php')) ?>" method="post">
                    <?= CsrfHelper::input('admin_logout') ?>
                    <button type="submit" class="admin-logout-btn">Đăng xuất quản trị</button>
                </form>
            </div>
        </aside>

        <div class="admin-main-wrap">
            <header class="admin-topbar">
                <div class="admin-topbar-left">
                    <button type="button" class="admin-menu-toggle" id="adminSidebarOpen" aria-label="Mở menu">☰</button>
                    <h1 class="admin-page-heading"><?= FormatHelper::e($adminPageTitle ?? 'Bảng điều khiển') ?></h1>
                </div>
                <div class="admin-topbar-user">
                    <span class="admin-avatar"><?= FormatHelper::e($adminInitial) ?></span>
                    <div class="admin-user-meta">
                        <strong><?= FormatHelper::e($currentAdmin->getFullName()) ?></strong>
                        <small><?= FormatHelper::e($currentAdmin->getAdminLevel() === 'super_admin' ? 'Super Admin' : 'Nhân viên') ?></small>
                    </div>
                </div>
            </header>

            <main class="admin-content">

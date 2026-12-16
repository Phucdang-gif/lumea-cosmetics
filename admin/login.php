<?php

declare(strict_types=1);

use App\Helpers\CsrfHelper;
use App\Helpers\FormatHelper;
use App\Services\AuthService;

require_once __DIR__ . '/../config/database.php';

$authService = new AuthService(get_pdo());

if ($authService->getCurrentAdmin() !== null) {
    header('Location: ' . app_url('admin/index.php'));
    exit;
}

$errorMessage  = '';
$noticeMessage = '';
$identifier    = '';

if (isset($_GET['logged_out'])) {
    $noticeMessage = 'Đã đăng xuất khỏi phiên quản trị.';
} elseif (isset($_GET['login_required'])) {
    $noticeMessage = 'Vui lòng đăng nhập bằng tài khoản quản trị để tiếp tục.';
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $identifier = trim((string) ($_POST['identifier'] ?? ''));
    $password   = (string) ($_POST['password'] ?? '');

    if (!CsrfHelper::verifyRequest('admin_login')) {
        $errorMessage = 'Phiên làm việc đã hết hạn. Vui lòng thử lại.';
    } else {
        $res = $authService->loginAdmin($identifier, $password);
        if ($res['ok']) {
            header('Location: ' . app_url('admin/index.php'));
            exit;
        }
        $errorMessage = $res['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập Quản trị — <?= FormatHelper::e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Cormorant+Garamond:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= FormatHelper::e(app_url('assets/css/admin.css')) ?>">
</head>
<body class="admin-login-body">
    <div class="admin-login-card">
        <div class="admin-login-brand">
            <span class="admin-brand-mark">L</span>
            <div>
                <strong>Lumea Cosmetics</strong>
                <small>Cổng quản trị hệ thống</small>
            </div>
        </div>

        <h1>Đăng nhập Quản trị viên</h1>
        <p class="admin-login-sub">Phiên quản trị tách biệt hoàn toàn với tài khoản mua sắm.</p>

        <?php if ($noticeMessage !== ''): ?>
            <div class="admin-alert admin-alert-info"><?= FormatHelper::e($noticeMessage) ?></div>
        <?php endif; ?>
        <?php if ($errorMessage !== ''): ?>
            <div class="admin-alert admin-alert-error"><?= FormatHelper::e($errorMessage) ?></div>
        <?php endif; ?>

        <form action="<?= FormatHelper::e(app_url('admin/login.php')) ?>" method="post" class="admin-form" novalidate>
            <?= CsrfHelper::input('admin_login') ?>

            <div class="admin-field">
                <label for="adminId">Tài khoản hoặc Email quản trị</label>
                <input
                    type="text"
                    id="adminId"
                    name="identifier"
                    value="<?= FormatHelper::e($identifier) ?>"
                    placeholder="admin hoặc admin@lumea.vn"
                    required
                    autofocus
                >
            </div>

            <div class="admin-field">
                <label for="adminPass">Mật khẩu</label>
                <input
                    type="password"
                    id="adminPass"
                    name="password"
                    placeholder="Nhập mật khẩu"
                    required
                >
            </div>

            <button type="submit" class="admin-btn admin-btn-primary admin-btn-block">Đăng nhập quản trị</button>
        </form>

        <div class="admin-login-hint">
            <span>Tài khoản mẫu: <code>admin</code> / <code>password</code></span>
            <a href="<?= FormatHelper::e(app_url('index.php')) ?>">← Quay về cửa hàng</a>
        </div>
    </div>
</body>
</html>

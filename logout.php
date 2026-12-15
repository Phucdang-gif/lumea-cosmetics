<?php

declare(strict_types=1);

use App\Helpers\CsrfHelper;
use App\Helpers\FormatHelper;
use App\Services\AuthService;

require_once __DIR__ . '/config/database.php';

$authService = new AuthService(get_pdo());

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (CsrfHelper::verifyRequest('logout')) {
        $authService->logoutCustomer();
        header('Location: ' . app_url('login.php?logged_out=1'));
        exit;
    }
    header('Location: ' . app_url('index.php'));
    exit;
}

// Nếu chưa đăng nhập thì chuyển thẳng về trang chủ
if (!$authService->isCustomerLoggedIn()) {
    header('Location: ' . app_url('index.php'));
    exit;
}

// Nếu truy cập trực tiếp bằng GET, hiển thị nút xác nhận POST kèm CSRF để chống Logout CSRF
$pageTitle = 'Đăng xuất';
require __DIR__ . '/includes/header.php';
?>

<section class="section auth-section">
    <div class="container">
        <div class="auth-card auth-card-compact">
            <div class="auth-card-head">
                <h2>Xác nhận đăng xuất</h2>
                <p>Bạn có chắc chắn muốn đăng xuất khỏi phiên mua sắm hiện tại?</p>
            </div>
            <form action="<?= FormatHelper::e(app_url('logout.php')) ?>" method="post" class="auth-form">
                <?= CsrfHelper::input('logout') ?>
                <div style="display:flex; gap:12px; flex-wrap:wrap;">
                    <button type="submit" class="btn btn-primary">Đăng xuất ngay</button>
                    <a href="<?= FormatHelper::e(app_url('index.php')) ?>" class="btn btn-outline">Quay lại trang chủ</a>
                </div>
            </form>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

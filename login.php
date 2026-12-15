<?php

declare(strict_types=1);

use App\Helpers\CsrfHelper;
use App\Helpers\FormatHelper;
use App\Services\AuthService;
use App\Services\CartService;

require_once __DIR__ . '/config/database.php';

$pdo           = get_pdo();
$authService   = new AuthService($pdo);
$cartService   = new CartService($pdo);
$redirectParam = trim((string) ($_REQUEST['redirect'] ?? ''));

if ($authService->getCurrentCustomer() !== null) {
    header('Location: ' . AuthService::sanitizeRedirect($redirectParam, 'index.php'));
    exit;
}

$errorMessage  = '';
$noticeMessage = '';
$identifier    = '';

if (isset($_GET['logged_out'])) {
    $noticeMessage = 'Bạn đã đăng xuất khỏi tài khoản thành công.';
} elseif (isset($_GET['login_required'])) {
    $noticeMessage = 'Vui lòng đăng nhập để tiếp tục truy cập trang này.';
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $identifier = trim((string) ($_POST['identifier'] ?? ''));
    $password   = (string) ($_POST['password'] ?? '');

    if (!CsrfHelper::verifyRequest('login')) {
        $errorMessage = 'Phiên làm việc đã hết hạn. Vui lòng thử lại.';
    } else {
        $result = $authService->loginCustomer($identifier, $password);
        if ($result['ok']) {
            $cartService->mergeSessionCartToUser((int) $result['user']['id']);
            header('Location: ' . AuthService::sanitizeRedirect($redirectParam, 'index.php'));
            exit;
        }
        $errorMessage = $result['message'];
    }
}

$pageTitle = 'Đăng nhập';
require __DIR__ . '/includes/header.php';
?>

<section class="section auth-section">
    <div class="container">
        <div class="auth-shell">
            <div class="auth-aside">
                <span class="auth-eyebrow">Chào mừng trở lại</span>
                <h1 class="auth-aside-title">Đăng nhập tài khoản Lumea</h1>
                <p class="auth-aside-desc">
                    Truy cập sổ địa chỉ giao hàng, theo dõi đơn hàng và tiếp tục trải nghiệm mua sắm mỹ phẩm chính hãng.
                </p>
                <div class="auth-demo-hint">
                    <strong>Tài khoản mẫu để kiểm thử:</strong>
                    <span>Email: <code>ngocanh@gmail.com</code> (hoặc <code>ngocanh</code>)</span>
                    <span>Mật khẩu: <code>password</code></span>
                </div>
            </div>

            <div class="auth-card">
                <div class="auth-card-head">
                    <h2>Đăng nhập</h2>
                    <p>Nhập email hoặc tên đăng nhập của bạn.</p>
                </div>

                <?php if ($noticeMessage !== ''): ?>
                    <div class="form-alert form-alert-info" role="status">
                        <?= FormatHelper::e($noticeMessage) ?>
                    </div>
                <?php endif; ?>

                <?php if ($errorMessage !== ''): ?>
                    <div class="form-alert form-alert-error" role="alert">
                        <?= FormatHelper::e($errorMessage) ?>
                    </div>
                <?php endif; ?>

                <form action="<?= FormatHelper::e(app_url('login.php')) ?>" method="post" class="auth-form" novalidate>
                    <?= CsrfHelper::input('login') ?>
                    <?php if ($redirectParam !== ''): ?>
                        <input type="hidden" name="redirect" value="<?= FormatHelper::e($redirectParam) ?>">
                    <?php endif; ?>

                    <div class="form-field">
                        <label for="loginIdentifier">Email hoặc Tên đăng nhập <span class="req">*</span></label>
                        <input
                            type="text"
                            id="loginIdentifier"
                            name="identifier"
                            value="<?= FormatHelper::e($identifier) ?>"
                            autocomplete="username"
                            placeholder="ngocanh@gmail.com hoặc ngocanh"
                            required
                            autofocus
                        >
                    </div>

                    <div class="form-field">
                        <label for="loginPassword">Mật khẩu <span class="req">*</span></label>
                        <div class="password-wrap">
                            <input
                                type="password"
                                id="loginPassword"
                                name="password"
                                autocomplete="current-password"
                                placeholder="Nhập mật khẩu"
                                required
                            >
                            <button type="button" class="password-toggle" data-toggle-password="loginPassword" aria-label="Hiện hoặc ẩn mật khẩu">Hiện</button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">
                        Đăng nhập
                    </button>
                </form>

                <p class="auth-switch">
                    Chưa có tài khoản Lumea?
                    <a href="<?= FormatHelper::e(app_url('register.php' . ($redirectParam !== '' ? '?redirect=' . rawurlencode($redirectParam) : ''))) ?>">
                        Đăng ký ngay
                    </a>
                </p>
            </div>
        </div>
    </div>
</section>

<script src="<?= FormatHelper::e(app_url('assets/js/auth.js')) ?>" defer></script>
<?php require __DIR__ . '/includes/footer.php'; ?>

<?php

declare(strict_types=1);

use App\Helpers\CsrfHelper;
use App\Helpers\FormatHelper;
use App\Services\AuthService;

require_once __DIR__ . '/config/database.php';

$authService = new AuthService(get_pdo());
$redirectParam = trim((string) ($_GET['redirect'] ?? ''));

if ($authService->getCurrentCustomer() !== null) {
    header('Location: ' . AuthService::sanitizeRedirect($redirectParam, 'profile.php'));
    exit;
}

$pageTitle = 'Đăng ký tài khoản';
require __DIR__ . '/includes/header.php';
?>

<section class="section auth-section">
    <div class="container">
        <div class="auth-shell">
            <div class="auth-aside">
                <span class="auth-eyebrow">Thành viên Lumea Cosmetics</span>
                <h1 class="auth-aside-title">Tạo tài khoản mua sắm chính hãng</h1>
                <p class="auth-aside-desc">
                    Lưu sổ địa chỉ giao hàng, theo dõi trạng thái đơn hàng minh bạch và nhận ưu đãi dành riêng cho khách hàng thành viên.
                </p>
                <ul class="auth-perks">
                    <li>Kiểm tra lịch sử đơn hàng &amp; hoá đơn mọi lúc</li>
                    <li>Lưu sẵn nhiều địa chỉ nhận hàng cho thanh toán nhanh</li>
                    <li>Đánh giá sản phẩm chính hãng đã mua</li>
                </ul>
            </div>

            <div class="auth-card">
                <div class="auth-card-head">
                    <h2>Đăng ký tài khoản</h2>
                    <p>Điền thông tin bên dưới để bắt đầu mua sắm tại Lumea.</p>
                </div>

                <div id="registerAlert" class="form-alert" role="alert" hidden></div>

                <form
                    id="registerForm"
                    class="auth-form"
                    action="<?= FormatHelper::e(app_url('api/register.php')) ?>"
                    method="post"
                    novalidate
                >
                    <?= CsrfHelper::input('register') ?>
                    <?php if ($redirectParam !== ''): ?>
                        <input type="hidden" name="redirect" value="<?= FormatHelper::e($redirectParam) ?>">
                    <?php endif; ?>

                    <div class="form-field">
                        <label for="regFullName">Họ và tên <span class="req">*</span></label>
                        <input
                            type="text"
                            id="regFullName"
                            name="full_name"
                            autocomplete="name"
                            placeholder="Nguyễn Ngọc Anh"
                            required
                        >
                        <small class="field-error" data-error-for="full_name"></small>
                    </div>

                    <div class="form-row-2">
                        <div class="form-field">
                            <label for="regUsername">Tên đăng nhập <span class="req">*</span></label>
                            <input
                                type="text"
                                id="regUsername"
                                name="username"
                                autocomplete="username"
                                placeholder="ngocanh99"
                                required
                            >
                            <small class="field-error" data-error-for="username"></small>
                        </div>

                        <div class="form-field">
                            <label for="regPhone">Số điện thoại <span class="req">*</span></label>
                            <input
                                type="tel"
                                id="regPhone"
                                name="phone"
                                autocomplete="tel"
                                placeholder="0908111222"
                                required
                            >
                            <small class="field-error" data-error-for="phone"></small>
                        </div>
                    </div>

                    <div class="form-field">
                        <label for="regEmail">Email <span class="req">*</span></label>
                        <input
                            type="email"
                            id="regEmail"
                            name="email"
                            autocomplete="email"
                            placeholder="ban@example.com"
                            required
                        >
                        <small class="field-error" data-error-for="email"></small>
                    </div>

                    <div class="form-row-2">
                        <div class="form-field">
                            <label for="regPassword">Mật khẩu <span class="req">*</span></label>
                            <div class="password-wrap">
                                <input
                                    type="password"
                                    id="regPassword"
                                    name="password"
                                    autocomplete="new-password"
                                    placeholder="Tối thiểu 6 ký tự"
                                    required
                                >
                                <button type="button" class="password-toggle" data-toggle-password="regPassword" aria-label="Hiện hoặc ẩn mật khẩu">Hiện</button>
                            </div>
                            <small class="field-error" data-error-for="password"></small>
                        </div>

                        <div class="form-field">
                            <label for="regPasswordConfirm">Nhập lại mật khẩu <span class="req">*</span></label>
                            <div class="password-wrap">
                                <input
                                    type="password"
                                    id="regPasswordConfirm"
                                    name="password_confirm"
                                    autocomplete="new-password"
                                    placeholder="Nhập lại mật khẩu"
                                    required
                                >
                                <button type="button" class="password-toggle" data-toggle-password="regPasswordConfirm" aria-label="Hiện hoặc ẩn mật khẩu">Hiện</button>
                            </div>
                            <small class="field-error" data-error-for="password_confirm"></small>
                        </div>
                    </div>

                    <button type="submit" id="registerSubmitBtn" class="btn btn-primary btn-block">
                        Tạo tài khoản
                    </button>
                </form>

                <p class="auth-switch">
                    Đã có tài khoản?
                    <a href="<?= FormatHelper::e(app_url('login.php' . ($redirectParam !== '' ? '?redirect=' . rawurlencode($redirectParam) : ''))) ?>">
                        Đăng nhập ngay
                    </a>
                </p>
            </div>
        </div>
    </div>
</section>

<script src="<?= FormatHelper::e(app_url('assets/js/auth.js')) ?>" defer></script>
<?php require __DIR__ . '/includes/footer.php'; ?>

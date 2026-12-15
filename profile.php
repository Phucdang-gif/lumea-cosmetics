<?php

declare(strict_types=1);

use App\Entities\UserAddress;
use App\Helpers\CsrfHelper;
use App\Helpers\FormatHelper;
use App\Services\AuthService;

require_once __DIR__ . '/config/database.php';

$authService = new AuthService(get_pdo());
$customer    = $authService->getCurrentCustomer(true);

if ($customer === null) {
    header('Location: ' . app_url('login.php?login_required=1&redirect=profile.php'));
    exit;
}

$flashSuccess  = '';
$flashError    = '';
$activeSection = 'info';

$profileErrors  = [];
$passwordErrors = [];
$addressErrors  = [];

$profileForm = [
    'full_name' => $customer->getFullName(),
    'phone'     => $customer->getPhone(),
];

$editingAddressId = isset($_GET['edit_address']) ? (int) $_GET['edit_address'] : 0;
$addressForm = [
    'id'              => 0,
    'recipient_name'  => $customer->getFullName(),
    'recipient_phone' => $customer->getPhone(),
    'address_detail'  => '',
    'ward'            => '',
    'district'        => '',
    'province'        => '',
    'is_default'      => empty($customer->getAddresses()) ? 1 : 0,
];

if (!empty($_SESSION['_profile_flash']) && is_array($_SESSION['_profile_flash'])) {
    $flashSuccess  = (string) ($_SESSION['_profile_flash']['success'] ?? '');
    $flashError    = (string) ($_SESSION['_profile_flash']['error'] ?? '');
    $activeSection = (string) ($_SESSION['_profile_flash']['section'] ?? 'info');
    unset($_SESSION['_profile_flash']);
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if (!CsrfHelper::verifyRequest('profile')) {
        $flashError = 'Phiên làm việc đã hết hạn. Vui lòng thử lại.';
    } elseif ($action === 'update_profile') {
        $activeSection = 'info';
        $profileForm = [
            'full_name' => trim((string) ($_POST['full_name'] ?? '')),
            'phone'     => trim((string) ($_POST['phone'] ?? '')),
        ];
        $res = $authService->updateProfile($customer->getId(), $profileForm);
        if ($res['ok']) {
            $_SESSION['_profile_flash'] = ['success' => $res['message'], 'section' => 'info'];
            header('Location: ' . app_url('profile.php#info'));
            exit;
        }
        $flashError    = $res['message'];
        $profileErrors = $res['errors'] ?? [];
    } elseif ($action === 'change_password') {
        $activeSection = 'password';
        $res = $authService->changePassword(
            $customer->getId(),
            (string) ($_POST['current_password'] ?? ''),
            (string) ($_POST['new_password'] ?? ''),
            (string) ($_POST['confirm_password'] ?? '')
        );
        if ($res['ok']) {
            $_SESSION['_profile_flash'] = ['success' => $res['message'], 'section' => 'password'];
            header('Location: ' . app_url('profile.php#password'));
            exit;
        }
        $flashError     = $res['message'];
        $passwordErrors = $res['errors'] ?? [];
    } elseif ($action === 'save_address') {
        $activeSection = 'addresses';
        $addrId = (int) ($_POST['address_id'] ?? 0);
        $addressForm = [
            'id'              => $addrId,
            'recipient_name'  => trim((string) ($_POST['recipient_name'] ?? '')),
            'recipient_phone' => trim((string) ($_POST['recipient_phone'] ?? '')),
            'address_detail'  => trim((string) ($_POST['address_detail'] ?? '')),
            'ward'            => trim((string) ($_POST['ward'] ?? '')),
            'district'        => trim((string) ($_POST['district'] ?? '')),
            'province'        => trim((string) ($_POST['province'] ?? '')),
            'is_default'      => !empty($_POST['is_default']) ? 1 : 0,
        ];
        $res = $authService->saveAddress($customer->getId(), $addressForm, $addrId > 0 ? $addrId : null);
        if ($res['ok']) {
            $_SESSION['_profile_flash'] = ['success' => $res['message'], 'section' => 'addresses'];
            header('Location: ' . app_url('profile.php#addresses'));
            exit;
        }
        $flashError       = $res['message'];
        $addressErrors    = $res['errors'] ?? [];
        $editingAddressId = $addrId;
    } elseif ($action === 'set_default_address') {
        $addrId = (int) ($_POST['address_id'] ?? 0);
        $res    = $authService->setDefaultAddress($customer->getId(), $addrId);
        $_SESSION['_profile_flash'] = [
            'success' => $res['ok'] ? $res['message'] : '',
            'error'   => $res['ok'] ? '' : $res['message'],
            'section' => 'addresses',
        ];
        header('Location: ' . app_url('profile.php#addresses'));
        exit;
    } elseif ($action === 'delete_address') {
        $addrId = (int) ($_POST['address_id'] ?? 0);
        $res    = $authService->deleteAddress($customer->getId(), $addrId);
        $_SESSION['_profile_flash'] = [
            'success' => $res['ok'] ? $res['message'] : '',
            'error'   => $res['ok'] ? '' : $res['message'],
            'section' => 'addresses',
        ];
        header('Location: ' . app_url('profile.php#addresses'));
        exit;
    }
}

// Tải lại danh sách địa chỉ mới nhất
$addresses = $authService->getAddresses($customer->getId());

// Nếu đang chọn sửa một địa chỉ từ GET (và chưa có lỗi POST đè lên)
if ($editingAddressId > 0 && empty($addressErrors)) {
    foreach ($addresses as $addr) {
        if ($addr->getId() === $editingAddressId) {
            $addressForm = [
                'id'              => $addr->getId(),
                'recipient_name'  => $addr->getRecipientName(),
                'recipient_phone' => $addr->getRecipientPhone(),
                'address_detail'  => $addr->getAddressDetail(),
                'ward'            => (string) ($addr->getWard() ?? ''),
                'district'        => $addr->getDistrict(),
                'province'        => $addr->getProvince(),
                'is_default'      => $addr->isDefault() ? 1 : 0,
            ];
            $activeSection = 'addresses';
            break;
        }
    }
}

$avatarInitial = mb_strtoupper(mb_substr($customer->getFullName(), 0, 1, 'UTF-8'), 'UTF-8');

$pageTitle = 'Tài khoản của tôi';
require __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="<?= FormatHelper::e(app_url('index.php')) ?>">Trang chủ</a>
            <span>/</span>
            <span>Tài khoản của tôi</span>
        </nav>

        <?php if ($flashSuccess !== ''): ?>
            <div class="form-alert form-alert-success" role="status">
                <?= FormatHelper::e($flashSuccess) ?>
            </div>
        <?php endif; ?>

        <?php if ($flashError !== ''): ?>
            <div class="form-alert form-alert-error" role="alert">
                <?= FormatHelper::e($flashError) ?>
            </div>
        <?php endif; ?>

        <div class="profile-layout">
            <aside class="profile-sidebar">
                <div class="profile-avatar-box">
                    <span class="profile-avatar"><?= FormatHelper::e($avatarInitial) ?></span>
                    <div class="profile-avatar-meta">
                        <strong><?= FormatHelper::e($customer->getFullName()) ?></strong>
                        <small><?= FormatHelper::e($customer->getEmail()) ?></small>
                    </div>
                </div>

                <nav class="profile-nav" aria-label="Điều hướng tài khoản">
                    <a href="#info" class="profile-nav-link <?= $activeSection === 'info' ? 'is-active' : '' ?>">
                        <span>Thông tin cá nhân</span>
                    </a>
                    <a href="#addresses" class="profile-nav-link <?= $activeSection === 'addresses' ? 'is-active' : '' ?>">
                        <span>Sổ địa chỉ giao hàng</span>
                        <span>(<?= count($addresses) ?>)</span>
                    </a>
                    <a href="#password" class="profile-nav-link <?= $activeSection === 'password' ? 'is-active' : '' ?>">
                        <span>Đổi mật khẩu</span>
                    </a>
                    <a href="<?= FormatHelper::e(app_url('order_history.php')) ?>" class="profile-nav-link">
                        <span>Lịch sử mua hàng</span>
                    </a>
                    <form action="<?= FormatHelper::e(app_url('logout.php')) ?>" method="post" style="margin-top:10px;">
                        <?= CsrfHelper::input('logout') ?>
                        <button type="submit" class="btn btn-outline btn-sm btn-block">Đăng xuất</button>
                    </form>
                </nav>
            </aside>

            <div class="profile-content">
                <!-- 1. Thông tin cá nhân -->
                <section class="profile-card" id="info">
                    <div class="profile-card-head">
                        <div>
                            <h2>Thông tin cá nhân</h2>
                            <p>Cập nhật họ tên và số điện thoại liên hệ cho đơn hàng của bạn.</p>
                        </div>
                    </div>

                    <form action="<?= FormatHelper::e(app_url('profile.php#info')) ?>" method="post" class="auth-form" novalidate>
                        <?= CsrfHelper::input('profile') ?>
                        <input type="hidden" name="action" value="update_profile">

                        <div class="form-row-2">
                            <div class="form-field">
                                <label for="profUsername">Tên đăng nhập</label>
                                <input type="text" id="profUsername" value="<?= FormatHelper::e($customer->getUsername()) ?>" readonly>
                            </div>
                            <div class="form-field">
                                <label for="profEmail">Email</label>
                                <input type="email" id="profEmail" value="<?= FormatHelper::e($customer->getEmail()) ?>" readonly>
                            </div>
                        </div>

                        <div class="form-row-2">
                            <div class="form-field">
                                <label for="profFullName">Họ và tên <span class="req">*</span></label>
                                <input
                                    type="text"
                                    id="profFullName"
                                    name="full_name"
                                    value="<?= FormatHelper::e($profileForm['full_name']) ?>"
                                    class="<?= isset($profileErrors['full_name']) ? 'is-invalid' : '' ?>"
                                    required
                                >
                                <small class="field-error"><?= FormatHelper::e($profileErrors['full_name'] ?? '') ?></small>
                            </div>

                            <div class="form-field">
                                <label for="profPhone">Số điện thoại <span class="req">*</span></label>
                                <input
                                    type="tel"
                                    id="profPhone"
                                    name="phone"
                                    value="<?= FormatHelper::e($profileForm['phone']) ?>"
                                    class="<?= isset($profileErrors['phone']) ? 'is-invalid' : '' ?>"
                                    required
                                >
                                <small class="field-error"><?= FormatHelper::e($profileErrors['phone'] ?? '') ?></small>
                            </div>
                        </div>

                        <div>
                            <button type="submit" class="btn btn-primary">Lưu thông tin</button>
                        </div>
                    </form>
                </section>

                <!-- 2. Sổ địa chỉ giao hàng -->
                <section class="profile-card" id="addresses">
                    <div class="profile-card-head">
                        <div>
                            <h2>Sổ địa chỉ giao hàng</h2>
                            <p>Quản lý địa chỉ nhận hàng để tự động điền khi thanh toán.</p>
                        </div>
                    </div>

                    <?php if (empty($addresses)): ?>
                        <p class="address-text" style="margin-bottom:18px;">Bạn chưa có địa chỉ giao hàng nào. Hãy thêm địa chỉ đầu tiên bên dưới.</p>
                    <?php else: ?>
                        <div class="address-grid">
                            <?php foreach ($addresses as $addr): ?>
                                <?php /** @var UserAddress $addr */ ?>
                                <article class="address-card <?= $addr->isDefault() ? 'is-default' : '' ?>">
                                    <div class="address-card-top">
                                        <strong><?= FormatHelper::e($addr->getRecipientName()) ?></strong>
                                        <?php if ($addr->isDefault()): ?>
                                            <span class="address-badge">Mặc định</span>
                                        <?php endif; ?>
                                    </div>
                                    <p class="address-text">SĐT: <?= FormatHelper::e($addr->getRecipientPhone()) ?></p>
                                    <p class="address-text"><?= FormatHelper::e($addr->getFullAddress()) ?></p>
                                    <div class="address-actions">
                                        <a href="<?= FormatHelper::e(app_url('profile.php?edit_address=' . $addr->getId() . '#addressForm')) ?>" class="btn btn-outline btn-sm">
                                            Sửa
                                        </a>
                                        <?php if (!$addr->isDefault()): ?>
                                            <form action="<?= FormatHelper::e(app_url('profile.php#addresses')) ?>" method="post">
                                                <?= CsrfHelper::input('profile') ?>
                                                <input type="hidden" name="action" value="set_default_address">
                                                <input type="hidden" name="address_id" value="<?= $addr->getId() ?>">
                                                <button type="submit" class="btn btn-outline btn-sm">Đặt mặc định</button>
                                            </form>
                                        <?php endif; ?>
                                        <form action="<?= FormatHelper::e(app_url('profile.php#addresses')) ?>" method="post" onsubmit="return confirm('Bạn có chắc muốn xoá địa chỉ này?');">
                                            <?= CsrfHelper::input('profile') ?>
                                            <input type="hidden" name="action" value="delete_address">
                                            <input type="hidden" name="address_id" value="<?= $addr->getId() ?>">
                                            <button type="submit" class="btn btn-danger-outline btn-sm">Xoá</button>
                                        </form>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="address-form-box" id="addressForm">
                        <h3><?= $addressForm['id'] > 0 ? 'Chỉnh sửa địa chỉ' : 'Thêm địa chỉ giao hàng mới' ?></h3>
                        <form action="<?= FormatHelper::e(app_url('profile.php#addressForm')) ?>" method="post" class="auth-form" novalidate>
                            <?= CsrfHelper::input('profile') ?>
                            <input type="hidden" name="action" value="save_address">
                            <input type="hidden" name="address_id" value="<?= (int) $addressForm['id'] ?>">

                            <div class="form-row-2">
                                <div class="form-field">
                                    <label for="addrName">Tên người nhận <span class="req">*</span></label>
                                    <input
                                        type="text"
                                        id="addrName"
                                        name="recipient_name"
                                        value="<?= FormatHelper::e($addressForm['recipient_name']) ?>"
                                        class="<?= isset($addressErrors['recipient_name']) ? 'is-invalid' : '' ?>"
                                        required
                                    >
                                    <small class="field-error"><?= FormatHelper::e($addressErrors['recipient_name'] ?? '') ?></small>
                                </div>
                                <div class="form-field">
                                    <label for="addrPhone">Số điện thoại nhận hàng <span class="req">*</span></label>
                                    <input
                                        type="tel"
                                        id="addrPhone"
                                        name="recipient_phone"
                                        value="<?= FormatHelper::e($addressForm['recipient_phone']) ?>"
                                        class="<?= isset($addressErrors['recipient_phone']) ? 'is-invalid' : '' ?>"
                                        required
                                    >
                                    <small class="field-error"><?= FormatHelper::e($addressErrors['recipient_phone'] ?? '') ?></small>
                                </div>
                            </div>

                            <div class="form-field">
                                <label for="addrDetail">Số nhà, tên đường <span class="req">*</span></label>
                                <input
                                    type="text"
                                    id="addrDetail"
                                    name="address_detail"
                                    value="<?= FormatHelper::e($addressForm['address_detail']) ?>"
                                    placeholder="Ví dụ: 273 An Dương Vương"
                                    class="<?= isset($addressErrors['address_detail']) ? 'is-invalid' : '' ?>"
                                    required
                                >
                                <small class="field-error"><?= FormatHelper::e($addressErrors['address_detail'] ?? '') ?></small>
                            </div>

                            <div class="form-row-3">
                                <div class="form-field">
                                    <label for="addrWard">Phường / Xã <span class="req">*</span></label>
                                    <input
                                        type="text"
                                        id="addrWard"
                                        name="ward"
                                        value="<?= FormatHelper::e($addressForm['ward']) ?>"
                                        placeholder="Phường 3"
                                        class="<?= isset($addressErrors['ward']) ? 'is-invalid' : '' ?>"
                                        required
                                    >
                                    <small class="field-error"><?= FormatHelper::e($addressErrors['ward'] ?? '') ?></small>
                                </div>
                                <div class="form-field">
                                    <label for="addrDistrict">Quận / Huyện <span class="req">*</span></label>
                                    <input
                                        type="text"
                                        id="addrDistrict"
                                        name="district"
                                        value="<?= FormatHelper::e($addressForm['district']) ?>"
                                        placeholder="Quận 5"
                                        class="<?= isset($addressErrors['district']) ? 'is-invalid' : '' ?>"
                                        required
                                    >
                                    <small class="field-error"><?= FormatHelper::e($addressErrors['district'] ?? '') ?></small>
                                </div>
                                <div class="form-field">
                                    <label for="addrProvince">Tỉnh / Thành phố <span class="req">*</span></label>
                                    <input
                                        type="text"
                                        id="addrProvince"
                                        name="province"
                                        value="<?= FormatHelper::e($addressForm['province']) ?>"
                                        placeholder="TP. Hồ Chí Minh"
                                        class="<?= isset($addressErrors['province']) ? 'is-invalid' : '' ?>"
                                        required
                                    >
                                    <small class="field-error"><?= FormatHelper::e($addressErrors['province'] ?? '') ?></small>
                                </div>
                            </div>

                            <label class="checkbox-inline">
                                <input type="checkbox" name="is_default" value="1" <?= !empty($addressForm['is_default']) ? 'checked' : '' ?>>
                                <span>Đặt làm địa chỉ giao hàng mặc định</span>
                            </label>

                            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                                <button type="submit" class="btn btn-primary">
                                    <?= $addressForm['id'] > 0 ? 'Cập nhật địa chỉ' : 'Thêm địa chỉ' ?>
                                </button>
                                <?php if ($addressForm['id'] > 0): ?>
                                    <a href="<?= FormatHelper::e(app_url('profile.php#addresses')) ?>" class="btn btn-outline">Huỷ sửa</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </section>

                <!-- 3. Đổi mật khẩu -->
                <section class="profile-card" id="password">
                    <div class="profile-card-head">
                        <div>
                            <h2>Đổi mật khẩu</h2>
                            <p>Nên sử dụng mật khẩu mạnh từ 6 ký tự trở lên để bảo vệ tài khoản.</p>
                        </div>
                    </div>

                    <form action="<?= FormatHelper::e(app_url('profile.php#password')) ?>" method="post" class="auth-form" novalidate>
                        <?= CsrfHelper::input('profile') ?>
                        <input type="hidden" name="action" value="change_password">

                        <div class="form-field">
                            <label for="curPass">Mật khẩu hiện tại <span class="req">*</span></label>
                            <div class="password-wrap">
                                <input
                                    type="password"
                                    id="curPass"
                                    name="current_password"
                                    autocomplete="current-password"
                                    class="<?= isset($passwordErrors['current_password']) ? 'is-invalid' : '' ?>"
                                    required
                                >
                                <button type="button" class="password-toggle" data-toggle-password="curPass">Hiện</button>
                            </div>
                            <small class="field-error"><?= FormatHelper::e($passwordErrors['current_password'] ?? '') ?></small>
                        </div>

                        <div class="form-row-2">
                            <div class="form-field">
                                <label for="newPass">Mật khẩu mới <span class="req">*</span></label>
                                <div class="password-wrap">
                                    <input
                                        type="password"
                                        id="newPass"
                                        name="new_password"
                                        autocomplete="new-password"
                                        placeholder="Tối thiểu 6 ký tự"
                                        class="<?= isset($passwordErrors['new_password']) ? 'is-invalid' : '' ?>"
                                        required
                                    >
                                    <button type="button" class="password-toggle" data-toggle-password="newPass">Hiện</button>
                                </div>
                                <small class="field-error"><?= FormatHelper::e($passwordErrors['new_password'] ?? '') ?></small>
                            </div>

                            <div class="form-field">
                                <label for="cfmPass">Nhập lại mật khẩu mới <span class="req">*</span></label>
                                <div class="password-wrap">
                                    <input
                                        type="password"
                                        id="cfmPass"
                                        name="confirm_password"
                                        autocomplete="new-password"
                                        class="<?= isset($passwordErrors['confirm_password']) ? 'is-invalid' : '' ?>"
                                        required
                                    >
                                    <button type="button" class="password-toggle" data-toggle-password="cfmPass">Hiện</button>
                                </div>
                                <small class="field-error"><?= FormatHelper::e($passwordErrors['confirm_password'] ?? '') ?></small>
                            </div>
                        </div>

                        <div>
                            <button type="submit" class="btn btn-primary">Cập nhật mật khẩu</button>
                        </div>
                    </form>
                </section>
            </div>
        </div>
    </div>
</section>

<script src="<?= FormatHelper::e(app_url('assets/js/auth.js')) ?>" defer></script>
<?php require __DIR__ . '/includes/footer.php'; ?>

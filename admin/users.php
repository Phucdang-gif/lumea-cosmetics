<?php

declare(strict_types=1);

use App\Helpers\CsrfHelper;
use App\Helpers\FormatHelper;
use App\Services\UserManagementService;

require_once __DIR__ . '/includes/auth_guard.php';

$currentAdmin = require_admin_page();
$userService  = new UserManagementService(get_pdo());

$flashSuccess = '';
$flashError   = '';
$formErrors   = [];

if (!empty($_SESSION['_admin_users_flash']) && is_array($_SESSION['_admin_users_flash'])) {
    $flashSuccess = (string) ($_SESSION['_admin_users_flash']['success'] ?? '');
    $flashError   = (string) ($_SESSION['_admin_users_flash']['error'] ?? '');
    unset($_SESSION['_admin_users_flash']);
}

$editingId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$formData  = [
    'id'          => 0,
    'username'    => '',
    'full_name'   => '',
    'email'       => '',
    'phone'       => '',
    'role'        => 'customer',
    'admin_level' => 'staff',
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if (!CsrfHelper::verifyRequest('admin_users')) {
        $flashError = 'Phiên làm việc đã hết hạn. Vui lòng thử lại.';
    } elseif ($action === 'toggle_status') {
        $uid = (int) ($_POST['user_id'] ?? 0);
        $res = $userService->toggleStatus($uid, $currentAdmin->getId());
        $_SESSION['_admin_users_flash'] = [
            'success' => $res['ok'] ? $res['message'] : '',
            'error'   => $res['ok'] ? '' : $res['message'],
        ];
        header('Location: ' . app_url('admin/users.php'));
        exit;
    } elseif ($action === 'save_user') {
        $uid = (int) ($_POST['user_id'] ?? 0);
        $formData = [
            'id'          => $uid,
            'username'    => trim((string) ($_POST['username'] ?? '')),
            'full_name'   => trim((string) ($_POST['full_name'] ?? '')),
            'email'       => trim((string) ($_POST['email'] ?? '')),
            'phone'       => trim((string) ($_POST['phone'] ?? '')),
            'role'        => (string) ($_POST['role'] ?? 'customer'),
            'admin_level' => (string) ($_POST['admin_level'] ?? 'staff'),
            'password'    => (string) ($_POST['password'] ?? ''),
        ];

        $res = $uid > 0
            ? $userService->updateUser($uid, $formData, $currentAdmin->getId())
            : $userService->createUser($formData);

        if ($res['ok']) {
            $_SESSION['_admin_users_flash'] = ['success' => $res['message']];
            header('Location: ' . app_url('admin/users.php'));
            exit;
        }
        $flashError = $res['message'];
        $formErrors = $res['errors'] ?? [];
        $editingId  = $uid;
    }
}

if ($editingId > 0 && empty($formErrors)) {
    $editRow = $userService->findById($editingId);
    if ($editRow !== null) {
        $formData = [
            'id'          => (int) $editRow['id'],
            'username'    => (string) $editRow['username'],
            'full_name'   => (string) $editRow['full_name'],
            'email'       => (string) $editRow['email'],
            'phone'       => (string) $editRow['phone'],
            'role'        => (string) $editRow['role'],
            'admin_level' => (string) ($editRow['admin_level'] ?: 'staff'),
        ];
    }
}

$filters = [
    'q'      => trim((string) ($_GET['q'] ?? '')),
    'role'   => trim((string) ($_GET['role'] ?? '')),
    'status' => trim((string) ($_GET['status'] ?? '')),
];
$users = $userService->listUsers($filters);

$adminPageTitle  = 'Quản lý người dùng';
$adminActiveMenu = 'users';
require __DIR__ . '/includes/header.php';
?>

<?php if ($flashSuccess !== ''): ?>
    <div class="admin-alert admin-alert-success"><?= FormatHelper::e($flashSuccess) ?></div>
<?php endif; ?>
<?php if ($flashError !== ''): ?>
    <div class="admin-alert admin-alert-error"><?= FormatHelper::e($flashError) ?></div>
<?php endif; ?>

<!-- Form Thêm / Sửa người dùng -->
<section class="admin-card" id="userForm">
    <div class="admin-card-head">
        <h2><?= $formData['id'] > 0 ? 'Chỉnh sửa người dùng #' . (int) $formData['id'] : 'Thêm người dùng mới' ?></h2>
        <?php if ($formData['id'] > 0): ?>
            <a href="<?= FormatHelper::e(app_url('admin/users.php')) ?>" class="admin-btn admin-btn-outline admin-btn-sm">Huỷ sửa</a>
        <?php endif; ?>
    </div>

    <form action="<?= FormatHelper::e(app_url('admin/users.php#userForm')) ?>" method="post" class="admin-form" novalidate>
        <?= CsrfHelper::input('admin_users') ?>
        <input type="hidden" name="action" value="save_user">
        <input type="hidden" name="user_id" value="<?= (int) $formData['id'] ?>">

        <div class="admin-grid-3">
            <div class="admin-field">
                <label for="uFullName">Họ và tên *</label>
                <input type="text" id="uFullName" name="full_name" value="<?= FormatHelper::e($formData['full_name']) ?>" required>
                <?php if (isset($formErrors['full_name'])): ?><small class="admin-err"><?= FormatHelper::e($formErrors['full_name']) ?></small><?php endif; ?>
            </div>

            <div class="admin-field">
                <label for="uUsername">Tên đăng nhập *</label>
                <input
                    type="text"
                    id="uUsername"
                    name="username"
                    value="<?= FormatHelper::e($formData['username']) ?>"
                    <?= $formData['id'] > 0 ? 'readonly' : 'required' ?>
                >
                <?php if (isset($formErrors['username'])): ?><small class="admin-err"><?= FormatHelper::e($formErrors['username']) ?></small><?php endif; ?>
            </div>

            <div class="admin-field">
                <label for="uEmail">Email *</label>
                <input type="email" id="uEmail" name="email" value="<?= FormatHelper::e($formData['email']) ?>" required>
                <?php if (isset($formErrors['email'])): ?><small class="admin-err"><?= FormatHelper::e($formErrors['email']) ?></small><?php endif; ?>
            </div>
        </div>

        <div class="admin-grid-3">
            <div class="admin-field">
                <label for="uPhone">Số điện thoại *</label>
                <input type="tel" id="uPhone" name="phone" value="<?= FormatHelper::e($formData['phone']) ?>" required>
                <?php if (isset($formErrors['phone'])): ?><small class="admin-err"><?= FormatHelper::e($formErrors['phone']) ?></small><?php endif; ?>
            </div>

            <div class="admin-field">
                <label for="uRole">Vai trò</label>
                <select id="uRole" name="role">
                    <option value="customer" <?= $formData['role'] === 'customer' ? 'selected' : '' ?>>Khách hàng (Customer)</option>
                    <option value="admin" <?= $formData['role'] === 'admin' ? 'selected' : '' ?>>Quản trị viên (Admin)</option>
                </select>
            </div>

            <div class="admin-field">
                <label for="uPass"><?= $formData['id'] > 0 ? 'Mật khẩu mới (để trống nếu giữ nguyên)' : 'Mật khẩu *' ?></label>
                <input type="password" id="uPass" name="password" placeholder="Tối thiểu 6 ký tự" <?= $formData['id'] > 0 ? '' : 'required' ?>>
                <?php if (isset($formErrors['password'])): ?><small class="admin-err"><?= FormatHelper::e($formErrors['password']) ?></small><?php endif; ?>
            </div>
        </div>

        <div>
            <button type="submit" class="admin-btn admin-btn-primary">
                <?= $formData['id'] > 0 ? 'Lưu thay đổi' : 'Tạo người dùng' ?>
            </button>
        </div>
    </form>
</section>

<!-- Bộ lọc & Danh sách người dùng -->
<section class="admin-card">
    <div class="admin-card-head">
        <h2>Danh sách người dùng (<?= count($users) ?>)</h2>
    </div>

    <form action="<?= FormatHelper::e(app_url('admin/users.php')) ?>" method="get" class="admin-filter-bar">
        <input type="search" name="q" value="<?= FormatHelper::e($filters['q']) ?>" placeholder="Tìm theo tên, username, email, SĐT...">
        <select name="role">
            <option value="">Tất cả vai trò</option>
            <option value="customer" <?= $filters['role'] === 'customer' ? 'selected' : '' ?>>Khách hàng</option>
            <option value="admin" <?= $filters['role'] === 'admin' ? 'selected' : '' ?>>Quản trị viên</option>
        </select>
        <select name="status">
            <option value="">Tất cả trạng thái</option>
            <option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>>Đang hoạt động</option>
            <option value="locked" <?= $filters['status'] === 'locked' ? 'selected' : '' ?>>Đã khoá</option>
        </select>
        <button type="submit" class="admin-btn admin-btn-primary admin-btn-sm">Lọc</button>
        <a href="<?= FormatHelper::e(app_url('admin/users.php')) ?>" class="admin-btn admin-btn-outline admin-btn-sm">Đặt lại</a>
    </form>

    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Họ tên / Username</th>
                    <th>Email / SĐT</th>
                    <th>Vai trò</th>
                    <th>Đơn hàng</th>
                    <th>Trạng thái</th>
                    <th class="num">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr><td colspan="7" class="admin-empty">Không tìm thấy người dùng phù hợp.</td></tr>
                <?php else: ?>
                    <?php foreach ($users as $u): ?>
                        <?php $isSelf = ((int) $u['id'] === $currentAdmin->getId()); ?>
                        <tr>
                            <td>#<?= (int) $u['id'] ?></td>
                            <td>
                                <strong><?= FormatHelper::e((string) $u['full_name']) ?></strong>
                                <div class="admin-sub-cell">@<?= FormatHelper::e((string) $u['username']) ?></div>
                            </td>
                            <td>
                                <div><?= FormatHelper::e((string) $u['email']) ?></div>
                                <div class="admin-sub-cell"><?= FormatHelper::e((string) $u['phone']) ?></div>
                            </td>
                            <td>
                                <span class="admin-badge <?= $u['role'] === 'admin' ? 'badge-info' : 'badge-neutral' ?>">
                                    <?= $u['role'] === 'admin' ? 'Admin' : 'Khách hàng' ?>
                                </span>
                            </td>
                            <td><?= (int) $u['order_count'] ?></td>
                            <td>
                                <span class="admin-badge <?= $u['status'] === 'active' ? 'badge-success' : 'badge-danger' ?>">
                                    <?= $u['status'] === 'active' ? 'Hoạt động' : 'Bị khoá' ?>
                                </span>
                            </td>
                            <td class="num">
                                <div class="admin-row-actions">
                                    <a href="<?= FormatHelper::e(app_url('admin/users.php?edit=' . (int) $u['id'] . '#userForm')) ?>" class="admin-btn admin-btn-outline admin-btn-xs">
                                        Sửa
                                    </a>
                                    <?php if (!$isSelf): ?>
                                        <form action="<?= FormatHelper::e(app_url('admin/users.php')) ?>" method="post" onsubmit="return confirm('Xác nhận <?= $u['status'] === 'active' ? 'KHOÁ' : 'MỞ KHOÁ' ?> tài khoản @<?= FormatHelper::e((string) $u['username']) ?>?');">
                                            <?= CsrfHelper::input('admin_users') ?>
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                            <button type="submit" class="admin-btn <?= $u['status'] === 'active' ? 'admin-btn-danger' : 'admin-btn-primary' ?> admin-btn-xs">
                                                <?= $u['status'] === 'active' ? 'Khoá' : 'Mở khoá' ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

<?php

declare(strict_types=1);

namespace App\Services;

use App\Entities\Admin;
use App\Entities\Customer;
use App\Entities\UserAddress;
use PDO;
use Throwable;

/**
 * Dịch vụ xác thực & quản lý tài khoản người dùng (tách biệt phiên user và admin).
 */
class AuthService
{
    public const SESSION_USER_KEY  = 'user';
    public const SESSION_ADMIN_KEY = 'admin';

    /** @var PDO */
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public static function ensureSession(): void
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }
    }

    /**
     * Làm sạch URL chuyển hướng nội bộ, chặn Open Redirect.
     */
    public static function sanitizeRedirect(?string $redirect, string $fallback = 'index.php'): string
    {
        $fallbackUrl = app_url($fallback);
        $raw = trim((string) ($redirect ?? ''));
        if ($raw === '') {
            return $fallbackUrl;
        }

        // Chặn URL tuyệt đối, protocol-relative, backslash hoặc ký tự điều khiển
        if (
            preg_match('#^(?:[a-z][a-z0-9+.-]*:|//)#i', $raw)
            || strpos($raw, '\\') !== false
            || preg_match('/[\r\n\0]/', $raw)
        ) {
            return $fallbackUrl;
        }

        // Nếu đường dẫn đã có BASE_URL ở đầu thì giữ nguyên
        if (BASE_URL !== '' && strpos($raw, BASE_URL . '/') === 0) {
            return $raw;
        }

        return app_url(ltrim($raw, '/'));
    }

    public static function normalizePhone(string $phone): string
    {
        return preg_replace('/[\s.\-()]+/', '', trim($phone)) ?? '';
    }

    public static function isValidPhone(string $phone): bool
    {
        $normalized = self::normalizePhone($phone);
        return (bool) preg_match('/^(0|\+84)[0-9]{8,10}$/', $normalized);
    }

    // =========================================================
    // ĐĂNG KÝ KHÁCH HÀNG (END-USER)
    // =========================================================

    /**
     * Validate và tạo tài khoản khách hàng mới.
     *
     * @return array{ok:bool, message:string, errors?:array<string,string>, user?:array<string,mixed>}
     */
    public function registerCustomer(array $input, bool $autoLogin = true): array
    {
        self::ensureSession();

        $fullName        = trim((string) ($input['full_name'] ?? ''));
        $username        = trim((string) ($input['username'] ?? ''));
        $email           = mb_strtolower(trim((string) ($input['email'] ?? '')), 'UTF-8');
        $phone           = self::normalizePhone((string) ($input['phone'] ?? ''));
        $password        = (string) ($input['password'] ?? '');
        $passwordConfirm = (string) ($input['password_confirm'] ?? '');

        $errors = [];

        if ($fullName === '' || mb_strlen($fullName, 'UTF-8') < 2 || mb_strlen($fullName, 'UTF-8') > 100) {
            $errors['full_name'] = 'Họ tên phải từ 2 đến 100 ký tự.';
        }

        if ($username === '' || strlen($username) < 3 || strlen($username) > 50 || !preg_match('/^[a-zA-Z0-9_.-]+$/', $username)) {
            $errors['username'] = 'Tên đăng nhập gồm 3–50 ký tự (chữ cái không dấu, số, _, ., -).';
        }

        if ($email === '' || strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Email không đúng định dạng.';
        }

        if (!self::isValidPhone($phone)) {
            $errors['phone'] = 'Số điện thoại Việt Nam không hợp lệ (ví dụ: 0908111222).';
        }

        if (strlen($password) < 6 || strlen($password) > 72) {
            $errors['password'] = 'Mật khẩu phải từ 6 đến 72 ký tự.';
        }

        if ($passwordConfirm === '' || $password !== $passwordConfirm) {
            $errors['password_confirm'] = 'Mật khẩu nhập lại không khớp.';
        }

        if (!empty($errors)) {
            return [
                'ok'      => false,
                'message' => 'Vui lòng kiểm tra lại thông tin đăng ký.',
                'errors'  => $errors,
            ];
        }

        // Kiểm tra trùng username / email
        $stmt = $this->pdo->prepare(
            'SELECT username, email FROM users WHERE username = :username OR email = :email LIMIT 2'
        );
        $stmt->execute([
            ':username' => $username,
            ':email'    => $email,
        ]);
        $existingRows = $stmt->fetchAll();

        foreach ($existingRows as $row) {
            if (strcasecmp((string) $row['username'], $username) === 0) {
                $errors['username'] = 'Tên đăng nhập này đã được sử dụng.';
            }
            if (strcasecmp((string) $row['email'], $email) === 0) {
                $errors['email'] = 'Email này đã được đăng ký trước đó.';
            }
        }

        if (!empty($errors)) {
            return [
                'ok'      => false,
                'message' => 'Tên đăng nhập hoặc email đã tồn tại.',
                'errors'  => $errors,
            ];
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $insert = $this->pdo->prepare(
            'INSERT INTO users (username, email, password_hash, full_name, phone, role, status)
             VALUES (:username, :email, :password_hash, :full_name, :phone, \'customer\', \'active\')'
        );
        $insert->execute([
            ':username'      => $username,
            ':email'         => $email,
            ':password_hash' => $passwordHash,
            ':full_name'     => $fullName,
            ':phone'         => $phone,
        ]);

        $userId = (int) $this->pdo->lastInsertId();
        $sessionUser = [
            'id'        => $userId,
            'username'  => $username,
            'email'     => $email,
            'full_name' => $fullName,
            'phone'     => $phone,
            'role'      => 'customer',
        ];

        if ($autoLogin) {
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_regenerate_id(true);
            }
            $_SESSION[self::SESSION_USER_KEY] = $sessionUser;
        }

        return [
            'ok'      => true,
            'message' => 'Đăng ký tài khoản thành công!',
            'user'    => $sessionUser,
        ];
    }

    // =========================================================
    // ĐĂNG NHẬP / ĐĂNG XUẤT KHÁCH HÀNG (TÁCH PHIÊN USER)
    // =========================================================

    /**
     * @return array{ok:bool, code?:string, message:string, user?:array<string,mixed>}
     */
    public function loginCustomer(string $identifier, string $password): array
    {
        self::ensureSession();

        $identifier = trim($identifier);
        if ($identifier === '' || $password === '') {
            return [
                'ok'      => false,
                'code'    => 'missing_fields',
                'message' => 'Vui lòng nhập đầy đủ tên đăng nhập/email và mật khẩu.',
            ];
        }

        $stmt = $this->pdo->prepare(
            'SELECT id, username, email, password_hash, full_name, phone, role, status
             FROM users
             WHERE (email = :email_id OR username = :user_id) AND role = \'customer\'
             LIMIT 1'
        );
        $stmt->execute([
            ':email_id' => mb_strtolower($identifier, 'UTF-8'),
            ':user_id'  => $identifier,
        ]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($password, (string) $row['password_hash'])) {
            return [
                'ok'      => false,
                'code'    => 'invalid_credentials',
                'message' => 'Tên đăng nhập/email hoặc mật khẩu không chính xác.',
            ];
        }

        if ((string) $row['status'] !== 'active') {
            return [
                'ok'      => false,
                'code'    => 'account_locked',
                'message' => 'Tài khoản của bạn hiện đang bị khoá. Vui lòng liên hệ quản trị viên Lumea để được hỗ trợ.',
            ];
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }

        $sessionUser = [
            'id'        => (int) $row['id'],
            'username'  => (string) $row['username'],
            'email'     => (string) $row['email'],
            'full_name' => (string) $row['full_name'],
            'phone'     => (string) $row['phone'],
            'role'      => 'customer',
        ];
        $_SESSION[self::SESSION_USER_KEY] = $sessionUser;

        return [
            'ok'      => true,
            'message' => 'Đăng nhập thành công!',
            'user'    => $sessionUser,
        ];
    }

    /**
     * Chỉ huỷ phiên khách hàng, giữ nguyên phiên admin (nếu có).
     */
    public function logoutCustomer(): void
    {
        self::ensureSession();
        unset($_SESSION[self::SESSION_USER_KEY]);
    }

    public function getCurrentCustomerSession(): ?array
    {
        self::ensureSession();
        if (empty($_SESSION[self::SESSION_USER_KEY]) || !is_array($_SESSION[self::SESSION_USER_KEY])) {
            return null;
        }
        if (empty($_SESSION[self::SESSION_USER_KEY]['id']) || ($_SESSION[self::SESSION_USER_KEY]['role'] ?? '') !== 'customer') {
            return null;
        }

        return $_SESSION[self::SESSION_USER_KEY];
    }

    public function isCustomerLoggedIn(): bool
    {
        return $this->getCurrentCustomerSession() !== null;
    }

    /**
     * Tải lại thông tin Customer từ CSDL (kiểm tra cả trường hợp vừa bị khoá).
     */
    public function getCurrentCustomer(bool $withAddresses = false): ?Customer
    {
        $session = $this->getCurrentCustomerSession();
        if ($session === null) {
            return null;
        }

        $stmt = $this->pdo->prepare(
            'SELECT * FROM users WHERE id = :id AND role = \'customer\' LIMIT 1'
        );
        $stmt->execute([':id' => (int) $session['id']]);
        $row = $stmt->fetch();

        if (!$row || (string) $row['status'] !== 'active') {
            $this->logoutCustomer();
            return null;
        }

        // Đồng bộ lại thông tin hiển thị trong session
        $_SESSION[self::SESSION_USER_KEY]['full_name'] = (string) $row['full_name'];
        $_SESSION[self::SESSION_USER_KEY]['phone']     = (string) $row['phone'];
        $_SESSION[self::SESSION_USER_KEY]['email']     = (string) $row['email'];

        $addresses = $withAddresses ? $this->getAddresses((int) $row['id']) : [];

        return new Customer($row, $addresses);
    }

    // =========================================================
    // ĐĂNG NHẬP / ĐĂNG XUẤT ADMIN (TÁCH PHIÊN ADMIN — DÙNG CHO GIAI ĐOẠN 5)
    // =========================================================

    /**
     * @return array{ok:bool, code?:string, message:string, admin?:array<string,mixed>}
     */
    public function loginAdmin(string $identifier, string $password): array
    {
        self::ensureSession();

        $identifier = trim($identifier);
        if ($identifier === '' || $password === '') {
            return [
                'ok'      => false,
                'code'    => 'missing_fields',
                'message' => 'Vui lòng nhập đầy đủ tài khoản quản trị và mật khẩu.',
            ];
        }

        $stmt = $this->pdo->prepare(
            'SELECT id, username, email, password_hash, full_name, phone, role, status, staff_code, admin_level
             FROM users
             WHERE (email = :email_id OR username = :user_id) AND role = \'admin\'
             LIMIT 1'
        );
        $stmt->execute([
            ':email_id' => mb_strtolower($identifier, 'UTF-8'),
            ':user_id'  => $identifier,
        ]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($password, (string) $row['password_hash'])) {
            return [
                'ok'      => false,
                'code'    => 'invalid_credentials',
                'message' => 'Tài khoản quản trị hoặc mật khẩu không chính xác.',
            ];
        }

        if ((string) $row['status'] !== 'active') {
            return [
                'ok'      => false,
                'code'    => 'account_locked',
                'message' => 'Tài khoản quản trị này hiện đang bị khoá.',
            ];
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }

        $sessionAdmin = [
            'id'          => (int) $row['id'],
            'username'    => (string) $row['username'],
            'email'       => (string) $row['email'],
            'full_name'   => (string) $row['full_name'],
            'role'        => 'admin',
            'staff_code'  => $row['staff_code'] ?? null,
            'admin_level' => $row['admin_level'] ?? 'staff',
        ];
        $_SESSION[self::SESSION_ADMIN_KEY] = $sessionAdmin;

        return [
            'ok'      => true,
            'message' => 'Đăng nhập quản trị thành công!',
            'admin'   => $sessionAdmin,
        ];
    }

    /**
     * Chỉ huỷ phiên admin, giữ nguyên phiên khách hàng (nếu có).
     */
    public function logoutAdmin(): void
    {
        self::ensureSession();
        unset($_SESSION[self::SESSION_ADMIN_KEY]);
    }

    public function getCurrentAdmin(): ?Admin
    {
        self::ensureSession();
        if (empty($_SESSION[self::SESSION_ADMIN_KEY]['id'])) {
            return null;
        }

        $stmt = $this->pdo->prepare(
            'SELECT * FROM users WHERE id = :id AND role = \'admin\' LIMIT 1'
        );
        $stmt->execute([':id' => (int) $_SESSION[self::SESSION_ADMIN_KEY]['id']]);
        $row = $stmt->fetch();

        if (!$row || (string) $row['status'] !== 'active') {
            $this->logoutAdmin();
            return null;
        }

        return new Admin($row);
    }

    // =========================================================
    // HỒ SƠ CÁ NHÂN, ĐỔI MẬT KHẨU & SỔ ĐỊA CHỈ
    // =========================================================

    /**
     * @return array{ok:bool, message:string, errors?:array<string,string>}
     */
    public function updateProfile(int $userId, array $input): array
    {
        $fullName = trim((string) ($input['full_name'] ?? ''));
        $phone    = self::normalizePhone((string) ($input['phone'] ?? ''));

        $errors = [];
        if ($fullName === '' || mb_strlen($fullName, 'UTF-8') < 2 || mb_strlen($fullName, 'UTF-8') > 100) {
            $errors['full_name'] = 'Họ tên phải từ 2 đến 100 ký tự.';
        }
        if (!self::isValidPhone($phone)) {
            $errors['phone'] = 'Số điện thoại Việt Nam không hợp lệ.';
        }

        if (!empty($errors)) {
            return [
                'ok'      => false,
                'message' => 'Vui lòng kiểm tra lại thông tin cá nhân.',
                'errors'  => $errors,
            ];
        }

        $stmt = $this->pdo->prepare(
            'UPDATE users SET full_name = :full_name, phone = :phone WHERE id = :id AND role = \'customer\''
        );
        $stmt->execute([
            ':full_name' => $fullName,
            ':phone'     => $phone,
            ':id'        => $userId,
        ]);

        self::ensureSession();
        if (isset($_SESSION[self::SESSION_USER_KEY]) && (int) ($_SESSION[self::SESSION_USER_KEY]['id'] ?? 0) === $userId) {
            $_SESSION[self::SESSION_USER_KEY]['full_name'] = $fullName;
            $_SESSION[self::SESSION_USER_KEY]['phone']     = $phone;
        }

        return [
            'ok'      => true,
            'message' => 'Đã cập nhật thông tin cá nhân.',
        ];
    }

    /**
     * @return array{ok:bool, message:string, errors?:array<string,string>}
     */
    public function changePassword(
        int $userId,
        string $currentPassword,
        string $newPassword,
        string $confirmPassword
    ): array {
        $errors = [];

        if ($currentPassword === '') {
            $errors['current_password'] = 'Vui lòng nhập mật khẩu hiện tại.';
        }
        if (strlen($newPassword) < 6 || strlen($newPassword) > 72) {
            $errors['new_password'] = 'Mật khẩu mới phải từ 6 đến 72 ký tự.';
        }
        if ($confirmPassword === '' || $newPassword !== $confirmPassword) {
            $errors['confirm_password'] = 'Mật khẩu mới nhập lại không khớp.';
        }

        if (!empty($errors)) {
            return [
                'ok'      => false,
                'message' => 'Vui lòng kiểm tra lại thông tin đổi mật khẩu.',
                'errors'  => $errors,
            ];
        }

        $stmt = $this->pdo->prepare('SELECT password_hash FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $userId]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($currentPassword, (string) $row['password_hash'])) {
            return [
                'ok'      => false,
                'message' => 'Mật khẩu hiện tại không đúng.',
                'errors'  => ['current_password' => 'Mật khẩu hiện tại không đúng.'],
            ];
        }

        if (password_verify($newPassword, (string) $row['password_hash'])) {
            return [
                'ok'      => false,
                'message' => 'Mật khẩu mới phải khác mật khẩu hiện tại.',
                'errors'  => ['new_password' => 'Mật khẩu mới phải khác mật khẩu hiện tại.'],
            ];
        }

        $update = $this->pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        $update->execute([
            ':hash' => password_hash($newPassword, PASSWORD_DEFAULT),
            ':id'   => $userId,
        ]);

        return [
            'ok'      => true,
            'message' => 'Đổi mật khẩu thành công!',
        ];
    }

    /**
     * @return UserAddress[]
     */
    public function getAddresses(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM user_addresses WHERE user_id = :uid ORDER BY is_default DESC, id DESC'
        );
        $stmt->execute([':uid' => $userId]);

        $list = [];
        foreach ($stmt->fetchAll() as $row) {
            $list[] = new UserAddress($row);
        }
        return $list;
    }

    /**
     * Thêm mới hoặc cập nhật địa chỉ giao hàng của user.
     *
     * @return array{ok:bool, message:string, errors?:array<string,string>, address_id?:int}
     */
    public function saveAddress(int $userId, array $input, ?int $addressId = null): array
    {
        $recipientName  = trim((string) ($input['recipient_name'] ?? ''));
        $recipientPhone = self::normalizePhone((string) ($input['recipient_phone'] ?? ''));
        $addressDetail  = trim((string) ($input['address_detail'] ?? ''));
        $ward           = trim((string) ($input['ward'] ?? ''));
        $district       = trim((string) ($input['district'] ?? ''));
        $province       = trim((string) ($input['province'] ?? ''));
        $isDefault      = !empty($input['is_default']) ? 1 : 0;

        $errors = [];
        if ($recipientName === '' || mb_strlen($recipientName, 'UTF-8') < 2 || mb_strlen($recipientName, 'UTF-8') > 100) {
            $errors['recipient_name'] = 'Tên người nhận phải từ 2 đến 100 ký tự.';
        }
        if (!self::isValidPhone($recipientPhone)) {
            $errors['recipient_phone'] = 'Số điện thoại người nhận không hợp lệ.';
        }
        if ($addressDetail === '' || mb_strlen($addressDetail, 'UTF-8') > 255) {
            $errors['address_detail'] = 'Vui lòng nhập số nhà, tên đường.';
        }
        if ($ward === '' || mb_strlen($ward, 'UTF-8') > 100) {
            $errors['ward'] = 'Vui lòng nhập Phường/Xã.';
        }
        if ($district === '' || mb_strlen($district, 'UTF-8') > 100) {
            $errors['district'] = 'Vui lòng nhập Quận/Huyện.';
        }
        if ($province === '' || mb_strlen($province, 'UTF-8') > 100) {
            $errors['province'] = 'Vui lòng nhập Tỉnh/Thành phố.';
        }

        if (!empty($errors)) {
            return [
                'ok'      => false,
                'message' => 'Vui lòng kiểm tra lại thông tin địa chỉ.',
                'errors'  => $errors,
            ];
        }

        try {
            $this->pdo->beginTransaction();

            // Kiểm tra số lượng địa chỉ hiện có
            $countStmt = $this->pdo->prepare('SELECT COUNT(*) FROM user_addresses WHERE user_id = :uid');
            $countStmt->execute([':uid' => $userId]);
            $existingCount = (int) $countStmt->fetchColumn();

            if ($existingCount === 0) {
                $isDefault = 1;
            }

            if ($isDefault === 1) {
                $reset = $this->pdo->prepare('UPDATE user_addresses SET is_default = 0 WHERE user_id = :uid');
                $reset->execute([':uid' => $userId]);
            }

            if ($addressId !== null && $addressId > 0) {
                $check = $this->pdo->prepare('SELECT id FROM user_addresses WHERE id = :id AND user_id = :uid LIMIT 1');
                $check->execute([':id' => $addressId, ':uid' => $userId]);
                if (!$check->fetch()) {
                    $this->pdo->rollBack();
                    return [
                        'ok'      => false,
                        'message' => 'Không tìm thấy địa chỉ cần cập nhật.',
                    ];
                }

                $upd = $this->pdo->prepare(
                    'UPDATE user_addresses
                     SET recipient_name = :name,
                         recipient_phone = :phone,
                         address_detail = :detail,
                         ward = :ward,
                         district = :district,
                         province = :province,
                         is_default = :is_default
                     WHERE id = :id AND user_id = :uid'
                );
                $upd->execute([
                    ':name'       => $recipientName,
                    ':phone'      => $recipientPhone,
                    ':detail'     => $addressDetail,
                    ':ward'       => $ward,
                    ':district'   => $district,
                    ':province'   => $province,
                    ':is_default' => $isDefault,
                    ':id'         => $addressId,
                    ':uid'        => $userId,
                ]);
                $savedId = $addressId;
                $msg = 'Đã cập nhật địa chỉ giao hàng.';
            } else {
                $ins = $this->pdo->prepare(
                    'INSERT INTO user_addresses (user_id, recipient_name, recipient_phone, address_detail, ward, district, province, is_default)
                     VALUES (:uid, :name, :phone, :detail, :ward, :district, :province, :is_default)'
                );
                $ins->execute([
                    ':uid'        => $userId,
                    ':name'       => $recipientName,
                    ':phone'      => $recipientPhone,
                    ':detail'     => $addressDetail,
                    ':ward'       => $ward,
                    ':district'   => $district,
                    ':province'   => $province,
                    ':is_default' => $isDefault,
                ]);
                $savedId = (int) $this->pdo->lastInsertId();
                $msg = 'Đã thêm địa chỉ giao hàng mới.';
            }

            // Đảm bảo luôn có ít nhất 1 địa chỉ mặc định nếu user có địa chỉ
            $defCheck = $this->pdo->prepare('SELECT COUNT(*) FROM user_addresses WHERE user_id = :uid AND is_default = 1');
            $defCheck->execute([':uid' => $userId]);
            if ((int) $defCheck->fetchColumn() === 0) {
                $this->pdo->prepare('UPDATE user_addresses SET is_default = 1 WHERE id = :id AND user_id = :uid')
                    ->execute([':id' => $savedId, ':uid' => $userId]);
            }

            $this->pdo->commit();

            return [
                'ok'         => true,
                'message'    => $msg,
                'address_id' => $savedId,
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return [
                'ok'      => false,
                'message' => APP_DEBUG ? $e->getMessage() : 'Không thể lưu địa chỉ lúc này.',
            ];
        }
    }

    /**
     * @return array{ok:bool, message:string}
     */
    public function setDefaultAddress(int $userId, int $addressId): array
    {
        try {
            $this->pdo->beginTransaction();

            $check = $this->pdo->prepare('SELECT id FROM user_addresses WHERE id = :id AND user_id = :uid LIMIT 1');
            $check->execute([':id' => $addressId, ':uid' => $userId]);
            if (!$check->fetch()) {
                $this->pdo->rollBack();
                return ['ok' => false, 'message' => 'Không tìm thấy địa chỉ.'];
            }

            $this->pdo->prepare('UPDATE user_addresses SET is_default = 0 WHERE user_id = :uid')
                ->execute([':uid' => $userId]);
            $this->pdo->prepare('UPDATE user_addresses SET is_default = 1 WHERE id = :id AND user_id = :uid')
                ->execute([':id' => $addressId, ':uid' => $userId]);

            $this->pdo->commit();
            return ['ok' => true, 'message' => 'Đã đặt làm địa chỉ mặc định.'];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return ['ok' => false, 'message' => 'Không thể cập nhật địa chỉ mặc định.'];
        }
    }

    /**
     * @return array{ok:bool, message:string}
     */
    public function deleteAddress(int $userId, int $addressId): array
    {
        try {
            $this->pdo->beginTransaction();

            $check = $this->pdo->prepare('SELECT is_default FROM user_addresses WHERE id = :id AND user_id = :uid LIMIT 1');
            $check->execute([':id' => $addressId, ':uid' => $userId]);
            $row = $check->fetch();

            if (!$row) {
                $this->pdo->rollBack();
                return ['ok' => false, 'message' => 'Không tìm thấy địa chỉ cần xoá.'];
            }

            $this->pdo->prepare('DELETE FROM user_addresses WHERE id = :id AND user_id = :uid')
                ->execute([':id' => $addressId, ':uid' => $userId]);

            if (!empty($row['is_default'])) {
                $next = $this->pdo->prepare(
                    'SELECT id FROM user_addresses WHERE user_id = :uid ORDER BY id DESC LIMIT 1'
                );
                $next->execute([':uid' => $userId]);
                $nextRow = $next->fetch();
                if ($nextRow) {
                    $this->pdo->prepare('UPDATE user_addresses SET is_default = 1 WHERE id = :id')
                        ->execute([':id' => (int) $nextRow['id']]);
                }
            }

            $this->pdo->commit();
            return ['ok' => true, 'message' => 'Đã xoá địa chỉ giao hàng.'];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return ['ok' => false, 'message' => 'Không thể xoá địa chỉ lúc này.'];
        }
    }
}

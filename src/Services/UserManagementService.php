<?php

declare(strict_types=1);

namespace App\Services;

use PDO;

/**
 * Dịch vụ quản lý người dùng cho Web-Admin (Danh sách, Thêm, Sửa, Khoá/Mở tài khoản).
 */
class UserManagementService
{
    /** @var PDO */
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function listUsers(array $filters = []): array
    {
        $sql = 'SELECT u.id, u.username, u.email, u.full_name, u.phone, u.role, u.status,
                       u.staff_code, u.admin_level, u.created_at,
                       (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id) AS order_count
                FROM users u
                WHERE 1=1';
        $params = [];

        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $sql .= ' AND (u.username LIKE :q1 OR u.email LIKE :q2 OR u.full_name LIKE :q3 OR u.phone LIKE :q4)';
            $like = '%' . $q . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
        }

        $role = trim((string) ($filters['role'] ?? ''));
        if (in_array($role, ['customer', 'admin'], true)) {
            $sql .= ' AND u.role = :role';
            $params[':role'] = $role;
        }

        $status = trim((string) ($filters['status'] ?? ''));
        if (in_array($status, ['active', 'locked'], true)) {
            $sql .= ' AND u.status = :status';
            $params[':status'] = $status;
        }

        $sql .= ' ORDER BY u.id DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * @return array{ok:bool, message:string, errors?:array<string,string>, user_id?:int}
     */
    public function createUser(array $input): array
    {
        $fullName   = trim((string) ($input['full_name'] ?? ''));
        $username   = trim((string) ($input['username'] ?? ''));
        $email      = mb_strtolower(trim((string) ($input['email'] ?? '')), 'UTF-8');
        $phone      = AuthService::normalizePhone((string) ($input['phone'] ?? ''));
        $password   = (string) ($input['password'] ?? '');
        $role       = in_array((string) ($input['role'] ?? 'customer'), ['customer', 'admin'], true)
            ? (string) $input['role']
            : 'customer';
        $adminLevel = $role === 'admin'
            ? (in_array((string) ($input['admin_level'] ?? 'staff'), ['super_admin', 'staff'], true) ? (string) $input['admin_level'] : 'staff')
            : null;

        $errors = [];
        if ($fullName === '' || mb_strlen($fullName, 'UTF-8') < 2 || mb_strlen($fullName, 'UTF-8') > 100) {
            $errors['full_name'] = 'Họ tên phải từ 2 đến 100 ký tự.';
        }
        if ($username === '' || strlen($username) < 3 || strlen($username) > 50 || !preg_match('/^[a-zA-Z0-9_.-]+$/', $username)) {
            $errors['username'] = 'Tên đăng nhập gồm 3–50 ký tự (chữ không dấu, số, _, ., -).';
        }
        if ($email === '' || strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Email không hợp lệ.';
        }
        if (!AuthService::isValidPhone($phone)) {
            $errors['phone'] = 'Số điện thoại Việt Nam không hợp lệ.';
        }
        if (strlen($password) < 6 || strlen($password) > 72) {
            $errors['password'] = 'Mật khẩu phải từ 6 đến 72 ký tự.';
        }

        if (!empty($errors)) {
            return ['ok' => false, 'message' => 'Vui lòng kiểm tra lại thông tin tài khoản.', 'errors' => $errors];
        }

        $dup = $this->pdo->prepare('SELECT username, email FROM users WHERE username = :u OR email = :e LIMIT 2');
        $dup->execute([':u' => $username, ':e' => $email]);
        foreach ($dup->fetchAll() as $r) {
            if (strcasecmp((string) $r['username'], $username) === 0) {
                $errors['username'] = 'Tên đăng nhập đã tồn tại.';
            }
            if (strcasecmp((string) $r['email'], $email) === 0) {
                $errors['email'] = 'Email đã tồn tại.';
            }
        }

        if (!empty($errors)) {
            return ['ok' => false, 'message' => 'Tên đăng nhập hoặc email đã được sử dụng.', 'errors' => $errors];
        }

        $staffCode = null;
        if ($role === 'admin') {
            $staffCode = 'ADM-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO users (username, email, password_hash, full_name, phone, role, status, staff_code, admin_level)
             VALUES (:username, :email, :hash, :full_name, :phone, :role, \'active\', :staff_code, :admin_level)'
        );
        $stmt->execute([
            ':username'    => $username,
            ':email'       => $email,
            ':hash'        => password_hash($password, PASSWORD_DEFAULT),
            ':full_name'   => $fullName,
            ':phone'       => $phone,
            ':role'        => $role,
            ':staff_code'  => $staffCode,
            ':admin_level' => $adminLevel,
        ]);

        return [
            'ok'      => true,
            'message' => 'Đã tạo tài khoản "' . $username . '" thành công.',
            'user_id' => (int) $this->pdo->lastInsertId(),
        ];
    }

    /**
     * @return array{ok:bool, message:string, errors?:array<string,string>}
     */
    public function updateUser(int $id, array $input, int $actorAdminId): array
    {
        $existing = $this->findById($id);
        if ($existing === null) {
            return ['ok' => false, 'message' => 'Không tìm thấy tài khoản cần sửa.'];
        }

        $fullName    = trim((string) ($input['full_name'] ?? ''));
        $email       = mb_strtolower(trim((string) ($input['email'] ?? '')), 'UTF-8');
        $phone       = AuthService::normalizePhone((string) ($input['phone'] ?? ''));
        $role        = in_array((string) ($input['role'] ?? $existing['role']), ['customer', 'admin'], true)
            ? (string) $input['role']
            : (string) $existing['role'];
        $newPassword = (string) ($input['password'] ?? '');

        if ($id === $actorAdminId && $role !== 'admin') {
            return ['ok' => false, 'message' => 'Không thể tự hạ quyền quản trị của chính bạn.'];
        }

        $errors = [];
        if ($fullName === '' || mb_strlen($fullName, 'UTF-8') < 2 || mb_strlen($fullName, 'UTF-8') > 100) {
            $errors['full_name'] = 'Họ tên phải từ 2 đến 100 ký tự.';
        }
        if ($email === '' || strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Email không hợp lệ.';
        }
        if (!AuthService::isValidPhone($phone)) {
            $errors['phone'] = 'Số điện thoại Việt Nam không hợp lệ.';
        }
        if ($newPassword !== '' && (strlen($newPassword) < 6 || strlen($newPassword) > 72)) {
            $errors['password'] = 'Mật khẩu mới phải từ 6 đến 72 ký tự.';
        }

        if (!empty($errors)) {
            return ['ok' => false, 'message' => 'Vui lòng kiểm tra lại thông tin.', 'errors' => $errors];
        }

        $dup = $this->pdo->prepare('SELECT id FROM users WHERE email = :e AND id <> :id LIMIT 1');
        $dup->execute([':e' => $email, ':id' => $id]);
        if ($dup->fetch()) {
            return [
                'ok'      => false,
                'message' => 'Email này đã thuộc về tài khoản khác.',
                'errors'  => ['email' => 'Email đã tồn tại.'],
            ];
        }

        $adminLevel = $role === 'admin'
            ? (in_array((string) ($input['admin_level'] ?? ($existing['admin_level'] ?: 'staff')), ['super_admin', 'staff'], true)
                ? (string) ($input['admin_level'] ?? ($existing['admin_level'] ?: 'staff'))
                : 'staff')
            : null;
        $staffCode = $role === 'admin'
            ? ($existing['staff_code'] ?: ('ADM-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5))))
            : null;

        if ($newPassword !== '') {
            $stmt = $this->pdo->prepare(
                'UPDATE users
                 SET full_name = :fn, email = :em, phone = :ph, role = :role,
                     staff_code = :sc, admin_level = :al, password_hash = :hash
                 WHERE id = :id'
            );
            $stmt->execute([
                ':fn'   => $fullName,
                ':em'   => $email,
                ':ph'   => $phone,
                ':role' => $role,
                ':sc'   => $staffCode,
                ':al'   => $adminLevel,
                ':hash' => password_hash($newPassword, PASSWORD_DEFAULT),
                ':id'   => $id,
            ]);
        } else {
            $stmt = $this->pdo->prepare(
                'UPDATE users
                 SET full_name = :fn, email = :em, phone = :ph, role = :role,
                     staff_code = :sc, admin_level = :al
                 WHERE id = :id'
            );
            $stmt->execute([
                ':fn'   => $fullName,
                ':em'   => $email,
                ':ph'   => $phone,
                ':role' => $role,
                ':sc'   => $staffCode,
                ':al'   => $adminLevel,
                ':id'   => $id,
            ]);
        }

        return ['ok' => true, 'message' => 'Đã cập nhật thông tin tài khoản "' . $existing['username'] . '".'];
    }

    /**
     * Khoá hoặc mở khoá tài khoản (chống tự khoá chính mình).
     *
     * @return array{ok:bool, message:string, new_status?:string}
     */
    public function toggleStatus(int $id, int $actorAdminId): array
    {
        if ($id === $actorAdminId) {
            return ['ok' => false, 'message' => 'Không thể tự khoá tài khoản quản trị đang đăng nhập.'];
        }

        $user = $this->findById($id);
        if ($user === null) {
            return ['ok' => false, 'message' => 'Không tìm thấy người dùng.'];
        }

        $nextStatus = ((string) $user['status'] === 'active') ? 'locked' : 'active';
        $this->pdo->prepare('UPDATE users SET status = :st WHERE id = :id')
            ->execute([':st' => $nextStatus, ':id' => $id]);

        $label = $nextStatus === 'locked' ? 'Đã khoá' : 'Đã mở khoá';
        return [
            'ok'         => true,
            'message'    => $label . ' tài khoản "' . $user['username'] . '".',
            'new_status' => $nextStatus,
        ];
    }
}

<?php

declare(strict_types=1);

use App\Entities\Admin;
use App\Services\AuthService;

require_once __DIR__ . '/../../config/database.php';

/**
 * Guard dùng chung cho mọi trang Web-Admin (chỉ đọc phiên $_SESSION['admin'] và xác minh lại từ DB).
 */
function require_admin_page(): Admin
{
    $authService = new AuthService(get_pdo());
    $admin = $authService->getCurrentAdmin();
    if ($admin === null) {
        $reqUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
        header('Location: ' . app_url('admin/login.php?login_required=1'));
        exit;
    }
    return $admin;
}

/**
 * Guard dùng chung cho mọi API Admin (trả JSON 403 ngay lập tức nếu không phải admin hợp lệ).
 */
function require_admin_api(): Admin
{
    $authService = new AuthService(get_pdo());
    $admin = $authService->getCurrentAdmin();
    if ($admin === null) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok'      => false,
            'message' => 'Bạn không có quyền quản trị để thực hiện thao tác này.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    return $admin;
}

<?php

declare(strict_types=1);

use App\Helpers\CsrfHelper;
use App\Services\ProductAdminService;

require_once __DIR__ . '/../admin/includes/auth_guard.php';

header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Phương thức không được hỗ trợ.'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Bắt buộc quyền Admin hợp lệ từ DB (trả 403 JSON nếu không phải admin)
require_admin_api();

try {
    $contentType = (string) ($_SERVER['CONTENT_TYPE'] ?? '');
    $payload = $_POST;

    if (stripos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw !== false ? $raw : '', true);
        if (!is_array($decoded)) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'message' => 'Dữ liệu gửi lên không hợp lệ.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $payload = $decoded;
    }

    if (!CsrfHelper::verifyRequest('admin_api', $payload)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'message' => 'CSRF token không hợp lệ. Vui lòng tải lại trang.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $productId = (int) ($payload['product_id'] ?? 0);
    $action    = (string) ($payload['action'] ?? 'delete');
    $confirmed = !empty($payload['confirmed']);

    if ($productId <= 0) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'message' => 'Mã sản phẩm không hợp lệ.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $service = new ProductAdminService(get_pdo());

    if ($action === 'toggle_visibility') {
        $res = $service->toggleVisibility($productId);
    } else {
        $res = $service->deleteOrHideProduct($productId, $confirmed);
    }

    if (!$res['ok']) {
        http_response_code(422);
    }
    echo json_encode($res, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok'      => false,
        'message' => APP_DEBUG ? $e->getMessage() : 'Không thể xử lý yêu cầu lúc này.',
    ], JSON_UNESCAPED_UNICODE);
}

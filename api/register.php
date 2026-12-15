<?php

declare(strict_types=1);

use App\Helpers\CsrfHelper;
use App\Services\AuthService;
use App\Services\CartService;

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'ok'      => false,
        'message' => 'Phương thức không được hỗ trợ.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    AuthService::ensureSession();

    $contentType = (string) ($_SERVER['CONTENT_TYPE'] ?? '');
    $payload = $_POST;

    if (stripos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw !== false ? $raw : '', true);
        if (!is_array($decoded)) {
            http_response_code(400);
            echo json_encode([
                'ok'      => false,
                'message' => 'Dữ liệu gửi lên không hợp lệ.',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $payload = $decoded;
    }

    if (!CsrfHelper::verifyRequest('register', $payload)) {
        http_response_code(403);
        echo json_encode([
            'ok'      => false,
            'message' => 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang và thử lại.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $pdo         = get_pdo();
    $authService = new AuthService($pdo);
    $result      = $authService->registerCustomer($payload, true);

    if (!$result['ok']) {
        http_response_code(422);
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
        exit;
    }

    (new CartService($pdo))->mergeSessionCartToUser((int) $result['user']['id']);

    http_response_code(201);
    echo json_encode([
        'ok'       => true,
        'message'  => $result['message'],
        'user'     => $result['user'],
        'redirect' => AuthService::sanitizeRedirect(
            isset($payload['redirect']) ? (string) $payload['redirect'] : null,
            'index.php'
        ),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok'      => false,
        'message' => APP_DEBUG ? $e->getMessage() : 'Không thể xử lý đăng ký lúc này. Vui lòng thử lại.',
    ], JSON_UNESCAPED_UNICODE);
}

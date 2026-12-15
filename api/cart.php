<?php

declare(strict_types=1);

use App\Helpers\CsrfHelper;
use App\Services\AuthService;
use App\Services\CartService;

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');

try {
    AuthService::ensureSession();
    $pdo         = get_pdo();
    $authService = new AuthService($pdo);
    $cartService = new CartService($pdo);

    $customerSession = $authService->getCurrentCustomerSession();
    $userId = $customerSession !== null ? (int) $customerSession['id'] : null;

    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if ($method === 'GET') {
        echo json_encode([
            'ok'   => true,
            'cart' => $cartService->getCartDetails($userId),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method !== 'POST') {
        http_response_code(405);
        echo json_encode([
            'ok'      => false,
            'message' => 'Phương thức không được hỗ trợ.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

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

    if (!CsrfHelper::verifyRequest('cart', $payload)) {
        http_response_code(403);
        echo json_encode([
            'ok'      => false,
            'message' => 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $action    = trim((string) ($payload['action'] ?? ''));
    $variantId = (int) ($payload['variant_id'] ?? 0);
    $quantity  = (int) ($payload['quantity'] ?? 1);

    if ($action === 'add') {
        $res = $cartService->addItem($userId, $variantId, $quantity);
    } elseif ($action === 'update') {
        $res = $cartService->updateItem($userId, $variantId, $quantity);
    } elseif ($action === 'remove') {
        $res = $cartService->removeItem($userId, $variantId);
    } elseif ($action === 'clear') {
        $res = $cartService->clearCart($userId);
    } else {
        http_response_code(400);
        echo json_encode([
            'ok'      => false,
            'message' => 'Hành động giỏ hàng không hợp lệ.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (!$res['ok']) {
        http_response_code(422);
    }
    echo json_encode($res, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok'      => false,
        'message' => APP_DEBUG ? $e->getMessage() : 'Không thể xử lý giỏ hàng lúc này.',
    ], JSON_UNESCAPED_UNICODE);
}

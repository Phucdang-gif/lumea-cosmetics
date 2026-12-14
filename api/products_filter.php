<?php

declare(strict_types=1);

use App\Helpers\FormatHelper;
use App\Services\CatalogService;

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $catalogService = new CatalogService(get_pdo());

    $filters = [
        'q'           => trim((string) ($_GET['q'] ?? '')),
        'category_id' => (int) ($_GET['category_id'] ?? 0),
        'brand_id'    => $_GET['brand_id'] ?? [],
        'concern_id'  => $_GET['concern_id'] ?? [],
        'min_price'   => $_GET['min_price'] ?? '',
        'max_price'   => $_GET['max_price'] ?? '',
        'sort'        => (string) ($_GET['sort'] ?? 'featured'),
    ];

    $page    = max(1, (int) ($_GET['page'] ?? 1));
    $perPage = max(1, min(24, (int) ($_GET['per_page'] ?? 9)));

    $result = $catalogService->searchProducts($filters, $page, $perPage);

    foreach ($result['items'] as &$item) {
        $imgPath = !empty($item['primary_image']) ? (string) $item['primary_image'] : 'uploads/products/prod_cream.svg';
        $minP    = (float) $item['min_price'];
        $origP   = (float) $item['original_min_price'];

        $item['image_url']           = app_url($imgPath);
        $item['detail_url']          = app_url('product_detail.php?id=' . (int) $item['id']);
        $item['formatted_price']     = FormatHelper::money($minP);
        $item['formatted_old_price'] = FormatHelper::money($origP);
        $item['discount_percent']    = FormatHelper::discountPercent($origP, $minP);
    }
    unset($item);

    echo json_encode([
        'ok'   => true,
        'data' => $result,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok'      => false,
        'message' => APP_DEBUG ? $e->getMessage() : 'Không thể tải danh sách sản phẩm.',
    ], JSON_UNESCAPED_UNICODE);
}

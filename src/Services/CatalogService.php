<?php

declare(strict_types=1);

namespace App\Services;

use App\Entities\ProductFactory;
use App\Entities\ProductImage;
use App\Entities\ProductVariant;
use PDO;

/**
 * Dịch vụ Danh mục, Tìm kiếm, Lọc nâng cao & Chi tiết sản phẩm (Giai đoạn 2).
 */
class CatalogService
{
    /** @var PDO */
    private $pdo;

    /** @var array<int, array<string, mixed>>|null */
    private $flatCategories = null;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Lấy danh sách phẳng toàn bộ danh mục (indexed by id).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCategoryFlat(): array
    {
        if ($this->flatCategories !== null) {
            return $this->flatCategories;
        }

        $stmt = $this->pdo->query(
            'SELECT id, parent_id, level, product_type, name, slug, sort_order
             FROM categories
             ORDER BY level ASC, sort_order ASC, id ASC'
        );
        $rows = $stmt->fetchAll();

        $indexed = [];
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $row['id']        = $id;
            $row['parent_id'] = $row['parent_id'] !== null ? (int) $row['parent_id'] : null;
            $row['level']     = (int) $row['level'];
            $row['children']  = [];
            $indexed[$id]     = $row;
        }

        $this->flatCategories = $indexed;
        return $this->flatCategories;
    }

    /**
     * Dựng cây danh mục 3 tầng (Level 1 -> Level 2 -> Level 3).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCategoryTree(): array
    {
        $flat = $this->getCategoryFlat();
        $nodes = [];
        foreach ($flat as $id => $cat) {
            $cat['children'] = [];
            $nodes[$id] = $cat;
        }

        $tree = [];
        foreach ($nodes as $id => &$node) {
            if ($node['parent_id'] === null) {
                $tree[] = &$node;
            } elseif (isset($nodes[$node['parent_id']])) {
                $nodes[$node['parent_id']]['children'][] = &$node;
            }
        }
        unset($node);

        return $tree;
    }

    /**
     * Trả đường dẫn breadcrumb từ Level 1 đến danh mục hiện tại.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCategoryBreadcrumb(int $categoryId): array
    {
        $flat = $this->getCategoryFlat();
        $trail = [];
        $currentId = $categoryId;
        $guard = 0;

        while ($currentId > 0 && isset($flat[$currentId]) && $guard < 5) {
            array_unshift($trail, $flat[$currentId]);
            $currentId = (int) ($flat[$currentId]['parent_id'] ?? 0);
            $guard++;
        }

        return $trail;
    }

    /**
     * Lấy tất cả category_id tầng 3 thuộc nhánh của $categoryId (hỗ trợ lọc L1, L2, L3).
     *
     * @return int[]
     */
    public function getDescendantLeafCategoryIds(int $categoryId): array
    {
        $flat = $this->getCategoryFlat();
        if (!isset($flat[$categoryId])) {
            return [];
        }

        $target = $flat[$categoryId];
        if ((int) $target['level'] === 3) {
            return [$categoryId];
        }

        $leaves = [];
        if ((int) $target['level'] === 2) {
            foreach ($flat as $cat) {
                if ((int) ($cat['parent_id'] ?? 0) === $categoryId && (int) $cat['level'] === 3) {
                    $leaves[] = (int) $cat['id'];
                }
            }
            return $leaves;
        }

        // Level 1: lấy tất cả L2 con rồi lấy L3 cháu
        $l2Ids = [];
        foreach ($flat as $cat) {
            if ((int) ($cat['parent_id'] ?? 0) === $categoryId && (int) $cat['level'] === 2) {
                $l2Ids[(int) $cat['id']] = true;
            }
        }
        foreach ($flat as $cat) {
            if ((int) $cat['level'] === 3 && isset($l2Ids[(int) ($cat['parent_id'] ?? 0)])) {
                $leaves[] = (int) $cat['id'];
            }
        }

        return $leaves;
    }

    /**
     * Lấy danh sách thương hiệu kèm số sản phẩm đang hiển thị.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getBrands(): array
    {
        $sql = 'SELECT b.id, b.name, b.slug, COUNT(p.id) AS product_count
                FROM brands b
                LEFT JOIN products p ON p.brand_id = b.id AND p.is_hidden = 0
                GROUP BY b.id, b.name, b.slug
                ORDER BY b.name ASC';
        return $this->pdo->query($sql)->fetchAll();
    }

    /**
     * Lấy danh sách tình trạng (concerns) gom theo group_type.
     *
     * @return array<string, array<int, array<string, mixed>>>
     */
    public function getConcernsGrouped(): array
    {
        $rows = $this->pdo->query(
            'SELECT id, group_type, code, name FROM concerns ORDER BY FIELD(group_type, "skin", "hair", "lip", "body"), id ASC'
        )->fetchAll();

        $grouped = [];
        foreach ($rows as $row) {
            $grouped[$row['group_type']][] = $row;
        }
        return $grouped;
    }

    /**
     * Tìm kiếm, lọc đa điều kiện & phân trang sản phẩm.
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function searchProducts(array $filters = [], int $page = 1, int $perPage = 12): array
    {
        $page    = max(1, $page);
        $perPage = max(1, min(48, $perPage));

        $where  = ['p.is_hidden = 0'];
        $params = [];

        $keyword = trim((string) ($filters['q'] ?? ''));
        if ($keyword !== '') {
            $where[]  = '(p.name LIKE ? OR b.name LIKE ?)';
            $like     = '%' . $keyword . '%';
            $params[] = $like;
            $params[] = $like;
        }

        $categoryId = (int) ($filters['category_id'] ?? 0);
        if ($categoryId > 0) {
            $leafIds = $this->getDescendantLeafCategoryIds($categoryId);
            if (empty($leafIds)) {
                return [
                    'items'       => [],
                    'total'       => 0,
                    'page'        => $page,
                    'per_page'    => $perPage,
                    'total_pages' => 1,
                ];
            }
            $placeholders = implode(',', array_fill(0, count($leafIds), '?'));
            $where[] = "p.category_id IN ($placeholders)";
            foreach ($leafIds as $lid) {
                $params[] = $lid;
            }
        }

        $brandIds = $this->normalizeIdList($filters['brand_id'] ?? null);
        if (!empty($brandIds)) {
            $placeholders = implode(',', array_fill(0, count($brandIds), '?'));
            $where[] = "p.brand_id IN ($placeholders)";
            foreach ($brandIds as $bid) {
                $params[] = $bid;
            }
        }

        $concernIds = $this->normalizeIdList($filters['concern_id'] ?? null);
        if (!empty($concernIds)) {
            $placeholders = implode(',', array_fill(0, count($concernIds), '?'));
            $where[] = "EXISTS (
                SELECT 1 FROM product_concerns pc
                WHERE pc.product_id = p.id AND pc.concern_id IN ($placeholders)
            )";
            foreach ($concernIds as $cid) {
                $params[] = $cid;
            }
        }

        if (isset($filters['min_price']) && $filters['min_price'] !== '' && $filters['min_price'] !== null) {
            $where[]  = 'p.min_price >= ?';
            $params[] = (float) $filters['min_price'];
        }
        if (isset($filters['max_price']) && $filters['max_price'] !== '' && $filters['max_price'] !== null) {
            $where[]  = 'p.min_price <= ?';
            $params[] = (float) $filters['max_price'];
        }

        $whereSql = implode(' AND ', $where);

        $sortMap = [
            'featured'   => 'p.sold_count DESC, p.rating_avg DESC, p.id DESC',
            'bestseller' => 'p.sold_count DESC, p.id DESC',
            'rating'     => 'p.rating_avg DESC, p.review_count DESC, p.id DESC',
            'price_asc'  => 'p.min_price ASC, p.id DESC',
            'price_desc' => 'p.min_price DESC, p.id DESC',
            'newest'     => 'p.created_at DESC, p.id DESC',
        ];
        $sortKey = (string) ($filters['sort'] ?? 'featured');
        $orderBy = $sortMap[$sortKey] ?? $sortMap['featured'];

        // Count total
        $countSql = "SELECT COUNT(*) FROM products p
                     INNER JOIN brands b ON b.id = p.brand_id
                     WHERE $whereSql";
        $countStmt = $this->pdo->prepare($countSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $totalPages = max(1, (int) ceil($total / $perPage));
        $page       = min($page, $totalPages);
        $offset     = ($page - 1) * $perPage;

        $sql = "SELECT
                    p.id,
                    p.category_id,
                    p.brand_id,
                    p.name,
                    p.product_type,
                    p.min_price,
                    p.rating_avg,
                    p.review_count,
                    p.sold_count,
                    b.name AS brand_name,
                    b.slug AS brand_slug,
                    c.name AS category_name,
                    c.slug AS category_slug,
                    (
                        SELECT pi.image_path
                        FROM product_images pi
                        WHERE pi.product_id = p.id
                        ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC
                        LIMIT 1
                    ) AS primary_image,
                    (
                        SELECT MIN(pv.price)
                        FROM product_variants pv
                        WHERE pv.product_id = p.id AND pv.is_active = 1
                    ) AS original_min_price,
                    (
                        SELECT COALESCE(SUM(pv.stock), 0)
                        FROM product_variants pv
                        WHERE pv.product_id = p.id AND pv.is_active = 1
                    ) AS total_stock
                FROM products p
                INNER JOIN brands b ON b.id = p.brand_id
                INNER JOIN categories c ON c.id = p.category_id
                WHERE $whereSql
                ORDER BY $orderBy
                LIMIT $perPage OFFSET $offset";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $items = $stmt->fetchAll();

        $items = $this->attachCardMeta($items);

        return [
            'items'       => $items,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * Lấy danh sách sản phẩm nổi bật cho trang chủ.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getFeaturedProducts(string $sort = 'bestseller', int $limit = 8): array
    {
        $res = $this->searchProducts(['sort' => $sort], 1, $limit);
        return $res['items'];
    }

    /**
     * Lấy toàn bộ chi tiết sản phẩm (Entity EER + Variants + Images + Concerns + Reviews + Related).
     *
     * @return array<string, mixed>|null
     */
    public function getProductDetail(int $productId): ?array
    {
        $sql = 'SELECT
                    p.*,
                    b.name AS brand_name,
                    b.slug AS brand_slug,
                    c.name AS category_name,
                    c.slug AS category_slug,
                    sk.key_ingredients, sk.spf_rating, sk.usage_time,
                    mk.finish_type, mk.is_waterproof,
                    fr.concentration, fr.top_notes, fr.heart_notes, fr.base_notes, fr.gender_target,
                    hr.hair_type, hr.is_sulfate_free,
                    tl.material, tl.power_source, tl.warranty_months
                FROM products p
                INNER JOIN brands b ON b.id = p.brand_id
                INNER JOIN categories c ON c.id = p.category_id
                LEFT JOIN product_skincare_specs sk ON sk.product_id = p.id
                LEFT JOIN product_makeup_specs mk ON mk.product_id = p.id
                LEFT JOIN product_fragrance_specs fr ON fr.product_id = p.id
                LEFT JOIN product_hair_specs hr ON hr.product_id = p.id
                LEFT JOIN product_tool_specs tl ON tl.product_id = p.id
                WHERE p.id = ? AND p.is_hidden = 0
                LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$productId]);
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        $product = ProductFactory::fromRow($row);

        // Variants
        $vStmt = $this->pdo->prepare(
            'SELECT * FROM product_variants WHERE product_id = ? AND is_active = 1 ORDER BY id ASC'
        );
        $vStmt->execute([$productId]);
        $variants = [];
        foreach ($vStmt->fetchAll() as $vRow) {
            $variants[] = new ProductVariant($vRow);
        }
        $product->setVariants($variants);

        // Images
        $iStmt = $this->pdo->prepare(
            'SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order ASC, id ASC'
        );
        $iStmt->execute([$productId]);
        $images = [];
        foreach ($iStmt->fetchAll() as $iRow) {
            $images[] = new ProductImage($iRow);
        }
        $product->setImages($images);

        // Concerns
        $cStmt = $this->pdo->prepare(
            'SELECT c.id, c.group_type, c.code, c.name
             FROM concerns c
             INNER JOIN product_concerns pc ON pc.concern_id = c.id
             WHERE pc.product_id = ?
             ORDER BY c.id ASC'
        );
        $cStmt->execute([$productId]);
        $product->setConcerns($cStmt->fetchAll());

        // Reviews & rating breakdown (5 -> 1)
        $rStmt = $this->pdo->prepare(
            'SELECT r.id, r.rating, r.comment, r.created_at, u.full_name
             FROM reviews r
             INNER JOIN users u ON u.id = r.user_id
             WHERE r.product_id = ?
             ORDER BY r.created_at DESC
             LIMIT 20'
        );
        $rStmt->execute([$productId]);
        $reviews = $rStmt->fetchAll();

        $ratingBreakdown = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        $rbStmt = $this->pdo->prepare(
            'SELECT rating, COUNT(*) AS cnt FROM reviews WHERE product_id = ? GROUP BY rating'
        );
        $rbStmt->execute([$productId]);
        foreach ($rbStmt->fetchAll() as $rb) {
            $star = (int) $rb['rating'];
            if (isset($ratingBreakdown[$star])) {
                $ratingBreakdown[$star] = (int) $rb['cnt'];
            }
        }

        // Related products (cùng product_type, trừ sản phẩm hiện tại)
        $relSql = 'SELECT
                        p.id, p.name, p.product_type, p.min_price, p.rating_avg, p.review_count, p.sold_count,
                        b.name AS brand_name,
                        c.name AS category_name,
                        (
                            SELECT pi.image_path FROM product_images pi
                            WHERE pi.product_id = p.id
                            ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC LIMIT 1
                        ) AS primary_image,
                        (
                            SELECT MIN(pv.price) FROM product_variants pv
                            WHERE pv.product_id = p.id AND pv.is_active = 1
                        ) AS original_min_price,
                        (
                            SELECT COALESCE(SUM(pv.stock), 0) FROM product_variants pv
                            WHERE pv.product_id = p.id AND pv.is_active = 1
                        ) AS total_stock
                   FROM products p
                   INNER JOIN brands b ON b.id = p.brand_id
                   INNER JOIN categories c ON c.id = p.category_id
                   WHERE p.is_hidden = 0 AND p.product_type = ? AND p.id != ?
                   ORDER BY (p.category_id = ?) DESC, p.sold_count DESC, p.id DESC
                   LIMIT 4';
        $relStmt = $this->pdo->prepare($relSql);
        $relStmt->execute([$product->getProductType(), $productId, $product->getCategoryId()]);
        $related = $this->attachCardMeta($relStmt->fetchAll());

        return [
            'product'             => $product,
            'category_breadcrumb' => $this->getCategoryBreadcrumb($product->getCategoryId()),
            'reviews'             => $reviews,
            'rating_breakdown'    => $ratingBreakdown,
            'related'             => $related,
        ];
    }

    /**
     * Chuẩn hoá dữ liệu thẻ sản phẩm & gắn danh sách màu swatch biến thể (1 query batch).
     *
     * @param array<int, array<string, mixed>> $items
     * @return array<int, array<string, mixed>>
     */
    private function attachCardMeta(array $items): array
    {
        if (empty($items)) {
            return [];
        }

        $productIds = [];
        foreach ($items as &$item) {
            $id = (int) $item['id'];
            $productIds[]               = $id;
            $item['id']                 = $id;
            $item['min_price']          = (float) $item['min_price'];
            $item['original_min_price'] = $item['original_min_price'] !== null ? (float) $item['original_min_price'] : $item['min_price'];
            $item['rating_avg']         = (float) $item['rating_avg'];
            $item['review_count']       = (int) $item['review_count'];
            $item['sold_count']         = (int) $item['sold_count'];
            $item['total_stock']        = isset($item['total_stock']) ? (int) $item['total_stock'] : 1;
            $item['has_sale']           = $item['original_min_price'] > $item['min_price'];
            $item['shades']             = [];
            $item['variant_count']      = 0;
        }
        unset($item);

        $placeholders = implode(',', array_fill(0, count($productIds), '?'));
        $vStmt = $this->pdo->prepare(
            "SELECT product_id, variant_name, shade_name, shade_hex
             FROM product_variants
             WHERE product_id IN ($placeholders) AND is_active = 1
             ORDER BY id ASC"
        );
        $vStmt->execute($productIds);

        $byProduct = [];
        foreach ($vStmt->fetchAll() as $v) {
            $pid = (int) $v['product_id'];
            if (!isset($byProduct[$pid])) {
                $byProduct[$pid] = ['count' => 0, 'shades' => []];
            }
            $byProduct[$pid]['count']++;
            if (!empty($v['shade_hex'])) {
                $byProduct[$pid]['shades'][] = [
                    'name' => (string) ($v['shade_name'] ?: $v['variant_name']),
                    'hex'  => (string) $v['shade_hex'],
                ];
            }
        }

        foreach ($items as &$item) {
            $pid = $item['id'];
            if (isset($byProduct[$pid])) {
                $item['variant_count'] = $byProduct[$pid]['count'];
                $item['shades']        = $byProduct[$pid]['shades'];
            }
        }
        unset($item);

        return $items;
    }

    /**
     * Chuẩn hoá tham số int hoặc mảng int từ query string.
     *
     * @param mixed $raw
     * @return int[]
     */
    private function normalizeIdList($raw): array
    {
        if ($raw === null || $raw === '' || $raw === []) {
            return [];
        }
        $arr = is_array($raw) ? $raw : explode(',', (string) $raw);
        $ids = [];
        foreach ($arr as $item) {
            $val = (int) $item;
            if ($val > 0) {
                $ids[$val] = $val;
            }
        }
        return array_values($ids);
    }
}

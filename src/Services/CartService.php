<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\FormatHelper;
use PDO;

/**
 * Dịch vụ quản lý giỏ hàng: hỗ trợ khách vãng lai ($_SESSION['cart']) và khách đã đăng nhập (bảng carts/cart_items).
 */
class CartService
{
    private const SESSION_CART_KEY = 'cart';

    /** @var PDO */
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public static function freeShippingThreshold(): float
    {
        return (float) env('FREE_SHIPPING_THRESHOLD', '500000');
    }

    /**
     * Lấy hoặc tạo cart_id trong bảng carts cho khách đã đăng nhập.
     */
    private function getOrCreateDbCartId(int $userId): int
    {
        $stmt = $this->pdo->prepare('SELECT id FROM carts WHERE user_id = :uid LIMIT 1');
        $stmt->execute([':uid' => $userId]);
        $id = $stmt->fetchColumn();
        if ($id !== false) {
            return (int) $id;
        }

        $ins = $this->pdo->prepare('INSERT INTO carts (user_id) VALUES (:uid)');
        $ins->execute([':uid' => $userId]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Lấy map [variant_id => quantity] từ DB hoặc Session.
     *
     * @return array<int, int>
     */
    private function getRawMap(?int $userId): array
    {
        if ($userId !== null && $userId > 0) {
            $stmt = $this->pdo->prepare(
                'SELECT ci.variant_id, ci.quantity
                 FROM cart_items ci
                 INNER JOIN carts c ON c.id = ci.cart_id
                 WHERE c.user_id = :uid
                 ORDER BY ci.variant_id ASC'
            );
            $stmt->execute([':uid' => $userId]);
            $map = [];
            foreach ($stmt->fetchAll() as $row) {
                $qty = (int) $row['quantity'];
                if ($qty > 0) {
                    $map[(int) $row['variant_id']] = $qty;
                }
            }
            return $map;
        }

        AuthService::ensureSession();
        $raw = $_SESSION[self::SESSION_CART_KEY] ?? [];
        if (!is_array($raw)) {
            return [];
        }
        $map = [];
        foreach ($raw as $vid => $qty) {
            $v = (int) $vid;
            $q = (int) $qty;
            if ($v > 0 && $q > 0) {
                $map[$v] = $q;
            }
        }
        return $map;
    }

    /**
     * Đọc thông tin 1 biến thể hợp lệ (sản phẩm không bị ẩn).
     */
    private function fetchVariantInfo(int $variantId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT pv.id AS variant_id, pv.product_id, pv.variant_name, pv.sku,
                    pv.shade_hex, pv.price, pv.sale_price, pv.stock,
                    p.name AS product_name, p.is_hidden, b.name AS brand_name
             FROM product_variants pv
             INNER JOIN products p ON p.id = pv.product_id
             INNER JOIN brands b ON b.id = p.brand_id
             WHERE pv.id = :vid
             LIMIT 1'
        );
        $stmt->execute([':vid' => $variantId]);
        $row = $stmt->fetch();
        if (!$row || !empty($row['is_hidden'])) {
            return null;
        }
        return $row;
    }

    public function getCartCount(?int $userId): int
    {
        $map = $this->getRawMap($userId);
        return array_sum($map);
    }

    /**
     * Hợp nhất giỏ hàng phiên khách vãng lai vào giỏ DB khi khách đăng nhập/đăng ký.
     */
    public function mergeSessionCartToUser(int $userId): void
    {
        AuthService::ensureSession();
        $sessionCart = $_SESSION[self::SESSION_CART_KEY] ?? [];
        if (!is_array($sessionCart) || empty($sessionCart)) {
            return;
        }

        $cartId = $this->getOrCreateDbCartId($userId);

        foreach ($sessionCart as $vid => $qty) {
            $variantId = (int) $vid;
            $addQty    = (int) $qty;
            if ($variantId <= 0 || $addQty <= 0) {
                continue;
            }

            $info = $this->fetchVariantInfo($variantId);
            if ($info === null || (int) $info['stock'] <= 0) {
                continue;
            }

            $curStmt = $this->pdo->prepare(
                'SELECT quantity FROM cart_items WHERE cart_id = :cid AND variant_id = :vid LIMIT 1'
            );
            $curStmt->execute([':cid' => $cartId, ':vid' => $variantId]);
            $curQty = (int) ($curStmt->fetchColumn() ?: 0);

            $mergedQty = min((int) $info['stock'], $curQty + $addQty);
            if ($mergedQty <= 0) {
                continue;
            }

            if ($curQty > 0) {
                $upd = $this->pdo->prepare(
                    'UPDATE cart_items SET quantity = :qty WHERE cart_id = :cid AND variant_id = :vid'
                );
                $upd->execute([':qty' => $mergedQty, ':cid' => $cartId, ':vid' => $variantId]);
            } else {
                $ins = $this->pdo->prepare(
                    'INSERT INTO cart_items (cart_id, variant_id, quantity) VALUES (:cid, :vid, :qty)'
                );
                $ins->execute([':cid' => $cartId, ':vid' => $variantId, ':qty' => $mergedQty]);
            }
        }

        unset($_SESSION[self::SESSION_CART_KEY]);
    }

    /**
     * Lấy chi tiết đầy đủ giỏ hàng (kèm giá hiệu lực, ảnh, tồn kho, tổng tiền).
     */
    public function getCartDetails(?int $userId): array
    {
        $map = $this->getRawMap($userId);
        $threshold = self::freeShippingThreshold();

        if (empty($map)) {
            return [
                'items'                   => [],
                'total_quantity'          => 0,
                'subtotal'                => 0.0,
                'formatted_subtotal'      => FormatHelper::money(0.0),
                'free_shipping_threshold' => $threshold,
                'amount_to_free_ship'     => $threshold,
                'has_stock_issue'         => false,
            ];
        }

        $variantIds = array_keys($map);
        $placeholders = implode(',', array_fill(0, count($variantIds), '?'));

        $sql = "SELECT pv.id AS variant_id, pv.product_id, pv.variant_name, pv.sku,
                       pv.shade_hex, pv.price, pv.sale_price, pv.stock,
                       p.name AS product_name, p.is_hidden, b.name AS brand_name,
                       COALESCE(
                           (SELECT pi.image_path FROM product_images pi
                            WHERE pi.product_id = p.id AND pi.variant_id = pv.id
                            ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC LIMIT 1),
                           (SELECT pi2.image_path FROM product_images pi2
                            WHERE pi2.product_id = p.id
                            ORDER BY pi2.is_primary DESC, pi2.sort_order ASC, pi2.id ASC LIMIT 1)
                       ) AS image_path
                FROM product_variants pv
                INNER JOIN products p ON p.id = pv.product_id
                INNER JOIN brands b ON b.id = p.brand_id
                WHERE pv.id IN ($placeholders)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($variantIds);

        $rowsById = [];
        foreach ($stmt->fetchAll() as $row) {
            $rowsById[(int) $row['variant_id']] = $row;
        }

        $items = [];
        $totalQty = 0;
        $subtotal = 0.0;
        $hasStockIssue = false;

        foreach ($map as $vid => $qty) {
            if (!isset($rowsById[$vid]) || !empty($rowsById[$vid]['is_hidden'])) {
                // Tự động dọn biến thể đã bị ẩn/xoá khỏi giỏ
                $this->removeItemRaw($userId, $vid);
                continue;
            }

            $r = $rowsById[$vid];
            $price     = (float) $r['price'];
            $salePrice = ($r['sale_price'] !== null && (float) $r['sale_price'] > 0 && (float) $r['sale_price'] < $price)
                ? (float) $r['sale_price']
                : null;
            $unitPrice = $salePrice ?? $price;
            $stock     = (int) $r['stock'];
            $lineTotal = $unitPrice * $qty;

            if ($stock <= 0 || $qty > $stock) {
                $hasStockIssue = true;
            }

            $imgPath = !empty($r['image_path']) ? (string) $r['image_path'] : 'uploads/products/prod_cream.jpg';

            $items[] = [
                'variant_id'           => $vid,
                'product_id'           => (int) $r['product_id'],
                'product_name'         => (string) $r['product_name'],
                'brand_name'           => (string) $r['brand_name'],
                'variant_name'         => (string) $r['variant_name'],
                'sku'                  => (string) $r['sku'],
                'shade_hex'            => $r['shade_hex'] !== null ? (string) $r['shade_hex'] : null,
                'price'                => $price,
                'sale_price'           => $salePrice,
                'unit_price'           => $unitPrice,
                'formatted_unit_price' => FormatHelper::money($unitPrice),
                'formatted_old_price'  => FormatHelper::money($price),
                'quantity'             => $qty,
                'stock'                => $stock,
                'line_total'           => $lineTotal,
                'formatted_line_total' => FormatHelper::money($lineTotal),
                'image_url'            => app_url($imgPath),
                'detail_url'           => app_url('product_detail.php?id=' . (int) $r['product_id']),
                'exceeds_stock'        => ($stock <= 0 || $qty > $stock),
            ];

            $totalQty += $qty;
            $subtotal += $lineTotal;
        }

        return [
            'items'                   => $items,
            'total_quantity'          => $totalQty,
            'subtotal'                => $subtotal,
            'formatted_subtotal'      => FormatHelper::money($subtotal),
            'free_shipping_threshold' => $threshold,
            'amount_to_free_ship'     => max(0.0, $threshold - $subtotal),
            'has_stock_issue'         => $hasStockIssue,
        ];
    }

    /**
     * Thêm sản phẩm (biến thể) vào giỏ hàng, kiểm tra tồn kho.
     */
    public function addItem(?int $userId, int $variantId, int $quantity = 1): array
    {
        if ($variantId <= 0 || $quantity <= 0) {
            return ['ok' => false, 'message' => 'Thông tin sản phẩm hoặc số lượng không hợp lệ.'];
        }

        $info = $this->fetchVariantInfo($variantId);
        if ($info === null) {
            return ['ok' => false, 'message' => 'Sản phẩm không tồn tại hoặc đã ngừng kinh doanh.'];
        }

        $stock = (int) $info['stock'];
        if ($stock <= 0) {
            return ['ok' => false, 'message' => 'Phiên bản này hiện đã tạm hết hàng.'];
        }

        $map = $this->getRawMap($userId);
        $currentQty = $map[$variantId] ?? 0;
        $newQty = $currentQty + $quantity;

        if ($newQty > $stock) {
            return [
                'ok'      => false,
                'message' => 'Số lượng vượt quá tồn kho hiện có (còn ' . $stock . ' sản phẩm).',
            ];
        }

        $this->setItemRaw($userId, $variantId, $newQty);

        return [
            'ok'      => true,
            'message' => 'Đã thêm "' . $info['product_name'] . ' (' . $info['variant_name'] . ')" vào giỏ hàng.',
            'cart'    => $this->getCartDetails($userId),
        ];
    }

    /**
     * Cập nhật số lượng 1 biến thể trong giỏ (<= 0 sẽ xoá khỏi giỏ).
     */
    public function updateItem(?int $userId, int $variantId, int $quantity): array
    {
        if ($variantId <= 0) {
            return ['ok' => false, 'message' => 'Biến thể sản phẩm không hợp lệ.'];
        }

        if ($quantity <= 0) {
            return $this->removeItem($userId, $variantId);
        }

        $info = $this->fetchVariantInfo($variantId);
        if ($info === null) {
            $this->removeItemRaw($userId, $variantId);
            return [
                'ok'      => false,
                'message' => 'Sản phẩm không còn khả dụng và đã được gỡ khỏi giỏ hàng.',
                'cart'    => $this->getCartDetails($userId),
            ];
        }

        $stock = (int) $info['stock'];
        if ($quantity > $stock) {
            return [
                'ok'      => false,
                'message' => 'Chỉ còn ' . $stock . ' sản phẩm trong kho cho phiên bản này.',
                'cart'    => $this->getCartDetails($userId),
            ];
        }

        $this->setItemRaw($userId, $variantId, $quantity);

        return [
            'ok'      => true,
            'message' => 'Đã cập nhật số lượng sản phẩm.',
            'cart'    => $this->getCartDetails($userId),
        ];
    }

    public function removeItem(?int $userId, int $variantId): array
    {
        $this->removeItemRaw($userId, $variantId);
        return [
            'ok'      => true,
            'message' => 'Đã xoá sản phẩm khỏi giỏ hàng.',
            'cart'    => $this->getCartDetails($userId),
        ];
    }

    public function clearCart(?int $userId): array
    {
        if ($userId !== null && $userId > 0) {
            $stmt = $this->pdo->prepare(
                'DELETE ci FROM cart_items ci
                 INNER JOIN carts c ON c.id = ci.cart_id
                 WHERE c.user_id = :uid'
            );
            $stmt->execute([':uid' => $userId]);
        } else {
            AuthService::ensureSession();
            unset($_SESSION[self::SESSION_CART_KEY]);
        }

        return [
            'ok'      => true,
            'message' => 'Đã làm trống giỏ hàng.',
            'cart'    => $this->getCartDetails($userId),
        ];
    }

    private function setItemRaw(?int $userId, int $variantId, int $quantity): void
    {
        if ($userId !== null && $userId > 0) {
            $cartId = $this->getOrCreateDbCartId($userId);
            $stmt = $this->pdo->prepare(
                'INSERT INTO cart_items (cart_id, variant_id, quantity)
                 VALUES (:cid, :vid, :qty)
                 ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)'
            );
            $stmt->execute([
                ':cid' => $cartId,
                ':vid' => $variantId,
                ':qty' => $quantity,
            ]);
            return;
        }

        AuthService::ensureSession();
        if (!isset($_SESSION[self::SESSION_CART_KEY]) || !is_array($_SESSION[self::SESSION_CART_KEY])) {
            $_SESSION[self::SESSION_CART_KEY] = [];
        }
        $_SESSION[self::SESSION_CART_KEY][$variantId] = $quantity;
    }

    private function removeItemRaw(?int $userId, int $variantId): void
    {
        if ($userId !== null && $userId > 0) {
            $stmt = $this->pdo->prepare(
                'DELETE ci FROM cart_items ci
                 INNER JOIN carts c ON c.id = ci.cart_id
                 WHERE c.user_id = :uid AND ci.variant_id = :vid'
            );
            $stmt->execute([':uid' => $userId, ':vid' => $variantId]);
            return;
        }

        AuthService::ensureSession();
        if (isset($_SESSION[self::SESSION_CART_KEY][$variantId])) {
            unset($_SESSION[self::SESSION_CART_KEY][$variantId]);
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Services;

use App\Entities\Order;
use App\Entities\OrderItem;
use PDO;
use Throwable;

/**
 * Dịch vụ quản lý đơn hàng cho Web-Admin: lọc đa tiêu chí, cập nhật trạng thái xuôi chiều & hoàn tồn kho khi huỷ.
 */
class OrderAdminService
{
    /** @var PDO */
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getDistinctProvinces(): array
    {
        return $this->pdo->query('SELECT DISTINCT shipping_province FROM orders ORDER BY shipping_province ASC')
            ->fetchAll(PDO::FETCH_COLUMN);
    }

    public function getDistinctDistricts(): array
    {
        return $this->pdo->query('SELECT DISTINCT shipping_district FROM orders ORDER BY shipping_district ASC')
            ->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Lọc đơn hàng đa tiêu chí: trạng thái, từ ngày - đến ngày, tỉnh/TP, quận/huyện, từ khoá.
     */
    public function listOrders(array $filters = []): array
    {
        $sql = 'SELECT o.*, u.username, u.email,
                       (SELECT COALESCE(SUM(oi.quantity), 0) FROM order_items oi WHERE oi.order_id = o.id) AS total_qty
                FROM orders o
                INNER JOIN users u ON u.id = o.user_id
                WHERE 1=1';
        $params = [];

        $status = trim((string) ($filters['status'] ?? ''));
        if (in_array($status, ['pending', 'confirmed', 'shipping', 'delivered', 'cancelled'], true)) {
            $sql .= ' AND o.order_status = :status';
            $params[':status'] = $status;
        }

        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
            $sql .= ' AND o.created_at >= :date_from';
            $params[':date_from'] = $dateFrom . ' 00:00:00';
        }

        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
            $sql .= ' AND o.created_at <= :date_to';
            $params[':date_to'] = $dateTo . ' 23:59:59';
        }

        $province = trim((string) ($filters['province'] ?? ''));
        if ($province !== '') {
            $sql .= ' AND o.shipping_province LIKE :prov';
            $params[':prov'] = '%' . $province . '%';
        }

        $district = trim((string) ($filters['district'] ?? ''));
        if ($district !== '') {
            $sql .= ' AND o.shipping_district LIKE :dist';
            $params[':dist'] = '%' . $district . '%';
        }

        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $sql .= ' AND (o.order_code LIKE :q1 OR o.recipient_name LIKE :q2 OR o.recipient_phone LIKE :q3 OR u.username LIKE :q4)';
            $like = '%' . $q . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
        }

        $sql .= ' ORDER BY o.created_at DESC, o.id DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getOrderDetail(int $orderId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT o.*, u.username, u.email AS user_email, u.full_name AS user_full_name, c.code AS coupon_code
             FROM orders o
             INNER JOIN users u ON u.id = o.user_id
             LEFT JOIN coupons c ON c.id = o.coupon_id
             WHERE o.id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $orderId]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        $itemStmt = $this->pdo->prepare('SELECT * FROM order_items WHERE order_id = :oid ORDER BY id ASC');
        $itemStmt->execute([':oid' => $orderId]);
        $items = [];
        foreach ($itemStmt->fetchAll() as $ir) {
            $items[] = new OrderItem($ir);
        }

        $histStmt = $this->pdo->prepare(
            'SELECT h.*, u.full_name AS actor_name, u.role AS actor_role
             FROM order_status_history h
             LEFT JOIN users u ON u.id = h.changed_by
             WHERE h.order_id = :oid
             ORDER BY h.created_at ASC, h.id ASC'
        );
        $histStmt->execute([':oid' => $orderId]);

        return [
            'order'       => new Order($row),
            'raw'         => $row,
            'items'       => $items,
            'history'     => $histStmt->fetchAll(),
            'coupon_code' => $row['coupon_code'] ?? null,
        ];
    }

    /**
     * Cập nhật trạng thái đơn hàng CHỈ THEO CHIỀU XUÔI (dùng Order::canTransitionTo).
     * - Khi chuyển -> cancelled: hoàn tồn kho nguyên tử + ghi inventory_logs + hoàn mã giảm giá.
     * - Khi chuyển -> delivered: đánh dấu đã thanh toán + cộng sold_count cho products.
     *
     * @return array{ok:bool, message:string}
     */
    public function updateOrderStatus(int $orderId, string $nextStatus, int $adminId, string $note = ''): array
    {
        try {
            $this->pdo->beginTransaction();

            $stmt = $this->pdo->prepare('SELECT * FROM orders WHERE id = :id LIMIT 1 FOR UPDATE');
            $stmt->execute([':id' => $orderId]);
            $row = $stmt->fetch();

            if (!$row) {
                $this->pdo->rollBack();
                return ['ok' => false, 'message' => 'Không tìm thấy đơn hàng.'];
            }

            $order = new Order($row);
            $fromStatus = $order->getOrderStatus();

            if (!$order->canTransitionTo($nextStatus)) {
                $this->pdo->rollBack();
                return [
                    'ok'      => false,
                    'message' => 'Không thể chuyển trạng thái từ "' . OrderService::orderStatusLabel($fromStatus)
                        . '" sang "' . OrderService::orderStatusLabel($nextStatus) . '" (chỉ cho phép cập nhật xuôi chiều).',
                ];
            }

            $newPaymentStatus = (string) $row['payment_status'];
            if ($nextStatus === 'delivered' && $newPaymentStatus === 'unpaid') {
                $newPaymentStatus = 'paid';
            } elseif ($nextStatus === 'cancelled' && $newPaymentStatus === 'paid') {
                $newPaymentStatus = 'refunded';
            }

            $this->pdo->prepare(
                'UPDATE orders SET order_status = :st, payment_status = :pst WHERE id = :id'
            )->execute([
                ':st'  => $nextStatus,
                ':pst' => $newPaymentStatus,
                ':id'  => $orderId,
            ]);

            $itemsStmt = $this->pdo->prepare('SELECT product_id, variant_id, quantity FROM order_items WHERE order_id = :oid');
            $itemsStmt->execute([':oid' => $orderId]);
            $orderItems = $itemsStmt->fetchAll();

            if ($nextStatus === 'cancelled') {
                $restoreStmt = $this->pdo->prepare('UPDATE product_variants SET stock = stock + :qty WHERE id = :vid');
                $logStmt = $this->pdo->prepare(
                    'INSERT INTO inventory_logs (variant_id, order_id, change_qty, reason, created_by)
                     VALUES (:vid, :oid, :cqty, \'cancel\', :uid)'
                );
                foreach ($orderItems as $it) {
                    $qty = (int) $it['quantity'];
                    $vid = (int) $it['variant_id'];
                    $restoreStmt->execute([':qty' => $qty, ':vid' => $vid]);
                    $logStmt->execute([
                        ':vid'  => $vid,
                        ':oid'  => $orderId,
                        ':cqty' => $qty,
                        ':uid'  => $adminId,
                    ]);
                }

                if (!empty($row['coupon_id'])) {
                    $cid = (int) $row['coupon_id'];
                    $this->pdo->prepare('DELETE FROM coupon_usages WHERE order_id = :oid')
                        ->execute([':oid' => $orderId]);
                    $this->pdo->prepare('UPDATE coupons SET used_count = GREATEST(0, used_count - 1) WHERE id = :cid')
                        ->execute([':cid' => $cid]);
                }
            } elseif ($nextStatus === 'delivered') {
                $soldStmt = $this->pdo->prepare('UPDATE products SET sold_count = sold_count + :qty WHERE id = :pid');
                foreach ($orderItems as $it) {
                    $soldStmt->execute([':qty' => (int) $it['quantity'], ':pid' => (int) $it['product_id']]);
                }
            }

            $histNote = trim($note) !== ''
                ? trim($note)
                : 'Quản trị viên cập nhật sang "' . OrderService::orderStatusLabel($nextStatus) . '"';
            $this->pdo->prepare(
                'INSERT INTO order_status_history (order_id, from_status, to_status, changed_by, note)
                 VALUES (:oid, :from_st, :to_st, :uid, :note)'
            )->execute([
                ':oid'     => $orderId,
                ':from_st' => $fromStatus,
                ':to_st'   => $nextStatus,
                ':uid'     => $adminId,
                ':note'    => $histNote,
            ]);

            $this->pdo->commit();

            $extra = $nextStatus === 'cancelled' ? ' và đã hoàn lại tồn kho' : '';
            return [
                'ok'      => true,
                'message' => 'Đã cập nhật đơn ' . $order->getOrderCode() . ' sang "' . OrderService::orderStatusLabel($nextStatus) . '"' . $extra . '.',
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return [
                'ok'      => false,
                'message' => APP_DEBUG ? $e->getMessage() : 'Không thể cập nhật trạng thái đơn hàng.',
            ];
        }
    }

    public function getDashboardStats(): array
    {
        $totalOrders     = (int) $this->pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
        $pendingOrders   = (int) $this->pdo->query("SELECT COUNT(*) FROM orders WHERE order_status = 'pending'")->fetchColumn();
        $deliveredRev    = (float) $this->pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE order_status = 'delivered'")->fetchColumn();
        $totalCustomers  = (int) $this->pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();
        $activeProducts  = (int) $this->pdo->query('SELECT COUNT(*) FROM products WHERE is_hidden = 0')->fetchColumn();

        $lowStock = $this->pdo->query(
            'SELECT pv.id, pv.variant_name, pv.sku, pv.stock, p.id AS product_id, p.name AS product_name
             FROM product_variants pv
             INNER JOIN products p ON p.id = pv.product_id
             WHERE pv.stock <= 10
             ORDER BY pv.stock ASC, pv.id ASC
             LIMIT 6'
        )->fetchAll();

        $recentOrders = $this->pdo->query(
            'SELECT o.id, o.order_code, o.recipient_name, o.total_amount, o.order_status, o.payment_method, o.created_at
             FROM orders o
             ORDER BY o.created_at DESC, o.id DESC
             LIMIT 6'
        )->fetchAll();

        return [
            'total_orders'    => $totalOrders,
            'pending_orders'  => $pendingOrders,
            'delivered_rev'   => $deliveredRev,
            'total_customers' => $totalCustomers,
            'active_products' => $activeProducts,
            'low_stock'       => $lowStock,
            'recent_orders'   => $recentOrders,
        ];
    }
}

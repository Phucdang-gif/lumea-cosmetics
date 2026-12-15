<?php

declare(strict_types=1);

namespace App\Services;

use App\Entities\Coupon;
use App\Entities\Order;
use App\Entities\OrderItem;
use PDO;
use Throwable;

/**
 * Dịch vụ xử lý đặt hàng (Transaction + FOR UPDATE), tính phí ship, mã giảm giá, hoá đơn và huỷ đơn hoàn kho.
 */
class OrderService
{
    /** @var PDO */
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public static function orderStatusLabel(string $status): string
    {
        $map = [
            'pending'   => 'Chờ xác nhận',
            'confirmed' => 'Đã xác nhận',
            'shipping'  => 'Đang giao hàng',
            'delivered' => 'Đã giao thành công',
            'cancelled' => 'Đã huỷ',
        ];
        return $map[$status] ?? $status;
    }

    public static function paymentMethodLabel(string $method): string
    {
        return $method === 'online' ? 'Chuyển khoản / Thanh toán trực tuyến' : 'Thanh toán khi nhận hàng (COD)';
    }

    public static function paymentStatusLabel(string $status): string
    {
        $map = [
            'unpaid'   => 'Chưa thanh toán',
            'paid'     => 'Đã thanh toán',
            'refunded' => 'Đã hoàn tiền',
        ];
        return $map[$status] ?? $status;
    }

    /**
     * Tính phí vận chuyển dựa trên cấu hình .env và tỉnh/thành phố nhận hàng.
     */
    public static function calculateShippingFee(float $subtotal, string $province): float
    {
        $threshold   = (float) env('FREE_SHIPPING_THRESHOLD', '500000');
        $innerFee    = (float) env('SHIPPING_FEE_INNER_CITY', '20000');
        $provinceFee = (float) env('SHIPPING_FEE_OTHER_PROVINCE', '35000');

        if ($subtotal <= 0 || $subtotal >= $threshold) {
            return 0.0;
        }

        $norm = mb_strtolower(trim($province), 'UTF-8');
        if (
            $norm === ''
            || strpos($norm, 'hồ chí minh') !== false
            || strpos($norm, 'ho chi minh') !== false
            || strpos($norm, 'tp.hcm') !== false
            || strpos($norm, 'tphcm') !== false
        ) {
            return $innerFee;
        }

        return $provinceFee;
    }

    /**
     * Kiểm tra mã giảm giá cho khách hàng và tạm tính hiện tại.
     *
     * @return array{ok:bool, message:string, coupon?:Coupon, discount?:float}
     */
    public function validateCoupon(string $code, int $userId, float $subtotal, bool $forUpdate = false): array
    {
        $cleanCode = strtoupper(trim($code));
        if ($cleanCode === '') {
            return ['ok' => false, 'message' => 'Vui lòng nhập mã giảm giá.'];
        }

        $sql = 'SELECT * FROM coupons WHERE code = :code LIMIT 1' . ($forUpdate ? ' FOR UPDATE' : '');
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':code' => $cleanCode]);
        $row = $stmt->fetch();

        if (!$row) {
            return ['ok' => false, 'message' => 'Mã giảm giá "' . $cleanCode . '" không tồn tại.'];
        }

        $coupon = new Coupon($row);

        $usageStmt = $this->pdo->prepare(
            'SELECT 1 FROM coupon_usages WHERE coupon_id = :cid AND user_id = :uid LIMIT 1'
        );
        $usageStmt->execute([':cid' => $coupon->getId(), ':uid' => $userId]);
        $alreadyUsed = (bool) $usageStmt->fetchColumn();

        if ($alreadyUsed) {
            return ['ok' => false, 'message' => 'Bạn đã sử dụng mã giảm giá "' . $cleanCode . '" trước đó.'];
        }

        if (empty($row['is_active'])) {
            return ['ok' => false, 'message' => 'Mã giảm giá này hiện đã tạm ngưng.'];
        }

        $now = date('Y-m-d H:i:s');
        if ($now < (string) $row['starts_at'] || $now > (string) $row['expires_at']) {
            return ['ok' => false, 'message' => 'Mã giảm giá đã hết hạn hoặc chưa đến thời gian áp dụng.'];
        }

        if ($row['max_uses'] !== null && (int) $row['used_count'] >= (int) $row['max_uses']) {
            return ['ok' => false, 'message' => 'Mã giảm giá đã hết lượt sử dụng.'];
        }

        $minOrder = (float) $row['min_order_amount'];
        if ($subtotal < $minOrder) {
            return [
                'ok'      => false,
                'message' => 'Mã "' . $cleanCode . '" áp dụng cho đơn từ ' . number_format($minOrder, 0, ',', '.') . '₫.',
            ];
        }

        if (!$coupon->isValidFor($subtotal, $now, false)) {
            return ['ok' => false, 'message' => 'Mã giảm giá không hợp lệ cho đơn hàng này.'];
        }

        $discount = $coupon->calculateDiscount($subtotal);

        return [
            'ok'       => true,
            'message'  => 'Áp dụng mã "' . $cleanCode . '" thành công (-' . number_format($discount, 0, ',', '.') . '₫).',
            'coupon'   => $coupon,
            'discount' => $discount,
        ];
    }

    /**
     * Đặt hàng trong 1 Transaction nguyên tử:
     * - Khoá dòng biến thể bằng SELECT ... FOR UPDATE
     * - Kiểm tra tồn kho & trừ kho nguyên tử (WHERE stock >= qty)
     * - Lưu orders, order_items (snapshot), order_status_history, inventory_logs, coupon_usages
     * - Xoá giỏ hàng của khách
     *
     * @return array{ok:bool, message:string, errors?:array<string,string>, order_id?:int, order_code?:string}
     */
    public function placeOrder(int $userId, array $input): array
    {
        $recipientName    = trim((string) ($input['recipient_name'] ?? ''));
        $recipientPhone   = AuthService::normalizePhone((string) ($input['recipient_phone'] ?? ''));
        $shippingAddress  = trim((string) ($input['shipping_address'] ?? ''));
        $shippingWard     = trim((string) ($input['shipping_ward'] ?? ''));
        $shippingDistrict = trim((string) ($input['shipping_district'] ?? ''));
        $shippingProvince = trim((string) ($input['shipping_province'] ?? ''));
        $paymentMethod    = (string) ($input['payment_method'] ?? 'cod');
        $couponCode       = trim((string) ($input['coupon_code'] ?? ''));
        $note             = trim((string) ($input['note'] ?? ''));
        $saveAddress      = !empty($input['save_address']);

        $errors = [];
        if ($recipientName === '' || mb_strlen($recipientName, 'UTF-8') < 2 || mb_strlen($recipientName, 'UTF-8') > 100) {
            $errors['recipient_name'] = 'Vui lòng nhập họ tên người nhận (2–100 ký tự).';
        }
        if (!AuthService::isValidPhone($recipientPhone)) {
            $errors['recipient_phone'] = 'Số điện thoại người nhận không hợp lệ.';
        }
        if ($shippingAddress === '' || mb_strlen($shippingAddress, 'UTF-8') > 255) {
            $errors['shipping_address'] = 'Vui lòng nhập số nhà, tên đường.';
        }
        if ($shippingWard === '' || mb_strlen($shippingWard, 'UTF-8') > 100) {
            $errors['shipping_ward'] = 'Vui lòng nhập Phường/Xã.';
        }
        if ($shippingDistrict === '' || mb_strlen($shippingDistrict, 'UTF-8') > 100) {
            $errors['shipping_district'] = 'Vui lòng nhập Quận/Huyện.';
        }
        if ($shippingProvince === '' || mb_strlen($shippingProvince, 'UTF-8') > 100) {
            $errors['shipping_province'] = 'Vui lòng nhập Tỉnh/Thành phố.';
        }
        if (!in_array($paymentMethod, ['cod', 'online'], true)) {
            $errors['payment_method'] = 'Phương thức thanh toán không hợp lệ.';
        }

        if (!empty($errors)) {
            return [
                'ok'      => false,
                'message' => 'Vui lòng kiểm tra lại thông tin giao hàng.',
                'errors'  => $errors,
            ];
        }

        try {
            $this->pdo->beginTransaction();

            // 1. Lấy giỏ hàng DB của user
            $cartStmt = $this->pdo->prepare(
                'SELECT ci.variant_id, ci.quantity
                 FROM cart_items ci
                 INNER JOIN carts c ON c.id = ci.cart_id
                 WHERE c.user_id = :uid
                 ORDER BY ci.variant_id ASC'
            );
            $cartStmt->execute([':uid' => $userId]);
            $cartRows = $cartStmt->fetchAll();

            if (empty($cartRows)) {
                $this->pdo->rollBack();
                return [
                    'ok'      => false,
                    'message' => 'Giỏ hàng của bạn đang trống. Vui lòng thêm sản phẩm trước khi đặt hàng.',
                ];
            }

            // 2. Khoá từng dòng biến thể theo thứ tự variant_id tăng dần (FOR UPDATE) để chống race condition
            $lockStmt = $this->pdo->prepare(
                'SELECT pv.id AS variant_id, pv.product_id, pv.variant_name, pv.sku,
                        pv.price, pv.sale_price, pv.stock,
                        p.name AS product_name, p.is_hidden
                 FROM product_variants pv
                 INNER JOIN products p ON p.id = pv.product_id
                 WHERE pv.id = :vid
                 FOR UPDATE'
            );

            $orderLines = [];
            $subtotal = 0.0;

            foreach ($cartRows as $cr) {
                $vid = (int) $cr['variant_id'];
                $qty = (int) $cr['quantity'];
                if ($qty <= 0) {
                    continue;
                }

                $lockStmt->execute([':vid' => $vid]);
                $v = $lockStmt->fetch();

                if (!$v || !empty($v['is_hidden'])) {
                    $this->pdo->rollBack();
                    return [
                        'ok'      => false,
                        'message' => 'Một sản phẩm trong giỏ hiện đã ngừng kinh doanh. Vui lòng kiểm tra lại giỏ hàng.',
                    ];
                }

                $stock = (int) $v['stock'];
                if ($qty > $stock) {
                    $this->pdo->rollBack();
                    return [
                        'ok'      => false,
                        'message' => 'Sản phẩm "' . $v['product_name'] . ' (' . $v['variant_name'] . ')" chỉ còn ' . $stock . ' trong kho (bạn đang đặt ' . $qty . ').',
                    ];
                }

                $price     = (float) $v['price'];
                $salePrice = ($v['sale_price'] !== null && (float) $v['sale_price'] > 0 && (float) $v['sale_price'] < $price)
                    ? (float) $v['sale_price']
                    : null;
                $unitPrice = $salePrice ?? $price;
                $lineTotal = $unitPrice * $qty;

                $orderLines[] = [
                    'product_id'   => (int) $v['product_id'],
                    'variant_id'   => $vid,
                    'product_name' => (string) $v['product_name'],
                    'variant_name' => (string) $v['variant_name'],
                    'sku'          => (string) $v['sku'],
                    'unit_price'   => $unitPrice,
                    'quantity'     => $qty,
                    'subtotal'     => $lineTotal,
                ];
                $subtotal += $lineTotal;
            }

            if (empty($orderLines)) {
                $this->pdo->rollBack();
                return ['ok' => false, 'message' => 'Giỏ hàng không có sản phẩm hợp lệ.'];
            }

            // 3. Kiểm tra mã giảm giá (nếu có) với FOR UPDATE
            $couponId       = null;
            $discountAmount = 0.0;

            if ($couponCode !== '') {
                $couponCheck = $this->validateCoupon($couponCode, $userId, $subtotal, true);
                if (!$couponCheck['ok']) {
                    $this->pdo->rollBack();
                    return [
                        'ok'      => false,
                        'message' => $couponCheck['message'],
                        'errors'  => ['coupon_code' => $couponCheck['message']],
                    ];
                }
                /** @var Coupon $coupon */
                $coupon         = $couponCheck['coupon'];
                $couponId       = $coupon->getId();
                $discountAmount = (float) $couponCheck['discount'];
            }

            // 4. Tính phí vận chuyển & tổng tiền
            $shippingFee = self::calculateShippingFee($subtotal, $shippingProvince);
            $totalAmount = max(0.0, $subtotal + $shippingFee - $discountAmount);

            // 5. Tạo mã đơn hàng duy nhất & lưu bảng orders
            $orderCode = 'ORD' . date('YmdHis') . str_pad((string) random_int(0, 999), 3, '0', STR_PAD_LEFT);

            $orderIns = $this->pdo->prepare(
                'INSERT INTO orders (
                    order_code, user_id, coupon_id,
                    recipient_name, recipient_phone,
                    shipping_address, shipping_ward, shipping_district, shipping_province,
                    payment_method, payment_status, order_status,
                    subtotal_amount, shipping_fee, discount_amount, total_amount, note
                 ) VALUES (
                    :code, :uid, :cid,
                    :rname, :rphone,
                    :saddr, :sward, :sdist, :sprov,
                    :pmethod, \'unpaid\', \'pending\',
                    :sub, :ship, :disc, :total, :note
                 )'
            );
            $orderIns->execute([
                ':code'    => $orderCode,
                ':uid'     => $userId,
                ':cid'     => $couponId,
                ':rname'   => $recipientName,
                ':rphone'  => $recipientPhone,
                ':saddr'   => $shippingAddress,
                ':sward'   => $shippingWard,
                ':sdist'   => $shippingDistrict,
                ':sprov'   => $shippingProvince,
                ':pmethod' => $paymentMethod,
                ':sub'     => $subtotal,
                ':ship'    => $shippingFee,
                ':disc'    => $discountAmount,
                ':total'   => $totalAmount,
                ':note'    => $note !== '' ? $note : null,
            ]);
            $orderId = (int) $this->pdo->lastInsertId();

            // 6. Lưu order_items (snapshot), trừ tồn kho nguyên tử & ghi inventory_logs
            $itemIns = $this->pdo->prepare(
                'INSERT INTO order_items (
                    order_id, product_id, variant_id,
                    product_name, variant_name, sku,
                    unit_price, quantity, subtotal
                 ) VALUES (
                    :oid, :pid, :vid,
                    :pname, :vname, :sku,
                    :uprice, :qty, :sub
                 )'
            );
            $deductStmt = $this->pdo->prepare(
                'UPDATE product_variants SET stock = stock - :qty WHERE id = :vid AND stock >= :qty_check'
            );
            $invLogIns = $this->pdo->prepare(
                'INSERT INTO inventory_logs (variant_id, order_id, change_qty, reason, created_by)
                 VALUES (:vid, :oid, :cqty, \'order\', :uid)'
            );

            foreach ($orderLines as $line) {
                $deductStmt->execute([
                    ':qty'       => $line['quantity'],
                    ':vid'       => $line['variant_id'],
                    ':qty_check' => $line['quantity'],
                ]);
                if ($deductStmt->rowCount() !== 1) {
                    $this->pdo->rollBack();
                    return [
                        'ok'      => false,
                        'message' => 'Tồn kho sản phẩm "' . $line['product_name'] . '" vừa thay đổi. Vui lòng thử lại.',
                    ];
                }

                $itemIns->execute([
                    ':oid'    => $orderId,
                    ':pid'    => $line['product_id'],
                    ':vid'    => $line['variant_id'],
                    ':pname'  => $line['product_name'],
                    ':vname'  => $line['variant_name'],
                    ':sku'    => $line['sku'],
                    ':uprice' => $line['unit_price'],
                    ':qty'    => $line['quantity'],
                    ':sub'    => $line['subtotal'],
                ]);

                $invLogIns->execute([
                    ':vid'  => $line['variant_id'],
                    ':oid'  => $orderId,
                    ':cqty' => -$line['quantity'],
                    ':uid'  => $userId,
                ]);
            }

            // 7. Ghi lịch sử trạng thái đơn hàng
            $histIns = $this->pdo->prepare(
                'INSERT INTO order_status_history (order_id, from_status, to_status, changed_by, note)
                 VALUES (:oid, NULL, \'pending\', :uid, :note)'
            );
            $histIns->execute([
                ':oid'  => $orderId,
                ':uid'  => $userId,
                ':note' => 'Khách đặt hàng (' . ($paymentMethod === 'online' ? 'Trực tuyến' : 'COD') . ')',
            ]);

            // 8. Ghi nhận sử dụng mã giảm giá (nếu có)
            if ($couponId !== null) {
                $this->pdo->prepare(
                    'INSERT INTO coupon_usages (coupon_id, user_id, order_id) VALUES (:cid, :uid, :oid)'
                )->execute([':cid' => $couponId, ':uid' => $userId, ':oid' => $orderId]);

                $this->pdo->prepare(
                    'UPDATE coupons SET used_count = used_count + 1 WHERE id = :cid'
                )->execute([':cid' => $couponId]);
            }

            // 9. Tuỳ chọn lưu địa chỉ mới vào sổ địa chỉ
            if ($saveAddress) {
                $cntStmt = $this->pdo->prepare('SELECT COUNT(*) FROM user_addresses WHERE user_id = :uid');
                $cntStmt->execute([':uid' => $userId]);
                $isFirst = ((int) $cntStmt->fetchColumn()) === 0 ? 1 : 0;

                $this->pdo->prepare(
                    'INSERT INTO user_addresses (user_id, recipient_name, recipient_phone, address_detail, ward, district, province, is_default)
                     VALUES (:uid, :name, :phone, :detail, :ward, :dist, :prov, :is_def)'
                )->execute([
                    ':uid'    => $userId,
                    ':name'   => $recipientName,
                    ':phone'  => $recipientPhone,
                    ':detail' => $shippingAddress,
                    ':ward'   => $shippingWard,
                    ':dist'   => $shippingDistrict,
                    ':prov'   => $shippingProvince,
                    ':is_def' => $isFirst,
                ]);
            }

            // 10. Xoá giỏ hàng của khách sau khi đặt thành công
            $this->pdo->prepare(
                'DELETE ci FROM cart_items ci
                 INNER JOIN carts c ON c.id = ci.cart_id
                 WHERE c.user_id = :uid'
            )->execute([':uid' => $userId]);

            $this->pdo->commit();

            return [
                'ok'         => true,
                'message'    => 'Đặt hàng thành công! Mã đơn hàng của bạn là ' . $orderCode . '.',
                'order_id'   => $orderId,
                'order_code' => $orderCode,
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return [
                'ok'      => false,
                'message' => APP_DEBUG ? $e->getMessage() : 'Không thể hoàn tất đặt hàng lúc này. Vui lòng thử lại.',
            ];
        }
    }

    /**
     * Lấy chi tiết đơn hàng của đúng khách hàng sở hữu (chống IDOR).
     */
    public function getOrderForCustomer(int $orderId, int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT o.*, c.code AS coupon_code
             FROM orders o
             LEFT JOIN coupons c ON c.id = o.coupon_id
             WHERE o.id = :oid AND o.user_id = :uid
             LIMIT 1'
        );
        $stmt->execute([':oid' => $orderId, ':uid' => $userId]);
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        $itemStmt = $this->pdo->prepare(
            'SELECT * FROM order_items WHERE order_id = :oid ORDER BY id ASC'
        );
        $itemStmt->execute([':oid' => $orderId]);
        $items = [];
        foreach ($itemStmt->fetchAll() as $ir) {
            $items[] = new OrderItem($ir);
        }

        $histStmt = $this->pdo->prepare(
            'SELECT h.*, u.full_name AS actor_name
             FROM order_status_history h
             LEFT JOIN users u ON u.id = h.changed_by
             WHERE h.order_id = :oid
             ORDER BY h.created_at ASC, h.id ASC'
        );
        $histStmt->execute([':oid' => $orderId]);
        $history = $histStmt->fetchAll();

        return [
            'order'       => new Order($row),
            'raw'         => $row,
            'items'       => $items,
            'history'     => $history,
            'coupon_code' => $row['coupon_code'] ?? null,
        ];
    }

    /**
     * Danh sách lịch sử đơn hàng của khách hàng (kèm số lượng món & danh sách item rút gọn).
     */
    public function getCustomerOrders(int $userId, string $statusFilter = ''): array
    {
        $sql = 'SELECT o.*,
                       (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS item_lines,
                       (SELECT COALESCE(SUM(oi.quantity), 0) FROM order_items oi WHERE oi.order_id = o.id) AS total_qty
                FROM orders o
                WHERE o.user_id = :uid';
        $params = [':uid' => $userId];

        if (in_array($statusFilter, ['pending', 'confirmed', 'shipping', 'delivered', 'cancelled'], true)) {
            $sql .= ' AND o.order_status = :status';
            $params[':status'] = $statusFilter;
        }

        $sql .= ' ORDER BY o.created_at DESC, o.id DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $orders = $stmt->fetchAll();

        if (empty($orders)) {
            return [];
        }

        $orderIds = array_map(static function ($r) { return (int) $r['id']; }, $orders);
        $in = implode(',', array_fill(0, count($orderIds), '?'));
        $itemsStmt = $this->pdo->prepare(
            "SELECT * FROM order_items WHERE order_id IN ($in) ORDER BY id ASC"
        );
        $itemsStmt->execute($orderIds);

        $itemsByOrder = [];
        foreach ($itemsStmt->fetchAll() as $ir) {
            $itemsByOrder[(int) $ir['order_id']][] = new OrderItem($ir);
        }

        foreach ($orders as &$o) {
            $o['entity'] = new Order($o);
            $o['items']  = $itemsByOrder[(int) $o['id']] ?? [];
        }
        unset($o);

        return $orders;
    }

    /**
     * Khách hàng tự huỷ đơn hàng khi còn trạng thái pending, đồng thời hoàn tồn kho và ghi log.
     *
     * @return array{ok:bool, message:string}
     */
    public function cancelOrderByCustomer(int $orderId, int $userId, string $reason = ''): array
    {
        try {
            $this->pdo->beginTransaction();

            $stmt = $this->pdo->prepare(
                'SELECT * FROM orders WHERE id = :oid AND user_id = :uid LIMIT 1 FOR UPDATE'
            );
            $stmt->execute([':oid' => $orderId, ':uid' => $userId]);
            $row = $stmt->fetch();

            if (!$row) {
                $this->pdo->rollBack();
                return ['ok' => false, 'message' => 'Không tìm thấy đơn hàng hoặc bạn không có quyền thao tác.'];
            }

            $order = new Order($row);
            if (!$order->canBeCancelledBy('customer')) {
                $this->pdo->rollBack();
                return ['ok' => false, 'message' => 'Chỉ có thể huỷ đơn hàng khi đang ở trạng thái "Chờ xác nhận".'];
            }

            // Cập nhật trạng thái đơn hàng -> cancelled
            $this->pdo->prepare(
                'UPDATE orders SET order_status = \'cancelled\' WHERE id = :oid'
            )->execute([':oid' => $orderId]);

            // Hoàn lại tồn kho cho từng biến thể & ghi inventory_logs
            $itemsStmt = $this->pdo->prepare('SELECT variant_id, quantity FROM order_items WHERE order_id = :oid');
            $itemsStmt->execute([':oid' => $orderId]);
            $items = $itemsStmt->fetchAll();

            $restoreStmt = $this->pdo->prepare(
                'UPDATE product_variants SET stock = stock + :qty WHERE id = :vid'
            );
            $logStmt = $this->pdo->prepare(
                'INSERT INTO inventory_logs (variant_id, order_id, change_qty, reason, created_by)
                 VALUES (:vid, :oid, :cqty, \'cancel\', :uid)'
            );

            foreach ($items as $it) {
                $qty = (int) $it['quantity'];
                $vid = (int) $it['variant_id'];
                $restoreStmt->execute([':qty' => $qty, ':vid' => $vid]);
                $logStmt->execute([
                    ':vid'  => $vid,
                    ':oid'  => $orderId,
                    ':cqty' => $qty,
                    ':uid'  => $userId,
                ]);
            }

            // Hoàn lượt mã giảm giá nếu đơn có áp dụng mã
            if (!empty($row['coupon_id'])) {
                $cid = (int) $row['coupon_id'];
                $this->pdo->prepare('DELETE FROM coupon_usages WHERE order_id = :oid AND user_id = :uid')
                    ->execute([':oid' => $orderId, ':uid' => $userId]);
                $this->pdo->prepare('UPDATE coupons SET used_count = GREATEST(0, used_count - 1) WHERE id = :cid')
                    ->execute([':cid' => $cid]);
            }

            // Ghi lịch sử trạng thái
            $cancelNote = trim($reason) !== '' ? 'Khách huỷ đơn: ' . trim($reason) : 'Khách hàng tự huỷ đơn';
            $this->pdo->prepare(
                'INSERT INTO order_status_history (order_id, from_status, to_status, changed_by, note)
                 VALUES (:oid, \'pending\', \'cancelled\', :uid, :note)'
            )->execute([
                ':oid'  => $orderId,
                ':uid'  => $userId,
                ':note' => $cancelNote,
            ]);

            $this->pdo->commit();
            return ['ok' => true, 'message' => 'Đã huỷ đơn hàng ' . $order->getOrderCode() . ' và hoàn lại tồn kho.'];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return [
                'ok'      => false,
                'message' => APP_DEBUG ? $e->getMessage() : 'Không thể huỷ đơn hàng lúc này.',
            ];
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Entities;

/**
 * Thực thể Đơn hàng (bảng orders) đóng gói quy tắc chuyển trạng thái xuôi chiều.
 */
class Order
{
    /** @var array<string, string[]> */
    private const TRANSITIONS = [
        'pending'   => ['confirmed', 'cancelled'],
        'confirmed' => ['shipping', 'cancelled'],
        'shipping'  => ['delivered'],
        'delivered' => [],
        'cancelled' => [],
    ];

    /** @var int */
    private $id;
    /** @var string */
    private $orderCode;
    /** @var int */
    private $userId;
    /** @var int|null */
    private $couponId;
    /** @var string */
    private $shippingAddress;
    /** @var string|null */
    private $shippingWard;
    /** @var string */
    private $shippingDistrict;
    /** @var string */
    private $shippingProvince;
    /** @var string */
    private $paymentMethod;
    /** @var string */
    private $paymentStatus;
    /** @var string */
    private $orderStatus;
    /** @var float */
    private $subtotalAmount;
    /** @var float */
    private $shippingFee;
    /** @var float */
    private $discountAmount;
    /** @var float */
    private $totalAmount;

    public function __construct(array $data)
    {
        $this->id               = (int) ($data['id'] ?? 0);
        $this->orderCode        = (string) ($data['order_code'] ?? '');
        $this->userId           = (int) ($data['user_id'] ?? 0);
        $this->couponId         = isset($data['coupon_id']) && $data['coupon_id'] !== null ? (int) $data['coupon_id'] : null;
        $this->shippingAddress  = (string) ($data['shipping_address'] ?? '');
        $this->shippingWard     = isset($data['shipping_ward']) && $data['shipping_ward'] !== '' ? (string) $data['shipping_ward'] : null;
        $this->shippingDistrict = (string) ($data['shipping_district'] ?? '');
        $this->shippingProvince = (string) ($data['shipping_province'] ?? '');
        $this->paymentMethod    = (string) ($data['payment_method'] ?? 'cod');
        $this->paymentStatus    = (string) ($data['payment_status'] ?? 'unpaid');
        $this->orderStatus      = (string) ($data['order_status'] ?? 'pending');
        $this->subtotalAmount   = (float) ($data['subtotal_amount'] ?? 0);
        $this->shippingFee      = (float) ($data['shipping_fee'] ?? 0);
        $this->discountAmount   = (float) ($data['discount_amount'] ?? 0);
        $this->totalAmount      = (float) ($data['total_amount'] ?? $this->recalculateTotal());
    }

    public function getId(): int { return $this->id; }
    public function getOrderCode(): string { return $this->orderCode; }
    public function getUserId(): int { return $this->userId; }
    public function getCouponId(): ?int { return $this->couponId; }
    public function getShippingAddress(): string { return $this->shippingAddress; }
    public function getShippingWard(): ?string { return $this->shippingWard; }
    public function getShippingDistrict(): string { return $this->shippingDistrict; }
    public function getShippingProvince(): string { return $this->shippingProvince; }
    public function getPaymentMethod(): string { return $this->paymentMethod; }
    public function getPaymentStatus(): string { return $this->paymentStatus; }
    public function getOrderStatus(): string { return $this->orderStatus; }
    public function getSubtotalAmount(): float { return $this->subtotalAmount; }
    public function getShippingFee(): float { return $this->shippingFee; }
    public function getDiscountAmount(): float { return $this->discountAmount; }
    public function getTotalAmount(): float { return $this->totalAmount; }

    public function getFullShippingAddress(): string
    {
        return implode(', ', array_filter([
            $this->shippingAddress,
            $this->shippingWard,
            $this->shippingDistrict,
            $this->shippingProvince,
        ]));
    }

    /** @return string[] */
    public function getAllowedNextStatuses(): array
    {
        return self::TRANSITIONS[$this->orderStatus] ?? [];
    }

    public function canTransitionTo(string $nextStatus): bool
    {
        return in_array($nextStatus, $this->getAllowedNextStatuses(), true);
    }

    public function canBeCancelledBy(string $role): bool
    {
        if ($role === 'customer') {
            return $this->orderStatus === 'pending';
        }
        if ($role === 'admin') {
            return in_array($this->orderStatus, ['pending', 'confirmed'], true);
        }
        return false;
    }

    public function recalculateTotal(): float
    {
        return max(0.0, $this->subtotalAmount + $this->shippingFee - $this->discountAmount);
    }
}

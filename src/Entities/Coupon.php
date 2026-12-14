<?php

declare(strict_types=1);

namespace App\Entities;

/**
 * Mã giảm giá (bảng coupons).
 */
class Coupon
{
    /** @var int */
    private $id;
    /** @var string */
    private $code;
    /** @var string */
    private $discountType;
    /** @var float */
    private $discountValue;
    /** @var float */
    private $minOrderAmount;
    /** @var int|null */
    private $maxUses;
    /** @var int */
    private $usedCount;
    /** @var string */
    private $startsAt;
    /** @var string */
    private $expiresAt;
    /** @var bool */
    private $isActive;

    public function __construct(array $data)
    {
        $this->id             = (int) ($data['id'] ?? 0);
        $this->code           = (string) ($data['code'] ?? '');
        $this->discountType   = (string) ($data['discount_type'] ?? 'fixed');
        $this->discountValue  = (float) ($data['discount_value'] ?? 0);
        $this->minOrderAmount = (float) ($data['min_order_amount'] ?? 0);
        $this->maxUses        = isset($data['max_uses']) && $data['max_uses'] !== null ? (int) $data['max_uses'] : null;
        $this->usedCount      = (int) ($data['used_count'] ?? 0);
        $this->startsAt       = (string) ($data['starts_at'] ?? '');
        $this->expiresAt      = (string) ($data['expires_at'] ?? '');
        $this->isActive       = !empty($data['is_active']);
    }

    public function getId(): int { return $this->id; }
    public function getCode(): string { return $this->code; }

    public function isValidFor(float $subtotal, ?string $now = null, bool $alreadyUsedByUser = false): bool
    {
        if (!$this->isActive || $alreadyUsedByUser || $subtotal < $this->minOrderAmount) {
            return false;
        }
        if ($this->maxUses !== null && $this->usedCount >= $this->maxUses) {
            return false;
        }
        $current = $now ?? date('Y-m-d H:i:s');
        return $current >= $this->startsAt && $current <= $this->expiresAt;
    }

    public function calculateDiscount(float $subtotal): float
    {
        if ($this->discountType === 'percent') {
            return round($subtotal * ($this->discountValue / 100.0));
        }
        return min($subtotal, $this->discountValue);
    }
}

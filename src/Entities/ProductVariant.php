<?php

declare(strict_types=1);

namespace App\Entities;

/**
 * Biến thể sản phẩm (bảng product_variants): màu sắc, dung tích, giá, tồn kho, lô & HSD.
 */
class ProductVariant
{
    /** @var int */
    private $id;
    /** @var int */
    private $productId;
    /** @var string */
    private $sku;
    /** @var string */
    private $variantName;
    /** @var string|null */
    private $shadeName;
    /** @var string|null */
    private $shadeHex;
    /** @var string|null */
    private $volume;
    /** @var float */
    private $price;
    /** @var float|null */
    private $salePrice;
    /** @var int */
    private $stock;
    /** @var string|null */
    private $batchNo;
    /** @var string|null */
    private $expiryDate;
    /** @var bool */
    private $isActive;

    public function __construct(array $data)
    {
        $this->id          = (int) ($data['id'] ?? 0);
        $this->productId   = (int) ($data['product_id'] ?? 0);
        $this->sku         = (string) ($data['sku'] ?? '');
        $this->variantName = (string) ($data['variant_name'] ?? '');
        $this->shadeName   = isset($data['shade_name']) ? (string) $data['shade_name'] : null;
        $this->shadeHex    = isset($data['shade_hex']) ? (string) $data['shade_hex'] : null;
        $this->volume      = isset($data['volume']) ? (string) $data['volume'] : null;
        $this->price       = (float) ($data['price'] ?? 0);
        $this->salePrice   = isset($data['sale_price']) && $data['sale_price'] !== null ? (float) $data['sale_price'] : null;
        $this->stock       = (int) ($data['stock'] ?? 0);
        $this->batchNo     = isset($data['batch_no']) ? (string) $data['batch_no'] : null;
        $this->expiryDate  = isset($data['expiry_date']) ? (string) $data['expiry_date'] : null;
        $this->isActive    = !isset($data['is_active']) || (bool) $data['is_active'];
    }

    public function getId(): int { return $this->id; }
    public function getProductId(): int { return $this->productId; }
    public function getSku(): string { return $this->sku; }
    public function getVariantName(): string { return $this->variantName; }
    public function getShadeName(): ?string { return $this->shadeName; }
    public function getShadeHex(): ?string { return $this->shadeHex; }
    public function getVolume(): ?string { return $this->volume; }
    public function getPrice(): float { return $this->price; }
    public function getSalePrice(): ?float { return $this->salePrice; }
    public function getStock(): int { return $this->stock; }
    public function getBatchNo(): ?string { return $this->batchNo; }
    public function getExpiryDate(): ?string { return $this->expiryDate; }
    public function isActive(): bool { return $this->isActive; }

    public function getEffectivePrice(): float
    {
        return ($this->salePrice !== null && $this->salePrice > 0 && $this->salePrice < $this->price)
            ? $this->salePrice
            : $this->price;
    }

    public function isExpired(?string $referenceDate = null): bool
    {
        if ($this->expiryDate === null || $this->expiryDate === '') {
            return false;
        }
        $today = $referenceDate ?? date('Y-m-d');
        return $this->expiryDate < $today;
    }

    public function isAvailable(): bool
    {
        return $this->isActive && $this->stock > 0 && !$this->isExpired();
    }
}

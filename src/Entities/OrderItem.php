<?php

declare(strict_types=1);

namespace App\Entities;

/**
 * Chi tiết từng biến thể trong đơn hàng (bảng order_items).
 */
class OrderItem
{
    /** @var int */
    private $id;
    /** @var int */
    private $orderId;
    /** @var int */
    private $productId;
    /** @var int */
    private $variantId;
    /** @var string */
    private $productName;
    /** @var string */
    private $variantName;
    /** @var string */
    private $sku;
    /** @var float */
    private $unitPrice;
    /** @var int */
    private $quantity;
    /** @var float */
    private $subtotal;

    public function __construct(array $data)
    {
        $this->id          = (int) ($data['id'] ?? 0);
        $this->orderId     = (int) ($data['order_id'] ?? 0);
        $this->productId   = (int) ($data['product_id'] ?? 0);
        $this->variantId   = (int) ($data['variant_id'] ?? 0);
        $this->productName = (string) ($data['product_name'] ?? '');
        $this->variantName = (string) ($data['variant_name'] ?? '');
        $this->sku         = (string) ($data['sku'] ?? '');
        $this->unitPrice   = (float) ($data['unit_price'] ?? 0);
        $this->quantity    = (int) ($data['quantity'] ?? 1);
        $this->subtotal    = (float) ($data['subtotal'] ?? ($this->unitPrice * $this->quantity));
    }

    public function getId(): int { return $this->id; }
    public function getOrderId(): int { return $this->orderId; }
    public function getProductId(): int { return $this->productId; }
    public function getVariantId(): int { return $this->variantId; }
    public function getProductName(): string { return $this->productName; }
    public function getVariantName(): string { return $this->variantName; }
    public function getSku(): string { return $this->sku; }
    public function getUnitPrice(): float { return $this->unitPrice; }
    public function getQuantity(): int { return $this->quantity; }
    public function getSubtotal(): float { return $this->subtotal; }
}

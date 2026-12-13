<?php

declare(strict_types=1);

namespace App\Entities;

/**
 * Ảnh sản phẩm / biến thể (bảng product_images - Single Source of Truth).
 */
class ProductImage
{
    /** @var int */
    private $id;
    /** @var int */
    private $productId;
    /** @var int|null */
    private $variantId;
    /** @var string */
    private $imagePath;
    /** @var int */
    private $sortOrder;
    /** @var bool */
    private $isPrimary;

    public function __construct(array $data)
    {
        $this->id        = (int) ($data['id'] ?? 0);
        $this->productId = (int) ($data['product_id'] ?? 0);
        $this->variantId = isset($data['variant_id']) && $data['variant_id'] !== null ? (int) $data['variant_id'] : null;
        $this->imagePath = (string) ($data['image_path'] ?? '');
        $this->sortOrder = (int) ($data['sort_order'] ?? 0);
        $this->isPrimary = !empty($data['is_primary']);
    }

    public function getId(): int { return $this->id; }
    public function getProductId(): int { return $this->productId; }
    public function getVariantId(): ?int { return $this->variantId; }
    public function getImagePath(): string { return $this->imagePath; }
    public function getSortOrder(): int { return $this->sortOrder; }
    public function isPrimary(): bool { return $this->isPrimary; }
}

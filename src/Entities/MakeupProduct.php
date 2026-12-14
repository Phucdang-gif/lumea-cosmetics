<?php

declare(strict_types=1);

namespace App\Entities;

/**
 * Sản phẩm Trang điểm (EER Subtype IS-A Product, bảng product_makeup_specs).
 */
class MakeupProduct extends Product
{
    /** @var string|null */
    private $finishType;
    /** @var bool */
    private $isWaterproof;

    public function __construct(array $data)
    {
        parent::__construct($data);
        $this->productType  = 'makeup';
        $this->finishType   = isset($data['finish_type']) ? (string) $data['finish_type'] : null;
        $this->isWaterproof = !empty($data['is_waterproof']);
    }

    public function getFinishType(): ?string { return $this->finishType; }
    public function isWaterproof(): bool { return $this->isWaterproof; }
}

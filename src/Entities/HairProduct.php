<?php

declare(strict_types=1);

namespace App\Entities;

/**
 * Sản phẩm Chăm sóc tóc (EER Subtype IS-A Product, bảng product_hair_specs).
 */
class HairProduct extends Product
{
    /** @var string|null */
    private $hairType;
    /** @var bool */
    private $isSulfateFree;

    public function __construct(array $data)
    {
        parent::__construct($data);
        $this->productType   = 'hair';
        $this->hairType      = isset($data['hair_type']) ? (string) $data['hair_type'] : null;
        $this->isSulfateFree = !empty($data['is_sulfate_free']);
    }

    public function getHairType(): ?string { return $this->hairType; }
    public function isSulfateFree(): bool { return $this->isSulfateFree; }
}

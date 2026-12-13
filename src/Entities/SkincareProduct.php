<?php

declare(strict_types=1);

namespace App\Entities;

/**
 * Sản phẩm Chăm sóc da (EER Subtype IS-A Product, bảng product_skincare_specs).
 */
class SkincareProduct extends Product
{
    /** @var string|null */
    private $keyIngredients;
    /** @var string|null */
    private $spfRating;
    /** @var string|null */
    private $usageTime;

    public function __construct(array $data)
    {
        parent::__construct($data);
        $this->productType    = 'skincare';
        $this->keyIngredients = isset($data['key_ingredients']) ? (string) $data['key_ingredients'] : null;
        $this->spfRating      = isset($data['spf_rating']) ? (string) $data['spf_rating'] : null;
        $this->usageTime      = isset($data['usage_time']) ? (string) $data['usage_time'] : null;
    }

    public function getKeyIngredients(): ?string { return $this->keyIngredients; }
    public function getSpfRating(): ?string { return $this->spfRating; }
    public function getUsageTime(): ?string { return $this->usageTime; }
}

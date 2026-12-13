<?php

declare(strict_types=1);

namespace App\Entities;

/**
 * Dụng cụ & Thiết bị làm đẹp (EER Subtype IS-A Product, bảng product_tool_specs).
 */
class ToolProduct extends Product
{
    /** @var string|null */
    private $material;
    /** @var string|null */
    private $powerSource;
    /** @var int|null */
    private $warrantyMonths;

    public function __construct(array $data)
    {
        parent::__construct($data);
        $this->productType    = 'tools';
        $this->material       = isset($data['material']) ? (string) $data['material'] : null;
        $this->powerSource    = isset($data['power_source']) ? (string) $data['power_source'] : null;
        $this->warrantyMonths = isset($data['warranty_months']) && $data['warranty_months'] !== null ? (int) $data['warranty_months'] : null;
    }

    public function getMaterial(): ?string { return $this->material; }
    public function getPowerSource(): ?string { return $this->powerSource; }
    public function getWarrantyMonths(): ?int { return $this->warrantyMonths; }
}

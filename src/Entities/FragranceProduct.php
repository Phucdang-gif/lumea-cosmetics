<?php

declare(strict_types=1);

namespace App\Entities;

/**
 * Sản phẩm Nước hoa (EER Subtype IS-A Product, bảng product_fragrance_specs).
 */
class FragranceProduct extends Product
{
    /** @var string */
    private $concentration;
    /** @var string|null */
    private $topNotes;
    /** @var string|null */
    private $heartNotes;
    /** @var string|null */
    private $baseNotes;
    /** @var string */
    private $genderTarget;

    public function __construct(array $data)
    {
        parent::__construct($data);
        $this->productType   = 'fragrance';
        $this->concentration = (string) ($data['concentration'] ?? 'EDP');
        $this->topNotes      = isset($data['top_notes']) ? (string) $data['top_notes'] : null;
        $this->heartNotes    = isset($data['heart_notes']) ? (string) $data['heart_notes'] : null;
        $this->baseNotes     = isset($data['base_notes']) ? (string) $data['base_notes'] : null;
        $this->genderTarget  = (string) ($data['gender_target'] ?? 'unisex');
    }

    public function getConcentration(): string { return $this->concentration; }
    public function getTopNotes(): ?string { return $this->topNotes; }
    public function getHeartNotes(): ?string { return $this->heartNotes; }
    public function getBaseNotes(): ?string { return $this->baseNotes; }
    public function getGenderTarget(): string { return $this->genderTarget; }
}

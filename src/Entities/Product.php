<?php

declare(strict_types=1);

namespace App\Entities;

/**
 * Lớp cơ sở Sản phẩm mỹ phẩm (EER Supertype, bảng products).
 * Dùng trực tiếp cho nhóm body (Partial specialization).
 */
class Product
{
    /** @var int */
    protected $id;
    /** @var int */
    protected $categoryId;
    /** @var int */
    protected $brandId;
    /** @var string */
    protected $brandName;
    /** @var string */
    protected $name;
    /** @var string */
    protected $productType;
    /** @var float */
    protected $minPrice;
    /** @var string|null */
    protected $description;
    /** @var string|null */
    protected $ingredients;
    /** @var string|null */
    protected $originCountry;
    /** @var int|null */
    protected $paoMonths;
    /** @var bool */
    protected $isHidden;
    /** @var float */
    protected $ratingAvg;
    /** @var int */
    protected $reviewCount;
    /** @var int */
    protected $soldCount;
    /** @var ProductVariant[] */
    protected $variants = [];
    /** @var ProductImage[] */
    protected $images = [];
    /** @var array */
    protected $concerns = [];

    public function __construct(array $data)
    {
        $this->id            = (int) ($data['id'] ?? 0);
        $this->categoryId    = (int) ($data['category_id'] ?? 0);
        $this->brandId       = (int) ($data['brand_id'] ?? 0);
        $this->brandName     = (string) ($data['brand_name'] ?? '');
        $this->name          = (string) ($data['name'] ?? '');
        $this->productType   = (string) ($data['product_type'] ?? 'skincare');
        $this->minPrice      = (float) ($data['min_price'] ?? 0);
        $this->description   = isset($data['description']) ? (string) $data['description'] : null;
        $this->ingredients   = isset($data['ingredients']) ? (string) $data['ingredients'] : null;
        $this->originCountry = isset($data['origin_country']) ? (string) $data['origin_country'] : null;
        $this->paoMonths     = isset($data['pao_months']) && $data['pao_months'] !== null ? (int) $data['pao_months'] : null;
        $this->isHidden      = !empty($data['is_hidden']);
        $this->ratingAvg     = (float) ($data['rating_avg'] ?? 0.0);
        $this->reviewCount   = (int) ($data['review_count'] ?? 0);
        $this->soldCount     = (int) ($data['sold_count'] ?? 0);
    }

    public function getId(): int { return $this->id; }
    public function getCategoryId(): int { return $this->categoryId; }
    public function getBrandId(): int { return $this->brandId; }
    public function getBrandName(): string { return $this->brandName; }
    public function getName(): string { return $this->name; }
    public function getProductType(): string { return $this->productType; }
    public function getMinPrice(): float { return $this->minPrice; }
    public function getDescription(): ?string { return $this->description; }
    public function getIngredients(): ?string { return $this->ingredients; }
    public function getOriginCountry(): ?string { return $this->originCountry; }
    public function getPaoMonths(): ?int { return $this->paoMonths; }
    public function isHidden(): bool { return $this->isHidden; }
    public function getRatingAvg(): float { return $this->ratingAvg; }
    public function getReviewCount(): int { return $this->reviewCount; }
    public function getSoldCount(): int { return $this->soldCount; }

    /** @param ProductVariant[] $variants */
    public function setVariants(array $variants): void { $this->variants = $variants; }
    /** @return ProductVariant[] */
    public function getVariants(): array { return $this->variants; }

    /** @param ProductImage[] $images */
    public function setImages(array $images): void { $this->images = $images; }
    /** @return ProductImage[] */
    public function getImages(): array { return $this->images; }

    public function setConcerns(array $concerns): void { $this->concerns = $concerns; }
    public function getConcerns(): array { return $this->concerns; }

    /** @return ProductVariant[] */
    public function getActiveVariants(): array
    {
        return array_values(array_filter($this->variants, static function (ProductVariant $v): bool {
            return $v->isActive();
        }));
    }

    public function hasStock(): bool
    {
        foreach ($this->getActiveVariants() as $variant) {
            if ($variant->isAvailable()) {
                return true;
            }
        }
        return false;
    }

    public function getPrimaryImage(?int $variantId = null): ?ProductImage
    {
        if ($variantId !== null) {
            foreach ($this->images as $img) {
                if ($img->getVariantId() === $variantId) {
                    return $img;
                }
            }
        }
        foreach ($this->images as $img) {
            if ($img->isPrimary()) {
                return $img;
            }
        }
        return $this->images[0] ?? null;
    }

    public function calculateMinPrice(): float
    {
        $min = null;
        foreach ($this->getActiveVariants() as $variant) {
            $eff = $variant->getEffectivePrice();
            if ($min === null || $eff < $min) {
                $min = $eff;
            }
        }
        return $min ?? 0.0;
    }
}

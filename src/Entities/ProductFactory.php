<?php

declare(strict_types=1);

namespace App\Entities;

/**
 * Factory khởi tạo đúng lớp con EER của Product dựa trên product_type.
 */
class ProductFactory
{
    public static function fromRow(array $row): Product
    {
        $type = (string) ($row['product_type'] ?? 'body');
        switch ($type) {
            case 'skincare':
                return new SkincareProduct($row);
            case 'makeup':
                return new MakeupProduct($row);
            case 'fragrance':
                return new FragranceProduct($row);
            case 'hair':
                return new HairProduct($row);
            case 'tools':
                return new ToolProduct($row);
            default:
                return new Product($row);
        }
    }
}

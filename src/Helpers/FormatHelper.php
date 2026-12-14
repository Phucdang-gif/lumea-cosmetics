<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Helper định dạng hiển thị, escape HTML và nhãn tiếng Việt cho giao diện Lumea.
 */
class FormatHelper
{
    public static function e(?string $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
    }

    public static function money(float $amount): string
    {
        return number_format($amount, 0, ',', '.') . '₫';
    }

    public static function discountPercent(float $price, ?float $salePrice): int
    {
        if ($salePrice === null || $salePrice <= 0 || $price <= 0 || $salePrice >= $price) {
            return 0;
        }
        return (int) round((($price - $salePrice) / $price) * 100);
    }

    public static function productTypeLabel(string $type): string
    {
        $map = [
            'skincare'  => 'Chăm sóc da',
            'makeup'    => 'Trang điểm',
            'body'      => 'Chăm sóc cơ thể',
            'hair'      => 'Chăm sóc tóc',
            'fragrance' => 'Nước hoa',
            'tools'     => 'Dụng cụ & Phụ kiện',
        ];
        return $map[$type] ?? 'Mỹ phẩm';
    }

    public static function concernGroupLabel(string $group): string
    {
        $map = [
            'skin' => 'Làn da',
            'hair' => 'Tóc & Da đầu',
            'lip'  => 'Môi',
            'body' => 'Cơ thể',
        ];
        return $map[$group] ?? 'Khác';
    }
}

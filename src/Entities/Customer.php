<?php

declare(strict_types=1);

namespace App\Entities;

/**
 * Thực thể Khách hàng (Single Table Inheritance từ bảng users, role = 'customer').
 */
class Customer extends User
{
    /** @var int */
    private $loyaltyPoints;
    /** @var UserAddress[] */
    private $addresses = [];
    /** @var int[] */
    private $concernIds = [];

    public function __construct(array $data, array $addresses = [], array $concernIds = [])
    {
        parent::__construct($data);
        $this->role          = 'customer';
        $this->loyaltyPoints = (int) ($data['loyalty_points'] ?? 0);
        $this->addresses     = $addresses;
        $this->concernIds    = array_map('intval', $concernIds);
    }

    public function getLoyaltyPoints(): int { return $this->loyaltyPoints; }

    /** @return UserAddress[] */
    public function getAddresses(): array { return $this->addresses; }

    /** @return int[] */
    public function getConcernIds(): array { return $this->concernIds; }

    public function getDefaultAddress(): ?UserAddress
    {
        foreach ($this->addresses as $address) {
            if ($address->isDefault()) {
                return $address;
            }
        }
        return $this->addresses[0] ?? null;
    }
}

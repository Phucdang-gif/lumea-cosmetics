<?php

declare(strict_types=1);

namespace App\Entities;

/**
 * Thực thể Khách hàng (EER Subtype IS-A User, bảng customer_profiles).
 */
class Customer extends User
{
    /** @var int|null */
    private $skinTypeId;
    /** @var int */
    private $loyaltyPoints;
    /** @var UserAddress[] */
    private $addresses = [];

    public function __construct(array $data, array $addresses = [])
    {
        parent::__construct($data);
        $this->role          = 'customer';
        $this->skinTypeId    = isset($data['skin_type_id']) && $data['skin_type_id'] !== null ? (int) $data['skin_type_id'] : null;
        $this->loyaltyPoints = (int) ($data['loyalty_points'] ?? 0);
        $this->addresses     = $addresses;
    }

    public function getSkinTypeId(): ?int { return $this->skinTypeId; }
    public function getLoyaltyPoints(): int { return $this->loyaltyPoints; }

    /** @return UserAddress[] */
    public function getAddresses(): array { return $this->addresses; }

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

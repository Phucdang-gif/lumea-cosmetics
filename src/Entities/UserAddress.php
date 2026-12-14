<?php

declare(strict_types=1);

namespace App\Entities;

/**
 * Địa chỉ giao hàng trong sổ địa chỉ của người dùng (bảng user_addresses).
 */
class UserAddress
{
    /** @var int */
    private $id;
    /** @var int */
    private $userId;
    /** @var string */
    private $recipientName;
    /** @var string */
    private $recipientPhone;
    /** @var string */
    private $addressDetail;
    /** @var string|null */
    private $ward;
    /** @var string */
    private $district;
    /** @var string */
    private $province;
    /** @var bool */
    private $isDefault;

    public function __construct(array $data)
    {
        $this->id             = (int) ($data['id'] ?? 0);
        $this->userId         = (int) ($data['user_id'] ?? 0);
        $this->recipientName  = (string) ($data['recipient_name'] ?? '');
        $this->recipientPhone = (string) ($data['recipient_phone'] ?? '');
        $this->addressDetail  = (string) ($data['address_detail'] ?? '');
        $this->ward           = isset($data['ward']) && $data['ward'] !== '' ? (string) $data['ward'] : null;
        $this->district       = (string) ($data['district'] ?? '');
        $this->province       = (string) ($data['province'] ?? '');
        $this->isDefault      = !empty($data['is_default']);
    }

    public function getId(): int { return $this->id; }
    public function getUserId(): int { return $this->userId; }
    public function getRecipientName(): string { return $this->recipientName; }
    public function getRecipientPhone(): string { return $this->recipientPhone; }
    public function getAddressDetail(): string { return $this->addressDetail; }
    public function getWard(): ?string { return $this->ward; }
    public function getDistrict(): string { return $this->district; }
    public function getProvince(): string { return $this->province; }
    public function isDefault(): bool { return $this->isDefault; }

    public function getFullAddress(): string
    {
        return implode(', ', array_filter([
            $this->addressDetail,
            $this->ward,
            $this->district,
            $this->province,
        ]));
    }
}

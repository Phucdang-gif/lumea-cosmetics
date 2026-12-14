<?php

declare(strict_types=1);

namespace App\Entities;

/**
 * Thực thể Quản trị viên (Single Table Inheritance từ bảng users, role = 'admin').
 */
class Admin extends User
{
    /** @var string|null */
    private $staffCode;
    /** @var string */
    private $adminLevel;

    public function __construct(array $data)
    {
        parent::__construct($data);
        $this->role       = 'admin';
        $this->staffCode  = isset($data['staff_code']) ? (string) $data['staff_code'] : null;
        $this->adminLevel = (string) ($data['admin_level'] ?? 'staff');
    }

    public function getStaffCode(): ?string { return $this->staffCode; }
    public function getAdminLevel(): string { return $this->adminLevel; }

    public function isSuperAdmin(): bool
    {
        return $this->adminLevel === 'super_admin';
    }

    public function canManageUsers(): bool
    {
        return $this->isActive() && $this->role === 'admin';
    }
}

<?php

declare(strict_types=1);

namespace App\Entities;

/**
 * Thực thể Quản trị viên (EER Subtype IS-A User, bảng admin_profiles).
 */
class Admin extends User
{
    /** @var string */
    private $staffCode;
    /** @var string */
    private $department;
    /** @var string */
    private $adminLevel;

    public function __construct(array $data)
    {
        parent::__construct($data);
        $this->role       = 'admin';
        $this->staffCode  = (string) ($data['staff_code'] ?? '');
        $this->department = (string) ($data['department'] ?? 'Vận hành');
        $this->adminLevel = (string) ($data['admin_level'] ?? 'staff');
    }

    public function getStaffCode(): string { return $this->staffCode; }
    public function getDepartment(): string { return $this->department; }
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

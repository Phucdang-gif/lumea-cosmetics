<?php

declare(strict_types=1);

namespace App\Entities;

/**
 * Lớp cha User ánh xạ EER Supertype từ bảng users.
 */
abstract class User
{
    /** @var int */
    protected $id;
    /** @var string */
    protected $username;
    /** @var string */
    protected $email;
    /** @var string */
    protected $passwordHash;
    /** @var string */
    protected $fullName;
    /** @var string */
    protected $phone;
    /** @var string */
    protected $role;
    /** @var string */
    protected $status;
    /** @var string|null */
    protected $createdAt;

    public function __construct(array $data)
    {
        $this->id           = (int) ($data['id'] ?? 0);
        $this->username     = (string) ($data['username'] ?? '');
        $this->email        = (string) ($data['email'] ?? '');
        $this->passwordHash = (string) ($data['password_hash'] ?? '');
        $this->fullName     = (string) ($data['full_name'] ?? '');
        $this->phone        = (string) ($data['phone'] ?? '');
        $this->role         = (string) ($data['role'] ?? 'customer');
        $this->status       = (string) ($data['status'] ?? 'active');
        $this->createdAt    = isset($data['created_at']) ? (string) $data['created_at'] : null;
    }

    public function getId(): int { return $this->id; }
    public function getUsername(): string { return $this->username; }
    public function getEmail(): string { return $this->email; }
    public function getFullName(): string { return $this->fullName; }
    public function getPhone(): string { return $this->phone; }
    public function getRole(): string { return $this->role; }
    public function getStatus(): string { return $this->status; }
    public function getCreatedAt(): ?string { return $this->createdAt; }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function verifyPassword(string $plainPassword): bool
    {
        return $this->passwordHash !== '' && password_verify($plainPassword, $this->passwordHash);
    }
}

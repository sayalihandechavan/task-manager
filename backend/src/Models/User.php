<?php

declare(strict_types=1);

namespace App\Models;

final class User
{
    public const ROLE_ADMIN = 'admin';
    public const ROLE_USER = 'user';

    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $email,
        public readonly string $role,
        public readonly string $passwordHash,
        public readonly bool $isActive,
        public readonly ?string $createdAt = null,
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            $row['name'],
            $row['email'],
            $row['role'],
            $row['password_hash'],
            (bool) $row['is_active'],
            $row['created_at'] ?? null,
        );
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function toArray(): array
    {
        return [
            'id'        => $this->id,
            'name'      => $this->name,
            'email'     => $this->email,
            'role'      => $this->role,
            'createdAt' => $this->createdAt,
        ];
    }
}

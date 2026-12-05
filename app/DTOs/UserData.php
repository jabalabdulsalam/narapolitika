<?php

namespace App\DTOs;

use App\Enums\UserRole;

final readonly class UserData
{
    public function __construct(
        public string $name,
        public string $username,
        public string $email,
        public UserRole $role,
        public bool $isActive = true,
        public ?string $position = null,
        public ?string $password = null,
    ) {}

    /**
     * @param  array<string, mixed>  $d
     */
    public static function fromArray(array $d): self
    {
        return new self(
            name: $d['name'],
            username: $d['username'],
            email: $d['email'],
            role: UserRole::from($d['role']),
            isActive: (bool) ($d['is_active'] ?? true),
            position: filled($d['position'] ?? null) ? $d['position'] : null,
            password: filled($d['password'] ?? null) ? $d['password'] : null,
        );
    }
}

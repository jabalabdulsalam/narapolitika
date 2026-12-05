<?php

namespace App\DTOs;

final readonly class ProfileData
{
    /**
     * @param  array<string, string>  $socials
     */
    public function __construct(
        public string $name,
        public ?string $bio = null,
        public ?string $position = null,
        public ?int $avatarId = null,
        public array $socials = [],
    ) {}

    /**
     * @param  array<string, mixed>  $d
     */
    public static function fromArray(array $d): self
    {
        return new self(
            name: $d['name'],
            bio: filled($d['bio'] ?? null) ? $d['bio'] : null,
            position: filled($d['position'] ?? null) ? $d['position'] : null,
            avatarId: filled($d['avatar_id'] ?? null) ? (int) $d['avatar_id'] : null,
            socials: array_filter($d['socials'] ?? [], 'filled'),
        );
    }
}

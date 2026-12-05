<?php

namespace App\DTOs;

final readonly class EditorialMemberData
{
    public function __construct(
        public int $groupId,
        public string $name,
        public string $position,
        public ?int $userId = null,
        public ?int $photoId = null,
    ) {}

    /**
     * @param  array<string, mixed>  $d
     */
    public static function fromArray(array $d): self
    {
        return new self(
            groupId: (int) $d['group_id'],
            name: $d['name'],
            position: $d['position'],
            userId: filled($d['user_id'] ?? null) ? (int) $d['user_id'] : null,
            photoId: filled($d['photo_id'] ?? null) ? (int) $d['photo_id'] : null,
        );
    }
}

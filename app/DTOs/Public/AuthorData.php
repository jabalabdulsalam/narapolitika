<?php

namespace App\DTOs\Public;

use App\Models\User;

/**
 * Public author profile. Never includes email or account status; only the public role label.
 */
final readonly class AuthorData
{
    /**
     * @param  array<string, string>  $socials
     */
    public function __construct(
        public string $name,
        public string $url,
        public ?string $avatarUrl,
        public ?string $position,
        public ?string $bio = null,
        public array $socials = [],
        public ?int $articleCount = null,
        public ?string $roleLabel = null,
    ) {}

    /**
     * Expects `avatar` to be eager loaded.
     */
    public static function fromModel(User $user, bool $withProfile = false, ?int $articleCount = null): self
    {
        return new self(
            name: $user->name,
            url: route('authors.show', $user->username, absolute: false),
            avatarUrl: $user->avatar?->variantUrl('square'),
            position: $user->position,
            bio: $withProfile ? $user->bio : null,
            socials: $withProfile ? array_filter((array) $user->socials) : [],
            articleCount: $articleCount,
            roleLabel: $withProfile ? $user->role->publicLabel() : null,
        );
    }
}

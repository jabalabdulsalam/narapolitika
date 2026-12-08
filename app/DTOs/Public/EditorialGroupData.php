<?php

namespace App\DTOs\Public;

use App\Models\EditorialGroup;
use App\Models\EditorialMember;

final readonly class EditorialGroupData
{
    /**
     * @param  list<array{name: string, position: string, photoUrl: string|null, authorUrl: string|null}>  $members
     */
    public function __construct(
        public string $name,
        public array $members,
    ) {}

    /**
     * Expects `members.user` and `members.photo` to be eager loaded, in display order.
     */
    public static function fromModel(EditorialGroup $group): self
    {
        return new self(
            name: $group->name,
            members: $group->members->map(fn (EditorialMember $member): array => [
                'name' => $member->name,
                'position' => $member->position,
                'photoUrl' => $member->photo?->variantUrl('square'),
                'authorUrl' => $member->user ? route('authors.show', $member->user->username, absolute: false) : null,
            ])->values()->all(),
        );
    }
}

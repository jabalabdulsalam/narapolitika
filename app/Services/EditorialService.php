<?php

namespace App\Services;

use App\DTOs\EditorialMemberData;
use App\DTOs\Public\EditorialGroupData;
use App\Models\EditorialGroup;
use App\Models\EditorialMember;

class EditorialService
{
    public function __construct(private SortOrder $sortOrder) {}

    /**
     * Groups with members, in display order, for the public Redaksi page. Empty groups are skipped.
     *
     * @return list<EditorialGroupData>
     */
    public function publicGroups(): array
    {
        return EditorialGroup::query()
            ->whereHas('members')
            ->with(['members' => fn ($query) => $query->with(['user:id,username', 'photo'])->orderBy('sort_order')->orderBy('id')])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (EditorialGroup $group): EditorialGroupData => EditorialGroupData::fromModel($group))
            ->all();
    }

    public function createGroup(string $name): EditorialGroup
    {
        return EditorialGroup::create([
            'name' => $name,
            'sort_order' => (int) EditorialGroup::max('sort_order') + 1,
        ]);
    }

    public function renameGroup(EditorialGroup $group, string $name): EditorialGroup
    {
        $group->update(['name' => $name]);

        return $group;
    }

    /**
     * Deleting a group also deletes its members.
     */
    public function deleteGroup(EditorialGroup $group): void
    {
        $group->delete();
    }

    public function moveGroup(EditorialGroup $group, int $direction): void
    {
        $this->sortOrder->move(EditorialGroup::query()->orderBy('sort_order')->orderBy('id')->get(), $group, $direction);
    }

    public function createMember(EditorialMemberData $data): EditorialMember
    {
        return EditorialMember::create([
            ...$this->memberAttributes($data),
            'sort_order' => (int) EditorialMember::where('group_id', $data->groupId)->max('sort_order') + 1,
        ]);
    }

    public function updateMember(EditorialMember $member, EditorialMemberData $data): EditorialMember
    {
        $member->update([
            ...$this->memberAttributes($data),
            ...($member->group_id !== $data->groupId
                ? ['sort_order' => (int) EditorialMember::where('group_id', $data->groupId)->max('sort_order') + 1]
                : []),
        ]);

        return $member;
    }

    public function deleteMember(EditorialMember $member): void
    {
        $member->delete();
    }

    public function moveMember(EditorialMember $member, int $direction): void
    {
        $siblings = EditorialMember::query()
            ->where('group_id', $member->group_id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $this->sortOrder->move($siblings, $member, $direction);
    }

    /**
     * @return array<string, mixed>
     */
    private function memberAttributes(EditorialMemberData $data): array
    {
        return [
            'group_id' => $data->groupId,
            'user_id' => $data->userId,
            'name' => $data->name,
            'position' => $data->position,
            'photo_id' => $data->photoId,
        ];
    }
}

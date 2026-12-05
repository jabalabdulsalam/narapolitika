<?php

namespace App\Livewire\Dashboard\Editorial;

use App\DTOs\EditorialMemberData;
use App\Models\EditorialGroup;
use App\Models\EditorialMember;
use App\Models\Media;
use App\Models\User;
use App\Services\EditorialService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.dashboard')]
#[Title('Redaksi')]
class Index extends Component
{
    #[Locked]
    public ?int $editingGroupId = null;

    public string $groupName = '';

    #[Locked]
    public ?int $editingMemberId = null;

    public string $memberGroupId = '';

    public string $memberName = '';

    public string $memberPosition = '';

    public string $memberUserId = '';

    public ?int $memberPhotoId = null;

    public function mount(): void
    {
        $this->authorize('viewAny', EditorialGroup::class);
    }

    public function createGroup(): void
    {
        $this->authorize('create', EditorialGroup::class);

        $this->reset('editingGroupId', 'groupName');
        $this->resetErrorBag();
        $this->dispatch('open-dialog', name: 'group-form');
    }

    public function editGroup(int $id): void
    {
        $group = EditorialGroup::findOrFail($id);
        $this->authorize('update', $group);

        $this->editingGroupId = $group->id;
        $this->groupName = $group->name;
        $this->resetErrorBag();
        $this->dispatch('open-dialog', name: 'group-form');
    }

    public function saveGroup(EditorialService $editorial): void
    {
        $group = $this->editingGroupId ? EditorialGroup::findOrFail($this->editingGroupId) : null;
        $this->authorize($group ? 'update' : 'create', $group ?? EditorialGroup::class);

        $this->validate(['groupName' => ['required', 'string', 'max:100']], attributes: ['groupName' => 'nama grup']);

        $group ? $editorial->renameGroup($group, $this->groupName) : $editorial->createGroup($this->groupName);

        $this->dispatch('close-dialog', name: 'group-form');
        $this->dispatch('toast', message: 'Grup tersimpan.', type: 'success');
    }

    public function moveGroup(int $id, int $direction, EditorialService $editorial): void
    {
        $group = EditorialGroup::findOrFail($id);
        $this->authorize('update', $group);

        $editorial->moveGroup($group, $direction);
    }

    public function deleteGroup(int $id, EditorialService $editorial): void
    {
        $group = EditorialGroup::findOrFail($id);
        $this->authorize('delete', $group);

        $editorial->deleteGroup($group);

        $this->dispatch('toast', message: 'Grup dihapus.', type: 'success');
    }

    public function createMember(int $groupId): void
    {
        $this->authorize('create', EditorialMember::class);

        $this->reset('editingMemberId', 'memberName', 'memberPosition', 'memberUserId', 'memberPhotoId');
        $this->memberGroupId = (string) $groupId;
        $this->resetErrorBag();
        $this->dispatch('open-dialog', name: 'member-form');
    }

    public function editMember(int $id): void
    {
        $member = EditorialMember::findOrFail($id);
        $this->authorize('update', $member);

        $this->editingMemberId = $member->id;
        $this->memberGroupId = (string) $member->group_id;
        $this->memberName = $member->name;
        $this->memberPosition = $member->position;
        $this->memberUserId = (string) $member->user_id;
        $this->memberPhotoId = $member->photo_id;
        $this->resetErrorBag();
        $this->dispatch('open-dialog', name: 'member-form');
    }

    /**
     * Linking a user fills in an empty name so admins do not retype it.
     */
    public function updatedMemberUserId(string $value): void
    {
        if ($value !== '' && $this->memberName === '') {
            $this->memberName = (string) User::find((int) $value)?->name;
        }
    }

    #[On('media-selected')]
    public function selectPhoto(int $id, string $target, string $url = '', string $alt = ''): void
    {
        if ($target === 'member-photo') {
            $this->authorize('view', Media::findOrFail($id));
            $this->memberPhotoId = $id;
            $this->dispatch('open-dialog', name: 'member-form');
        }
    }

    public function saveMember(EditorialService $editorial): void
    {
        $member = $this->editingMemberId ? EditorialMember::findOrFail($this->editingMemberId) : null;
        $this->authorize($member ? 'update' : 'create', $member ?? EditorialMember::class);

        $validated = $this->validate([
            'memberGroupId' => ['required', 'integer', Rule::exists('editorial_groups', 'id')],
            'memberName' => ['required', 'string', 'max:100'],
            'memberPosition' => ['required', 'string', 'max:100'],
            'memberUserId' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'memberPhotoId' => ['nullable', 'integer', Rule::exists('media', 'id')],
        ], attributes: [
            'memberGroupId' => 'grup',
            'memberName' => 'nama',
            'memberPosition' => 'jabatan',
            'memberUserId' => 'akun',
            'memberPhotoId' => 'foto',
        ]);

        $data = EditorialMemberData::fromArray([
            'group_id' => $validated['memberGroupId'],
            'name' => $validated['memberName'],
            'position' => $validated['memberPosition'],
            'user_id' => $validated['memberUserId'],
            'photo_id' => $validated['memberPhotoId'],
        ]);

        $member ? $editorial->updateMember($member, $data) : $editorial->createMember($data);

        $this->dispatch('close-dialog', name: 'member-form');
        $this->dispatch('toast', message: 'Anggota tersimpan.', type: 'success');
    }

    public function moveMember(int $id, int $direction, EditorialService $editorial): void
    {
        $member = EditorialMember::findOrFail($id);
        $this->authorize('update', $member);

        $editorial->moveMember($member, $direction);
    }

    public function deleteMember(int $id, EditorialService $editorial): void
    {
        $member = EditorialMember::findOrFail($id);
        $this->authorize('delete', $member);

        $editorial->deleteMember($member);

        $this->dispatch('toast', message: 'Anggota dihapus.', type: 'success');
    }

    /**
     * @return Collection<int, EditorialGroup>
     */
    #[Computed]
    public function groups(): Collection
    {
        return EditorialGroup::query()
            ->with(['members' => fn ($query) => $query->with(['user:id,name', 'photo'])->orderBy('sort_order')->orderBy('id')])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return Collection<int, User>
     */
    #[Computed]
    public function users(): Collection
    {
        return User::query()->orderBy('name')->get(['id', 'name']);
    }

    #[Computed]
    public function memberPhoto(): ?Media
    {
        return $this->memberPhotoId ? Media::find($this->memberPhotoId) : null;
    }

    public function render(): View
    {
        return view('livewire.dashboard.editorial.index');
    }
}

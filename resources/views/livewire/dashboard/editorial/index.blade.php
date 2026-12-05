<div class="grid gap-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Redaksi</h1>
            <p class="text-muted-foreground">Susunan redaksi yang tampil di halaman Redaksi, sesuai urutan di sini.</p>
        </div>
        <x-ui.button wire:click="createGroup">
            <x-ui.icon name="plus" />
            Tambah grup
        </x-ui.button>
    </div>

    @forelse ($this->groups as $group)
        <x-ui.card wire:key="group-{{ $group->id }}">
            <x-ui.card.header>
                <div class="flex items-center justify-between gap-2">
                    <x-ui.card.title>{{ $group->name }}</x-ui.card.title>
                    <div class="flex gap-1">
                        <x-ui.button variant="ghost" size="icon" class="size-8" wire:click="moveGroup({{ $group->id }}, -1)" :disabled="$loop->first" aria-label="Naikkan grup {{ $group->name }}">
                            <x-ui.icon name="arrow-up" />
                        </x-ui.button>
                        <x-ui.button variant="ghost" size="icon" class="size-8" wire:click="moveGroup({{ $group->id }}, 1)" :disabled="$loop->last" aria-label="Turunkan grup {{ $group->name }}">
                            <x-ui.icon name="arrow-down" />
                        </x-ui.button>
                        <x-ui.button variant="ghost" size="icon" class="size-8" wire:click="editGroup({{ $group->id }})" aria-label="Ubah nama grup {{ $group->name }}">
                            <x-ui.icon name="pencil" />
                        </x-ui.button>
                        <x-ui.button variant="ghost" size="icon" class="size-8 text-destructive" wire:click="deleteGroup({{ $group->id }})" wire:confirm="Hapus grup {{ $group->name }} beserta semua anggotanya?" aria-label="Hapus grup {{ $group->name }}">
                            <x-ui.icon name="trash" />
                        </x-ui.button>
                    </div>
                </div>
            </x-ui.card.header>
            <x-ui.card.content class="grid gap-2">
                @foreach ($group->members as $member)
                    <div wire:key="member-{{ $member->id }}" class="flex items-center gap-3 rounded-md border p-2">
                        @if ($member->photo)
                            <img src="{{ $member->photo->variantUrl('square') }}" alt="" class="size-9 shrink-0 rounded-full object-cover">
                        @else
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-muted"><x-ui.icon name="user" class="text-muted-foreground" /></span>
                        @endif
                        <div class="min-w-0 flex-1 text-sm">
                            <p class="truncate font-medium">{{ $member->name }}</p>
                            <p class="truncate text-muted-foreground">{{ $member->position }}@if ($member->user) · akun {{ $member->user->name }}@endif</p>
                        </div>
                        <div class="flex shrink-0 gap-1">
                            <x-ui.button variant="ghost" size="icon" class="size-8" wire:click="moveMember({{ $member->id }}, -1)" :disabled="$loop->first" aria-label="Naikkan {{ $member->name }}">
                                <x-ui.icon name="arrow-up" />
                            </x-ui.button>
                            <x-ui.button variant="ghost" size="icon" class="size-8" wire:click="moveMember({{ $member->id }}, 1)" :disabled="$loop->last" aria-label="Turunkan {{ $member->name }}">
                                <x-ui.icon name="arrow-down" />
                            </x-ui.button>
                            <x-ui.button variant="ghost" size="icon" class="size-8" wire:click="editMember({{ $member->id }})" aria-label="Edit {{ $member->name }}">
                                <x-ui.icon name="pencil" />
                            </x-ui.button>
                            <x-ui.button variant="ghost" size="icon" class="size-8 text-destructive" wire:click="deleteMember({{ $member->id }})" wire:confirm="Hapus {{ $member->name }} dari redaksi?" aria-label="Hapus {{ $member->name }}">
                                <x-ui.icon name="trash" />
                            </x-ui.button>
                        </div>
                    </div>
                @endforeach
                <div>
                    <x-ui.button variant="outline" size="sm" wire:click="createMember({{ $group->id }})">
                        <x-ui.icon name="plus" />
                        Tambah anggota
                    </x-ui.button>
                </div>
            </x-ui.card.content>
        </x-ui.card>
    @empty
        <x-ui.empty-state icon="users-round" title="Belum ada grup redaksi" description="Contoh grup: Redaksi, Bisnis & Administrasi." />
    @endforelse

    <x-ui.dialog name="group-form" :title="$editingGroupId ? 'Ubah nama grup' : 'Tambah grup'">
        <form wire:submit="saveGroup" class="grid gap-4">
            <div class="grid gap-2">
                <x-ui.label for="group-name">Nama grup</x-ui.label>
                <x-ui.input id="group-name" wire:model="groupName" :invalid="$errors->has('groupName')" />
                <x-ui.field-error for="groupName" />
            </div>
            <div class="flex justify-end gap-2">
                <x-ui.button variant="outline" x-on:click="$dispatch('close-dialog', 'group-form')">Batal</x-ui.button>
                <x-ui.button type="submit">Simpan</x-ui.button>
            </div>
        </form>
    </x-ui.dialog>

    <x-ui.dialog name="member-form" :title="$editingMemberId ? 'Edit anggota' : 'Tambah anggota'">
        <form wire:submit="saveMember" class="grid gap-4">
            <div class="grid gap-2">
                <x-ui.label for="member-user">Tautkan ke akun (opsional)</x-ui.label>
                <x-ui.select id="member-user" wire:model.live="memberUserId" :invalid="$errors->has('memberUserId')">
                    <option value="">Tidak ditautkan</option>
                    @foreach ($this->users as $user)
                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                    @endforeach
                </x-ui.select>
                <p class="text-sm text-muted-foreground">Anggota yang tertaut akan mengarah ke halaman penulisnya.</p>
                <x-ui.field-error for="memberUserId" />
            </div>
            <div class="grid gap-2">
                <x-ui.label for="member-name">Nama</x-ui.label>
                <x-ui.input id="member-name" wire:model="memberName" :invalid="$errors->has('memberName')" />
                <x-ui.field-error for="memberName" />
            </div>
            <div class="grid gap-2">
                <x-ui.label for="member-position">Jabatan</x-ui.label>
                <x-ui.input id="member-position" wire:model="memberPosition" placeholder="Pemimpin Redaksi" :invalid="$errors->has('memberPosition')" />
                <x-ui.field-error for="memberPosition" />
            </div>
            <div class="grid gap-2">
                <x-ui.label for="member-group">Grup</x-ui.label>
                <x-ui.select id="member-group" wire:model="memberGroupId" :invalid="$errors->has('memberGroupId')">
                    @foreach ($this->groups as $groupOption)
                        <option value="{{ $groupOption->id }}">{{ $groupOption->name }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.field-error for="memberGroupId" />
            </div>
            <div class="flex items-center gap-3">
                @if ($this->memberPhoto)
                    <img src="{{ $this->memberPhoto->variantUrl('square') }}" alt="" class="size-12 rounded-full object-cover">
                @endif
                <x-ui.button variant="outline" size="sm" x-on:click="$dispatch('close-dialog', 'member-form'); $dispatch('open-media-picker', { target: 'member-photo' })">
                    <x-ui.icon name="image" />
                    {{ $this->memberPhoto ? 'Ganti foto' : 'Pilih foto' }}
                </x-ui.button>
                @if ($this->memberPhoto)
                    <x-ui.button variant="ghost" size="sm" wire:click="$set('memberPhotoId', null)">Hapus foto</x-ui.button>
                @endif
            </div>
            <div class="flex justify-end gap-2">
                <x-ui.button variant="outline" x-on:click="$dispatch('close-dialog', 'member-form')">Batal</x-ui.button>
                <x-ui.button type="submit">Simpan</x-ui.button>
            </div>
        </form>
    </x-ui.dialog>

    <livewire:dashboard.media.picker />
</div>

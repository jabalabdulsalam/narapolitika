<div class="grid gap-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Pengguna</h1>
            <p class="text-muted-foreground">Akun admin dan penulis. Akun nonaktif tidak bisa masuk.</p>
        </div>
        <x-ui.button wire:click="create">
            <x-ui.icon name="plus" />
            Tambah pengguna
        </x-ui.button>
    </div>

    <div class="relative max-w-sm">
        <x-ui.icon name="search" class="absolute top-1/2 left-3 -translate-y-1/2 text-muted-foreground" />
        <x-ui.input type="search" wire:model.live.debounce.400ms="search" placeholder="Cari nama, username, atau email…" class="pl-9" aria-label="Cari pengguna" />
    </div>

    <x-ui.table>
        <thead>
            <tr>
                <th>Nama</th>
                <th>Email</th>
                <th>Peran</th>
                <th>Artikel</th>
                <th>Status</th>
                <th class="w-24"><span class="sr-only">Aksi</span></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($this->users as $user)
                <tr wire:key="user-{{ $user->id }}">
                    <td>
                        <p class="font-medium">{{ $user->name }}</p>
                        <p class="text-xs text-muted-foreground">{{ '@'.$user->username }}{{ $user->position ? ' · '.$user->position : '' }}</p>
                    </td>
                    <td class="text-muted-foreground">{{ $user->email }}</td>
                    <td><x-ui.badge :variant="$user->isAdmin() ? 'default' : 'outline'">{{ $user->role->label() }}</x-ui.badge></td>
                    <td>{{ $user->articles_count }}</td>
                    <td><x-ui.badge :variant="$user->is_active ? 'success' : 'secondary'">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.badge></td>
                    <td>
                        <div class="flex justify-end gap-1">
                            <x-ui.button variant="ghost" size="icon" class="size-8" wire:click="edit({{ $user->id }})" aria-label="Edit {{ $user->name }}">
                                <x-ui.icon name="pencil" />
                            </x-ui.button>
                            @can('delete', $user)
                                <x-ui.button variant="ghost" size="icon" class="size-8 text-destructive" wire:click="delete({{ $user->id }})" wire:confirm="Hapus akun {{ $user->name }}?" aria-label="Hapus {{ $user->name }}">
                                    <x-ui.icon name="trash" />
                                </x-ui.button>
                            @endcan
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </x-ui.table>

    {{ $this->users->links('components.ui.pagination') }}

    <x-ui.dialog name="user-form" :title="$editingId ? 'Edit pengguna' : 'Tambah pengguna'">
        <form wire:submit="save" class="grid gap-4">
            <div class="grid gap-2">
                <x-ui.label for="user-name">Nama</x-ui.label>
                <x-ui.input id="user-name" wire:model="name" :invalid="$errors->has('name')" />
                <x-ui.field-error for="name" />
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div class="grid gap-2">
                    <x-ui.label for="user-username">Username</x-ui.label>
                    <x-ui.input id="user-username" wire:model="username" :invalid="$errors->has('username')" />
                    <x-ui.field-error for="username" />
                </div>
                <div class="grid gap-2">
                    <x-ui.label for="user-role">Peran</x-ui.label>
                    <x-ui.select id="user-role" wire:model="role" :invalid="$errors->has('role')">
                        @foreach ($roles as $roleOption)
                            <option value="{{ $roleOption->value }}">{{ $roleOption->label() }}</option>
                        @endforeach
                    </x-ui.select>
                </div>
            </div>
            <x-ui.field-error for="role" />
            <div class="grid gap-2">
                <x-ui.label for="user-email">Email</x-ui.label>
                <x-ui.input id="user-email" type="email" wire:model="email" :invalid="$errors->has('email')" />
                <x-ui.field-error for="email" />
            </div>
            <div class="grid gap-2">
                <x-ui.label for="user-position">Jabatan</x-ui.label>
                <x-ui.input id="user-position" wire:model="position" placeholder="Wartawan" :invalid="$errors->has('position')" />
                <x-ui.field-error for="position" />
            </div>
            <div class="grid gap-2">
                <x-ui.label for="user-password">{{ $editingId ? 'Atur ulang kata sandi' : 'Kata sandi' }}</x-ui.label>
                <x-ui.input id="user-password" type="password" wire:model="password" autocomplete="new-password" :placeholder="$editingId ? 'Kosongkan jika tidak diubah' : null" :invalid="$errors->has('password')" />
                <x-ui.field-error for="password" />
            </div>
            <x-ui.label>
                <x-ui.switch wire:model="isActive" />
                Aktif
            </x-ui.label>
            <div class="flex justify-end gap-2">
                <x-ui.button variant="outline" x-on:click="$dispatch('close-dialog', 'user-form')">Batal</x-ui.button>
                <x-ui.button type="submit">Simpan</x-ui.button>
            </div>
        </form>
    </x-ui.dialog>
</div>

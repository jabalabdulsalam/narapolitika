<div class="grid grid-cols-1 gap-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Tag</h1>
            <p class="text-muted-foreground">Penulis juga bisa membuat tag baru saat menulis artikel.</p>
        </div>
        <x-ui.button wire:click="create">
            <x-ui.icon name="plus" />
            Tambah tag
        </x-ui.button>
    </div>

    <div class="relative max-w-sm">
        <x-ui.icon name="search" class="absolute top-1/2 left-3 -translate-y-1/2 text-muted-foreground" />
        <x-ui.input type="search" wire:model.live.debounce.400ms="search" placeholder="Cari tag…" class="pl-9" aria-label="Cari tag" />
    </div>

    @if ($this->tags->isEmpty())
        <x-ui.empty-state icon="tag" title="Tidak ada tag" />
    @else
        <x-ui.table>
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Slug</th>
                    <th>Artikel</th>
                    <th class="w-24"><span class="sr-only">Aksi</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($this->tags as $tag)
                    <tr wire:key="tag-{{ $tag->id }}">
                        <td class="font-medium">{{ $tag->name }}</td>
                        <td class="text-muted-foreground">{{ $tag->slug }}</td>
                        <td>{{ $tag->articles_count }}</td>
                        <td>
                            <div class="flex justify-end gap-1">
                                <x-ui.button variant="ghost" size="icon" class="size-8" wire:click="edit({{ $tag->id }})" aria-label="Edit {{ $tag->name }}">
                                    <x-ui.icon name="pencil" />
                                </x-ui.button>
                                <x-ui.button variant="ghost" size="icon" class="size-8 text-destructive" wire:click="delete({{ $tag->id }})" wire:confirm="Hapus tag {{ $tag->name }}? Tag akan dilepas dari semua artikel." aria-label="Hapus {{ $tag->name }}">
                                    <x-ui.icon name="trash" />
                                </x-ui.button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </x-ui.table>

        {{ $this->tags->links('components.ui.pagination') }}
    @endif

    <x-ui.dialog name="tag-form" :title="$editingId ? 'Edit tag' : 'Tambah tag'">
        <form wire:submit="save" class="grid gap-4">
            <div class="grid gap-2">
                <x-ui.label for="tag-name">Nama</x-ui.label>
                <x-ui.input id="tag-name" wire:model="name" :invalid="$errors->has('name')" />
                <x-ui.field-error for="name" />
            </div>
            <div class="grid gap-2">
                <x-ui.label for="tag-slug">Slug</x-ui.label>
                <x-ui.input id="tag-slug" wire:model="slug" placeholder="Otomatis dari nama" :invalid="$errors->has('slug')" />
                <x-ui.field-error for="slug" />
            </div>
            <div class="flex justify-end gap-2">
                <x-ui.button variant="outline" x-on:click="$dispatch('close-dialog', 'tag-form')">Batal</x-ui.button>
                <x-ui.button type="submit">Simpan</x-ui.button>
            </div>
        </form>
    </x-ui.dialog>
</div>

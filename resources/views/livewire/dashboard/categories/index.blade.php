<div class="grid gap-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Kategori</h1>
            <p class="text-muted-foreground">Urutan di sini dipakai pada navigasi situs.</p>
        </div>
        <x-ui.button wire:click="create">
            <x-ui.icon name="plus" />
            Tambah kategori
        </x-ui.button>
    </div>

    @if ($this->tree->isEmpty())
        <x-ui.empty-state icon="folder" title="Belum ada kategori" />
    @else
        <x-ui.table>
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Slug</th>
                    <th>Artikel</th>
                    <th>Status</th>
                    <th class="w-40"><span class="sr-only">Aksi</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($this->tree as $parent)
                    @foreach ([$parent, ...$parent->children] as $category)
                        @php($siblings = $category->parent_id ? $parent->children : $this->tree)
                        <tr wire:key="category-{{ $category->id }}">
                            <td>
                                <span @class(['flex items-center gap-2', 'pl-6 text-muted-foreground' => $category->parent_id])>
                                    @if ($category->parent_id)
                                        <x-ui.icon name="corner-down-right" />
                                    @endif
                                    @if ($category->color)
                                        <span class="size-3 shrink-0 rounded-full" style="background-color: {{ $category->color }}"></span>
                                    @endif
                                    <span class="font-medium text-foreground">{{ $category->name }}</span>
                                </span>
                            </td>
                            <td class="text-muted-foreground">{{ $category->slug }}</td>
                            <td>{{ $category->articles_count }}</td>
                            <td>
                                <x-ui.badge :variant="$category->is_active ? 'success' : 'secondary'">{{ $category->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.badge>
                                @if ($category->is_open_to_contributors)
                                    <x-ui.badge variant="outline">Kontributor</x-ui.badge>
                                @endif
                            </td>
                            <td>
                                <div class="flex justify-end gap-1">
                                    <x-ui.button variant="ghost" size="icon" class="size-8" wire:click="move({{ $category->id }}, -1)" :disabled="$siblings->first()->is($category)" aria-label="Naikkan {{ $category->name }}">
                                        <x-ui.icon name="arrow-up" />
                                    </x-ui.button>
                                    <x-ui.button variant="ghost" size="icon" class="size-8" wire:click="move({{ $category->id }}, 1)" :disabled="$siblings->last()->is($category)" aria-label="Turunkan {{ $category->name }}">
                                        <x-ui.icon name="arrow-down" />
                                    </x-ui.button>
                                    <x-ui.button variant="ghost" size="icon" class="size-8" wire:click="edit({{ $category->id }})" aria-label="Edit {{ $category->name }}">
                                        <x-ui.icon name="pencil" />
                                    </x-ui.button>
                                    <x-ui.button variant="ghost" size="icon" class="size-8 text-destructive" wire:click="delete({{ $category->id }})" wire:confirm="Hapus kategori {{ $category->name }}?" aria-label="Hapus {{ $category->name }}">
                                        <x-ui.icon name="trash" />
                                    </x-ui.button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </x-ui.table>
    @endif

    <x-ui.dialog name="category-form" :title="$editingId ? 'Edit kategori' : 'Tambah kategori'">
        <form wire:submit="save" class="grid gap-4">
            <div class="grid gap-2">
                <x-ui.label for="category-name">Nama</x-ui.label>
                <x-ui.input id="category-name" wire:model="name" :invalid="$errors->has('name')" />
                <x-ui.field-error for="name" />
            </div>
            <div class="grid gap-2">
                <x-ui.label for="category-slug">Slug</x-ui.label>
                <x-ui.input id="category-slug" wire:model="slug" placeholder="Otomatis dari nama" :invalid="$errors->has('slug')" />
                <x-ui.field-error for="slug" />
            </div>
            <div class="grid gap-2">
                <x-ui.label for="category-parent">Induk</x-ui.label>
                <x-ui.select id="category-parent" wire:model="parentId" :invalid="$errors->has('parentId')">
                    <option value="">Tanpa induk</option>
                    @foreach ($this->tree as $option)
                        @if ($option->id !== $editingId)
                            <option value="{{ $option->id }}">{{ $option->name }}</option>
                        @endif
                    @endforeach
                </x-ui.select>
                <x-ui.field-error for="parentId" />
            </div>
            <div class="grid gap-2">
                <x-ui.label for="category-description">Deskripsi</x-ui.label>
                <x-ui.textarea id="category-description" wire:model="description" rows="3" :invalid="$errors->has('description')" />
                <x-ui.field-error for="description" />
            </div>
            <div class="grid gap-2">
                <x-ui.label for="category-color">Warna</x-ui.label>
                <div class="flex gap-2">
                    <input type="color" x-bind:value="$wire.color || '#000000'" x-on:input="$wire.color = $event.target.value" class="h-9 w-12 cursor-pointer rounded-md border bg-transparent p-1" aria-label="Pilih warna">
                    <x-ui.input id="category-color" wire:model="color" placeholder="#c0392b" :invalid="$errors->has('color')" />
                </div>
                <x-ui.field-error for="color" />
            </div>
            <x-ui.label>
                <x-ui.switch wire:model="isActive" />
                Aktif
            </x-ui.label>
            <x-ui.label>
                <x-ui.switch wire:model="isOpenToContributors" />
                Terbuka untuk kontributor
            </x-ui.label>
            <div class="flex justify-end gap-2">
                <x-ui.button variant="outline" x-on:click="$dispatch('close-dialog', 'category-form')">Batal</x-ui.button>
                <x-ui.button type="submit">Simpan</x-ui.button>
            </div>
        </form>
    </x-ui.dialog>
</div>

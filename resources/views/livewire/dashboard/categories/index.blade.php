<div class="grid grid-cols-1 gap-6">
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
        <div wire:sort="move" class="grid grid-cols-1 gap-2">
            @foreach ($this->tree as $parent)
                <div wire:key="category-{{ $parent->id }}" wire:sort:item="{{ $parent->id }}" class="grid grid-cols-1 gap-2">
                    <x-dashboard.category-row :category="$parent" :index="$loop->index" :count="$loop->count" />
                    @if ($parent->children->isNotEmpty())
                        <div wire:sort="move" class="ml-8 grid grid-cols-1 gap-2">
                            @foreach ($parent->children as $child)
                                <div wire:key="category-{{ $child->id }}" wire:sort:item="{{ $child->id }}">
                                    <x-dashboard.category-row :category="$child" :index="$loop->index" :count="$loop->count" />
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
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

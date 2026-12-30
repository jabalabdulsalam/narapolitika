<div class="grid grid-cols-1 gap-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Tata Letak Beranda</h1>
            <p class="text-muted-foreground">Section kategori yang tampil di beranda setelah slider, Berita Terkini, Trending, dan Kabar Terkini.</p>
        </div>
        <x-ui.button wire:click="create">
            <x-ui.icon name="plus" />
            Tambah section
        </x-ui.button>
    </div>

    @if ($this->sections->isEmpty())
        <x-ui.empty-state icon="house" title="Belum ada section" />
    @else
        <x-ui.table>
            <thead>
                <tr>
                    <th class="w-10"><span class="sr-only">Urutan</span></th>
                    <th>Judul</th>
                    <th>Kategori</th>
                    <th>Tata letak</th>
                    <th>Jumlah</th>
                    <th class="w-40"><span class="sr-only">Aksi</span></th>
                </tr>
            </thead>
            <tbody wire:sort="move">
                @foreach ($this->sections as $section)
                    <tr wire:key="section-{{ $section->id }}" wire:sort:item="{{ $section->id }}">
                        <td class="w-10 !pr-0"><x-dashboard.sort-handle /></td>
                        <td class="font-medium">
                            {{ $section->title }}
                            @unless ($section->is_active)
                                <x-ui.badge variant="secondary" class="ml-1">Nonaktif</x-ui.badge>
                            @endunless
                        </td>
                        <td class="text-muted-foreground">{{ $section->category?->name }}</td>
                        <td>{{ $section->layout->label() }}</td>
                        <td>{{ $section->item_limit }}</td>
                        <td>
                            <div class="flex justify-end gap-1">
                                <x-dashboard.sort-buttons :id="$section->id" :index="$loop->index" :count="$loop->count" :label="$section->title" />
                                <x-ui.button variant="ghost" size="icon" class="size-8" wire:click="edit({{ $section->id }})" aria-label="Edit {{ $section->title }}">
                                    <x-ui.icon name="pencil" />
                                </x-ui.button>
                                <x-ui.button variant="ghost" size="icon" class="size-8 text-destructive" wire:click="delete({{ $section->id }})" wire:confirm="Hapus section {{ $section->title }}?" aria-label="Hapus {{ $section->title }}">
                                    <x-ui.icon name="trash" />
                                </x-ui.button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </x-ui.table>
    @endif

    <x-ui.dialog name="section-form" :title="$editingId ? 'Edit section' : 'Tambah section'">
        <form wire:submit="save" class="grid gap-4">
            <div class="grid gap-2">
                <x-ui.label for="section-category">Kategori</x-ui.label>
                <x-ui.select id="section-category" wire:model.live="categoryId" :invalid="$errors->has('categoryId')">
                    <option value="">Pilih kategori</option>
                    @foreach ($this->categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.field-error for="categoryId" />
            </div>
            <div class="grid gap-2">
                <x-ui.label for="section-title">Judul</x-ui.label>
                <x-ui.input id="section-title" wire:model="title" :invalid="$errors->has('title')" />
                <x-ui.field-error for="title" />
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div class="grid gap-2">
                    <x-ui.label for="section-layout">Tata letak</x-ui.label>
                    <x-ui.select id="section-layout" wire:model="layout" :invalid="$errors->has('layout')">
                        @foreach ($layouts as $layoutOption)
                            <option value="{{ $layoutOption->value }}">{{ $layoutOption->label() }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.field-error for="layout" />
                </div>
                <div class="grid gap-2">
                    <x-ui.label for="section-limit">Jumlah artikel</x-ui.label>
                    <x-ui.input id="section-limit" type="number" min="1" max="20" wire:model="itemLimit" :invalid="$errors->has('itemLimit')" />
                    <x-ui.field-error for="itemLimit" />
                </div>
            </div>
            <x-ui.label>
                <x-ui.switch wire:model="isActive" />
                Aktif
            </x-ui.label>
            <div class="flex justify-end gap-2">
                <x-ui.button variant="outline" x-on:click="$dispatch('close-dialog', 'section-form')">Batal</x-ui.button>
                <x-ui.button type="submit">Simpan</x-ui.button>
            </div>
        </form>
    </x-ui.dialog>
</div>

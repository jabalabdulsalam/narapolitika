<div class="grid grid-cols-1 gap-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Menu</h1>
            <p class="text-muted-foreground">Tautan di topbar, navigasi, dan footer situs.</p>
        </div>
        <x-ui.button wire:click="create">
            <x-ui.icon name="plus" />
            Tambah menu
        </x-ui.button>
    </div>

    <div role="tablist" aria-label="Lokasi menu" class="inline-flex w-fit flex-wrap gap-1 rounded-lg bg-muted p-1">
        @foreach ($locations as $locationOption)
            <button
                type="button"
                role="tab"
                wire:click="$set('location', '{{ $locationOption->value }}')"
                aria-selected="{{ $location === $locationOption->value ? 'true' : 'false' }}"
                @class([
                    'rounded-md px-3 py-1 text-sm font-medium outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50',
                    'bg-background shadow-sm' => $location === $locationOption->value,
                    'text-muted-foreground hover:text-foreground' => $location !== $locationOption->value,
                ])
            >{{ isset($footerTitles[$locationOption->value]) ? 'Footer: '.$footerTitles[$locationOption->value] : $locationOption->label() }}</button>
        @endforeach
    </div>

    @if ($this->items->isEmpty())
        <x-ui.empty-state icon="menu" title="Belum ada menu di lokasi ini" />
    @else
        <div wire:sort="move" class="grid grid-cols-1 gap-2">
            @foreach ($this->items as $item)
                <div wire:key="menu-{{ $item->id }}" wire:sort:item="{{ $item->id }}" class="grid grid-cols-1 gap-2">
                    <x-dashboard.menu-row :menu="$item" :index="$loop->index" :count="$loop->count" />
                    @if ($item->children->isNotEmpty())
                        <div wire:sort="move" class="ml-8 grid grid-cols-1 gap-2">
                            @foreach ($item->children as $child)
                                <div wire:key="menu-{{ $child->id }}" wire:sort:item="{{ $child->id }}">
                                    <x-dashboard.menu-row :menu="$child" :index="$loop->index" :count="$loop->count" />
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    <x-ui.dialog name="menu-form" :title="$editingId ? 'Edit menu' : 'Tambah menu'">
        <form wire:submit="save" class="grid gap-4">
            <div class="grid gap-2">
                <x-ui.label for="menu-label">Label</x-ui.label>
                <x-ui.input id="menu-label" wire:model="label" :invalid="$errors->has('label')" />
                <x-ui.field-error for="label" />
            </div>
            <div class="grid gap-2">
                <x-ui.label for="menu-type">Tautan ke</x-ui.label>
                <x-ui.select id="menu-type" wire:model.live="linkType">
                    <option value="category">Kategori</option>
                    <option value="page">Halaman</option>
                    <option value="url">Alamat (URL)</option>
                </x-ui.select>
            </div>
            @if ($linkType === 'category')
                <div class="grid gap-2">
                    <x-ui.label for="menu-category">Kategori</x-ui.label>
                    <x-ui.select id="menu-category" wire:model="categoryId" :invalid="$errors->has('categoryId')">
                        <option value="">Pilih kategori</option>
                        @foreach ($this->categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.field-error for="categoryId" />
                </div>
            @elseif ($linkType === 'page')
                <div class="grid gap-2">
                    <x-ui.label for="menu-page">Halaman</x-ui.label>
                    <x-ui.select id="menu-page" wire:model="pageId" :invalid="$errors->has('pageId')">
                        <option value="">Pilih halaman</option>
                        @foreach ($this->pages as $page)
                            <option value="{{ $page->id }}">{{ $page->title }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.field-error for="pageId" />
                </div>
            @else
                <div class="grid gap-2">
                    <x-ui.label for="menu-url">Alamat</x-ui.label>
                    <x-ui.input id="menu-url" wire:model="url" placeholder="https://… atau /news" :invalid="$errors->has('url')" />
                    <x-ui.field-error for="url" />
                </div>
            @endif
            <div class="grid gap-2">
                <x-ui.label for="menu-parent">Induk</x-ui.label>
                <x-ui.select id="menu-parent" wire:model="parentId" :invalid="$errors->has('parentId')">
                    <option value="">Tanpa induk</option>
                    @foreach ($this->items as $parentOption)
                        @if ($parentOption->id !== $editingId)
                            <option value="{{ $parentOption->id }}">{{ $parentOption->label }}</option>
                        @endif
                    @endforeach
                </x-ui.select>
                <x-ui.field-error for="parentId" />
            </div>
            <div class="flex justify-end gap-2">
                <x-ui.button variant="outline" x-on:click="$dispatch('close-dialog', 'menu-form')">Batal</x-ui.button>
                <x-ui.button type="submit">Simpan</x-ui.button>
            </div>
        </form>
    </x-ui.dialog>
</div>

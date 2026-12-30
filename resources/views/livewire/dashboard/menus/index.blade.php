<div class="grid gap-6">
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
        <div class="grid gap-2">
            @foreach ($this->items as $item)
                @foreach ([$item, ...$item->children] as $menu)
                    @php($siblings = $menu->parent_id ? $item->children : $this->items)
                    <div wire:key="menu-{{ $menu->id }}" @class(['flex items-center gap-3 rounded-md border bg-card p-2 text-sm', 'ml-8' => $menu->parent_id])>
                        @if ($menu->parent_id)
                            <x-ui.icon name="corner-down-right" class="text-muted-foreground" />
                        @endif
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-medium">{{ $menu->label }}</p>
                            <p class="truncate text-muted-foreground">
                                @if ($menu->category)
                                    Kategori: {{ $menu->category->name }}
                                @elseif ($menu->page)
                                    Halaman: {{ $menu->page->title }}
                                @else
                                    {{ $menu->url }}
                                @endif
                            </p>
                        </div>
                        <div class="flex shrink-0 gap-1">
                            <x-ui.button variant="ghost" size="icon" class="size-8" wire:click="move({{ $menu->id }}, -1)" :disabled="$siblings->first()->is($menu)" aria-label="Naikkan {{ $menu->label }}">
                                <x-ui.icon name="arrow-up" />
                            </x-ui.button>
                            <x-ui.button variant="ghost" size="icon" class="size-8" wire:click="move({{ $menu->id }}, 1)" :disabled="$siblings->last()->is($menu)" aria-label="Turunkan {{ $menu->label }}">
                                <x-ui.icon name="arrow-down" />
                            </x-ui.button>
                            <x-ui.button variant="ghost" size="icon" class="size-8" wire:click="edit({{ $menu->id }})" aria-label="Edit {{ $menu->label }}">
                                <x-ui.icon name="pencil" />
                            </x-ui.button>
                            <x-ui.button variant="ghost" size="icon" class="size-8 text-destructive" wire:click="delete({{ $menu->id }})" wire:confirm="Hapus menu {{ $menu->label }}{{ $menu->parent_id ? '' : ' beserta sub-menunya' }}?" aria-label="Hapus {{ $menu->label }}">
                                <x-ui.icon name="trash" />
                            </x-ui.button>
                        </div>
                    </div>
                @endforeach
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

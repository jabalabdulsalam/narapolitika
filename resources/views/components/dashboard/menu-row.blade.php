@props(['menu', 'index', 'count'])

<div class="flex items-center gap-3 rounded-md border bg-card p-2 text-sm">
    <x-dashboard.sort-handle />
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
        <x-dashboard.sort-buttons :id="$menu->id" :index="$index" :count="$count" :label="$menu->label" />
        <x-ui.button variant="ghost" size="icon" class="size-8" wire:click="edit({{ $menu->id }})" aria-label="Edit {{ $menu->label }}">
            <x-ui.icon name="pencil" />
        </x-ui.button>
        <x-ui.button variant="ghost" size="icon" class="size-8 text-destructive" wire:click="delete({{ $menu->id }})" wire:confirm="Hapus menu {{ $menu->label }}{{ $menu->parent_id ? '' : ' beserta sub-menunya' }}?" aria-label="Hapus {{ $menu->label }}">
            <x-ui.icon name="trash" />
        </x-ui.button>
    </div>
</div>

@props(['category', 'index', 'count'])

<div class="flex items-center gap-3 rounded-md border bg-card p-2 text-sm">
    <x-dashboard.sort-handle />
    @if ($category->color)
        <span class="size-3 shrink-0 rounded-full" style="background-color: {{ $category->color }}"></span>
    @endif
    <div class="min-w-0 flex-1">
        <p class="flex flex-wrap items-center gap-1.5 font-medium">
            {{ $category->name }}
            @unless ($category->is_active)
                <x-ui.badge variant="secondary">Nonaktif</x-ui.badge>
            @endunless
            @if ($category->is_open_to_contributors)
                <x-ui.badge variant="outline">Kontributor</x-ui.badge>
            @endif
        </p>
        <p class="truncate text-muted-foreground">/{{ $category->slug }} · {{ $category->articles_count }} artikel</p>
    </div>
    <div class="flex shrink-0 gap-1">
        <x-dashboard.sort-buttons :id="$category->id" :index="$index" :count="$count" :label="$category->name" />
        <x-ui.button variant="ghost" size="icon" class="size-8" wire:click="edit({{ $category->id }})" aria-label="Edit {{ $category->name }}">
            <x-ui.icon name="pencil" />
        </x-ui.button>
        <x-ui.button variant="ghost" size="icon" class="size-8 text-destructive" wire:click="delete({{ $category->id }})" wire:confirm="Hapus kategori {{ $category->name }}?" aria-label="Hapus {{ $category->name }}">
            <x-ui.icon name="trash" />
        </x-ui.button>
    </div>
</div>

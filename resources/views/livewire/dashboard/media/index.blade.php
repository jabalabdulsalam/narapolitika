<div class="grid grid-cols-1 gap-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Media</h1>
            <p class="text-muted-foreground">JPG, PNG, atau WebP, maksimal 4 MB per gambar.</p>
        </div>
        <x-ui.label class="inline-flex h-9 cursor-pointer items-center gap-2 rounded-md bg-primary px-4 text-primary-foreground shadow-xs hover:bg-primary/90 focus-within:ring-[3px] focus-within:ring-ring/50">
            <x-ui.icon name="upload" wire:loading.remove wire:target="uploads" />
            <x-ui.icon name="loader" class="animate-spin" wire:loading wire:target="uploads" />
            Unggah gambar
            <input type="file" wire:model="uploads" multiple accept="image/jpeg,image/png,image/webp" class="sr-only">
        </x-ui.label>
    </div>

    <x-ui.field-error for="uploads" />
    <x-ui.field-error for="uploads.*" />

    <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
        <div class="relative min-w-56 flex-1 sm:max-w-sm">
            <x-ui.icon name="search" class="absolute top-1/2 left-3 -translate-y-1/2 text-muted-foreground" />
            <x-ui.input type="search" wire:model.live.debounce.400ms="search" placeholder="Cari teks alternatif atau kredit…" class="pl-9" aria-label="Cari media" />
        </div>
        <x-ui.label class="inline-flex items-center gap-2 font-normal">
            <x-ui.checkbox wire:model.live="missingAlt" />
            Hanya yang tanpa teks alternatif
        </x-ui.label>
    </div>

    @if ($this->items->isEmpty())
        @if ($search !== '' || $missingAlt)
            <x-ui.empty-state icon="image" title="Tidak ada media yang cocok" description="Coba kata kunci lain atau matikan filter." />
        @else
            <x-ui.empty-state icon="image" title="Belum ada media" description="Gambar yang Anda unggah akan tampil di sini." />
        @endif
    @else
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-5">
            @foreach ($this->items as $media)
                <div wire:key="media-{{ $media->id }}" class="group rounded-lg border bg-card">
                    <img src="{{ $media->variantUrl('square') }}" alt="{{ $media->alt }}" loading="lazy" class="aspect-square w-full rounded-t-lg object-cover">
                    <div class="flex items-start justify-between gap-2 p-2">
                        <div class="min-w-0 text-xs">
                            @if ($media->alt)
                                <p class="line-clamp-2 font-medium" title="{{ $media->alt }}">{{ $media->alt }}</p>
                            @else
                                <p class="flex items-center gap-1 font-medium text-destructive"><x-ui.icon name="circle-alert" class="size-3.5" /> Tanpa teks alternatif</p>
                            @endif
                            <p class="truncate text-muted-foreground">{{ $media->width }}×{{ $media->height }} · {{ Number::fileSize($media->size) }}</p>
                            @if (auth()->user()->isEditorialStaff())
                                <p class="truncate text-muted-foreground">{{ $media->user?->name }}</p>
                            @endif
                        </div>
                        <x-ui.dropdown width="w-40">
                            <x-slot:trigger>
                                <x-ui.button variant="ghost" size="icon" class="size-7" aria-label="Aksi media">
                                    <x-ui.icon name="ellipsis" />
                                </x-ui.button>
                            </x-slot:trigger>
                            <x-ui.dropdown.item :href="$media->url()" target="_blank">
                                <x-ui.icon name="external-link" /> Buka
                            </x-ui.dropdown.item>
                            <x-ui.dropdown.item wire:click="edit({{ $media->id }})">
                                <x-ui.icon name="pencil" /> Edit detail
                            </x-ui.dropdown.item>
                            <x-ui.dropdown.separator />
                            <x-ui.dropdown.item variant="destructive" wire:click="delete({{ $media->id }})" wire:confirm="Hapus gambar ini? Artikel yang memakainya akan kehilangan gambar.">
                                <x-ui.icon name="trash" /> Hapus
                            </x-ui.dropdown.item>
                        </x-ui.dropdown>
                    </div>
                </div>
            @endforeach
        </div>

        {{ $this->items->links('components.ui.pagination') }}
    @endif

    <x-ui.dialog name="edit-media" title="Detail media">
        <form wire:submit="update" class="grid gap-4">
            <div class="grid gap-2">
                <x-ui.label for="media-alt">Teks alternatif</x-ui.label>
                <x-ui.input id="media-alt" wire:model="alt" :invalid="$errors->has('alt')" />
                <x-ui.field-error for="alt" />
            </div>
            <div class="grid gap-2">
                <x-ui.label for="media-credit">Kredit</x-ui.label>
                <x-ui.input id="media-credit" wire:model="credit" placeholder="Foto: …" :invalid="$errors->has('credit')" />
                <x-ui.field-error for="credit" />
            </div>
            <div class="flex justify-end gap-2">
                <x-ui.button variant="outline" x-on:click="$dispatch('close-dialog', 'edit-media')">Batal</x-ui.button>
                <x-ui.button type="submit">Simpan</x-ui.button>
            </div>
        </form>
    </x-ui.dialog>
</div>

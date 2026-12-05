<div>
    <x-ui.dialog name="media-picker" title="Pilih gambar" description="Pilih dari pustaka media atau unggah gambar baru (JPG, PNG, WebP, maks. 4 MB)." class="max-w-3xl">
        <div class="grid gap-4">
            <div>
                <x-ui.label class="inline-flex h-9 cursor-pointer items-center gap-2 rounded-md border bg-background px-4 shadow-xs hover:bg-accent focus-within:ring-[3px] focus-within:ring-ring/50">
                    <x-ui.icon name="upload" />
                    <span wire:loading.remove wire:target="upload">Unggah gambar</span>
                    <span wire:loading wire:target="upload">Mengunggah…</span>
                    <input type="file" wire:model="upload" accept="image/jpeg,image/png,image/webp" class="sr-only">
                </x-ui.label>
                <x-ui.field-error for="upload" class="mt-2" />
            </div>

            @if ($this->items->isEmpty())
                <x-ui.empty-state icon="image" title="Pustaka media kosong" description="Unggah gambar pertama Anda." />
            @else
                <div class="grid max-h-[50vh] grid-cols-3 gap-2 overflow-y-auto sm:grid-cols-4 md:grid-cols-6">
                    @foreach ($this->items as $media)
                        <button
                            type="button"
                            wire:key="picker-media-{{ $media->id }}"
                            wire:click="select({{ $media->id }})"
                            class="overflow-hidden rounded-md border outline-none hover:ring-2 hover:ring-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                            aria-label="Pilih {{ $media->alt ?: 'gambar '.$media->id }}"
                        >
                            <img src="{{ $media->variantUrl('square') }}" alt="" loading="lazy" class="aspect-square w-full object-cover">
                        </button>
                    @endforeach
                </div>
                {{ $this->items->links('components.ui.pagination') }}
            @endif
        </div>
    </x-ui.dialog>
</div>

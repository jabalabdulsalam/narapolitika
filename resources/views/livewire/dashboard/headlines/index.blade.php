<div class="grid grid-cols-1 gap-6">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight">Headline</h1>
        <p class="text-muted-foreground">Artikel di slider beranda, maksimal {{ $max }}. Jika kosong, beranda memakai artikel terbaru.</p>
    </div>

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-2">
        <section class="grid grid-cols-1 gap-3" aria-labelledby="current-heading">
            <h2 id="current-heading" class="font-medium">Slider saat ini ({{ $this->headlines->count() }}/{{ $max }})</h2>
            @if ($this->headlines->isEmpty())
                <x-ui.empty-state icon="star" title="Belum ada headline" description="Pilih artikel terbit di sebelah kanan." />
            @endif
            <div wire:sort="move" class="grid grid-cols-1 gap-3">
            @foreach ($this->headlines as $headline)
                <div wire:key="headline-{{ $headline->id }}" wire:sort:item="{{ $headline->id }}" class="flex items-center gap-3 rounded-lg border bg-card p-2">
                    <x-dashboard.sort-handle />
                    <span class="flex size-7 shrink-0 items-center justify-center rounded-md bg-muted text-sm font-medium">{{ $loop->iteration }}</span>
                    @if ($headline->featuredMedia)
                        <img src="{{ $headline->featuredMedia->variantUrl('square') }}" alt="" class="size-12 shrink-0 rounded-md object-cover">
                    @endif
                    <div class="min-w-0 flex-1">
                        <p class="line-clamp-2 text-sm font-medium">{{ $headline->title }}</p>
                        <p class="text-xs text-muted-foreground">{{ $headline->category?->name }}</p>
                    </div>
                    <div class="flex shrink-0 gap-1">
                        <x-dashboard.sort-buttons :id="$headline->id" :index="$loop->index" :count="$loop->count" :label="$headline->title" />
                        <x-ui.button variant="ghost" size="icon" class="size-8 text-destructive" wire:click="remove({{ $headline->id }})" aria-label="Lepas {{ $headline->title }} dari headline">
                            <x-ui.icon name="x" />
                        </x-ui.button>
                    </div>
                </div>
            @endforeach
            </div>
        </section>

        <section class="grid grid-cols-1 gap-3" aria-labelledby="candidates-heading">
            <h2 id="candidates-heading" class="font-medium">Artikel terbit</h2>
            @if ($this->headlines->count() >= $max)
                <p class="rounded-md border border-dashed px-3 py-2 text-sm text-muted-foreground">Slider sudah penuh. Lepas satu headline di sebelah kiri untuk menambah yang baru.</p>
            @endif
            <div class="relative">
                <x-ui.icon name="search" class="absolute top-1/2 left-3 -translate-y-1/2 text-muted-foreground" />
                <x-ui.input type="search" wire:model.live.debounce.400ms="search" placeholder="Cari judul…" class="pl-9" aria-label="Cari artikel terbit" />
            </div>
            @forelse ($this->candidates as $candidate)
                <div wire:key="candidate-{{ $candidate->id }}" class="flex items-center gap-3 rounded-lg border p-2">
                    <div class="min-w-0 flex-1">
                        <p class="line-clamp-2 text-sm font-medium">{{ $candidate->title }}</p>
                        <p class="text-xs text-muted-foreground">{{ $candidate->category?->name }} · {{ $candidate->published_at->translatedFormat('d M Y, H:i') }}</p>
                    </div>
                    <x-ui.button variant="outline" size="sm" wire:click="add({{ $candidate->id }})" :disabled="$this->headlines->count() >= $max">
                        <x-ui.icon name="plus" />
                        Tambah
                    </x-ui.button>
                </div>
            @empty
                <p class="text-sm text-muted-foreground">Tidak ada artikel terbit yang cocok.</p>
            @endforelse
        </section>
    </div>
</div>

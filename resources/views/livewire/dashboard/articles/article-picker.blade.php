<div>
    <x-ui.dialog name="article-picker" :title="match ($target) { 'read-also' => 'Sisipkan Baca Juga', 'magazine' => 'Tambah artikel ke edisi', default => 'Tautkan berita' }" description="Cari berita yang sudah terbit berdasarkan judul." class="max-w-xl">
        <div class="grid gap-4">
            <div class="relative">
                <x-ui.icon name="search" class="absolute top-1/2 left-3 -translate-y-1/2 text-muted-foreground" />
                <x-ui.input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari judul berita…" class="pl-9" aria-label="Cari judul berita" />
            </div>

            @if ($this->results->isEmpty())
                <x-ui.empty-state icon="newspaper" title="Berita tidak ditemukan" description="Coba kata kunci lain." />
            @else
                <ul class="grid max-h-[50vh] gap-1 overflow-y-auto">
                    @foreach ($this->results as $result)
                        <li wire:key="picker-article-{{ $result->id }}">
                            <button
                                type="button"
                                wire:click="select({{ $result->id }})"
                                class="grid w-full gap-0.5 rounded-md px-3 py-2 text-left outline-none hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring/50"
                            >
                                <span class="font-medium">{{ $result->title }}</span>
                                <span class="text-xs text-muted-foreground">{{ $result->published_at->translatedFormat('d F Y') }}</span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </x-ui.dialog>
</div>

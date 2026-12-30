<div class="grid grid-cols-1 gap-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Edit majalah</h1>
            <p class="text-muted-foreground">{{ $issue->periodLabel() }} · <x-ui.badge :variant="$issue->published_at ? 'success' : 'secondary'">{{ $issue->published_at ? 'Terbit' : 'Draf' }}</x-ui.badge></p>
        </div>
        <div class="flex gap-2">
            @if ($issue->published_at)
                <x-ui.button variant="outline" :href="route('magazines.show', $issue->slug)" target="_blank">
                    <x-ui.icon name="external-link" />
                    Lihat
                </x-ui.button>
            @endif
            <x-ui.button :variant="$issue->published_at ? 'outline' : 'default'" wire:click="togglePublished">
                {{ $issue->published_at ? 'Jadikan draf' : 'Terbitkan' }}
            </x-ui.button>
        </div>
    </div>

    <form wire:submit="save" class="flex items-end gap-2">
        <div class="grid flex-1 gap-2">
            <x-ui.label for="title">Judul edisi</x-ui.label>
            <x-ui.input id="title" wire:model="title" :invalid="$errors->has('title')" />
            <x-ui.field-error for="title" />
        </div>
        <x-ui.button type="submit" variant="outline">Simpan judul</x-ui.button>
    </form>

    <section class="grid grid-cols-1 gap-3" aria-labelledby="articles-heading">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div>
                <h2 id="articles-heading" class="font-medium">Isi edisi ({{ $this->articles->count() }})</h2>
                <p class="text-sm text-muted-foreground">Artikel pertama menjadi sampul. Sisanya dikelompokkan per kategori sesuai urutan ini.</p>
            </div>
            <x-ui.button variant="outline" size="sm" x-on:click="$dispatch('open-article-picker', { target: 'magazine' })">
                <x-ui.icon name="plus" />
                Tambah artikel
            </x-ui.button>
        </div>
        @if ($this->articles->isEmpty())
            <x-ui.empty-state icon="newspaper" title="Edisi kosong" />
        @endif
        <div wire:sort="move" class="grid grid-cols-1 gap-3">
        @foreach ($this->articles as $article)
            <div wire:key="article-{{ $article->id }}" wire:sort:item="{{ $article->id }}" class="flex items-center gap-3 rounded-lg border bg-card p-2">
                <x-dashboard.sort-handle />
                <span class="flex size-7 shrink-0 items-center justify-center rounded-md bg-muted text-sm font-medium">{{ $loop->iteration }}</span>
                @if ($article->featuredMedia)
                    <img src="{{ $article->featuredMedia->variantUrl('square') }}" alt="" class="size-12 shrink-0 rounded-md object-cover">
                @endif
                <div class="min-w-0 flex-1">
                    <p class="line-clamp-2 text-sm font-medium">{{ $article->title }}</p>
                    <p class="text-xs text-muted-foreground">{{ $article->category?->name }} · {{ $article->published_at?->translatedFormat('d M Y') }}</p>
                </div>
                <div class="flex shrink-0 gap-1">
                    <x-dashboard.sort-buttons :id="$article->id" :index="$loop->index" :count="$loop->count" :label="$article->title" />
                    <x-ui.button variant="ghost" size="icon" class="size-8 text-destructive" wire:click="remove({{ $article->id }})" wire:confirm="Keluarkan {{ $article->title }} dari edisi ini?" aria-label="Keluarkan {{ $article->title }}">
                        <x-ui.icon name="x" />
                    </x-ui.button>
                </div>
            </div>
        @endforeach
        </div>
    </section>

    <livewire:dashboard.articles.article-picker />
</div>

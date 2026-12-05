<div class="grid gap-6">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight">Selamat datang, {{ auth()->user()->name }}</h1>
        <p class="text-muted-foreground">
            Anda masuk sebagai {{ auth()->user()->role->label() }}.
            {{ Gate::allows('view-all-statistics') ? 'Statistik di bawah mencakup seluruh situs.' : 'Statistik di bawah hanya untuk artikel Anda.' }}
        </p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        @foreach ([
            ['Terbit', $this->stats['published']],
            ['Menunggu tinjauan', $this->stats['pending']],
            ['Terjadwal', $this->stats['scheduled']],
            ['Draf & ditolak', $this->stats['draft']],
            ['Total dibaca', $this->stats['views']],
        ] as [$label, $value])
            <x-ui.card class="gap-1 py-4" wire:key="stat-{{ $loop->index }}">
                <x-ui.card.content>
                    <p class="text-sm text-muted-foreground">{{ $label }}</p>
                    <p class="text-2xl font-semibold tabular-nums">{{ Number::format($value, locale: 'id') }}</p>
                </x-ui.card.content>
            </x-ui.card>
        @endforeach
    </div>

    <div class="grid items-start gap-6 lg:grid-cols-2">
        @can('review', App\Models\Article::class)
            <x-ui.card class="lg:col-span-2">
                <x-ui.card.header>
                    <div class="flex items-center justify-between gap-2">
                        <x-ui.card.title>Antrean tinjauan</x-ui.card.title>
                        <x-ui.button variant="link" size="sm" :href="route('dashboard.reviews.index')" wire:navigate>Lihat semua</x-ui.button>
                    </div>
                </x-ui.card.header>
                <x-ui.card.content class="grid gap-2">
                    @forelse ($this->reviewQueue as $article)
                        <a wire:key="queue-{{ $article->id }}" href="{{ route('dashboard.reviews.index', ['article' => $article->id]) }}" wire:navigate class="flex items-center justify-between gap-4 rounded-md p-2 text-sm hover:bg-accent">
                            <span class="line-clamp-1 font-medium">{{ $article->title }}</span>
                            <span class="shrink-0 text-muted-foreground">{{ $article->author?->name }} · {{ $article->updated_at->diffForHumans() }}</span>
                        </a>
                    @empty
                        <p class="text-sm text-muted-foreground">Tidak ada artikel yang menunggu tinjauan.</p>
                    @endforelse
                </x-ui.card.content>
            </x-ui.card>
        @endcan

        <x-ui.card>
            <x-ui.card.header><x-ui.card.title>Artikel terbaru</x-ui.card.title></x-ui.card.header>
            <x-ui.card.content class="grid gap-2">
                @forelse ($this->latest as $article)
                    <div wire:key="latest-{{ $article->id }}" class="flex items-center justify-between gap-4 text-sm">
                        <a href="{{ route('dashboard.articles.preview', $article) }}" wire:navigate class="line-clamp-1 hover:underline">{{ $article->title }}</a>
                        <x-ui.badge :variant="$article->status->badgeVariant()">{{ $article->status->label() }}</x-ui.badge>
                    </div>
                @empty
                    <p class="text-sm text-muted-foreground">Belum ada artikel.</p>
                @endforelse
            </x-ui.card.content>
        </x-ui.card>

        <x-ui.card>
            <x-ui.card.header><x-ui.card.title>Terpopuler</x-ui.card.title></x-ui.card.header>
            <x-ui.card.content class="grid gap-2">
                @forelse ($this->popular as $article)
                    <div wire:key="popular-{{ $article->id }}" class="flex items-center justify-between gap-4 text-sm">
                        <a href="{{ route('dashboard.articles.preview', $article) }}" wire:navigate class="line-clamp-1 hover:underline">{{ $article->title }}</a>
                        <span class="shrink-0 tabular-nums text-muted-foreground">{{ Number::format($article->views_count, locale: 'id') }} kali dibaca</span>
                    </div>
                @empty
                    <p class="text-sm text-muted-foreground">Belum ada artikel terbit.</p>
                @endforelse
            </x-ui.card.content>
        </x-ui.card>
    </div>
</div>

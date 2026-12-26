@php
    $siteWide = $this->isSiteWide();
    $trend = $this->trend;
    $kpis = $trend['kpis'];
    $rangeLabel = $days.' hari';

    $cards = $siteWide
        ? [
            ['Pengunjung', $kpis['visitors'], 'Sesi unik per hari'],
            ['Tayangan halaman', $kpis['page_views'], 'Semua halaman publik'],
            ['Pembaca artikel', $kpis['readers'], 'Artikel yang dibuka'],
            ['Artikel terbit', $kpis['published'], 'Dalam periode ini'],
        ]
        : [
            ['Pembaca artikel', $kpis['readers'], 'Artikel Anda yang dibuka'],
            ['Artikel terbit', $kpis['published'], 'Dalam periode ini'],
            ['Total dibaca', ['current' => $this->stats['views']], 'Sepanjang masa'],
            ['Menunggu tinjauan', ['current' => $this->stats['pending']], 'Artikel Anda'],
        ];

    $statuses = [
        ['Terbit', $this->stats['published'], 'bg-foreground/70'],
        ['Menunggu tinjauan', $this->stats['pending'], 'bg-chart-1'],
        ['Terjadwal', $this->stats['scheduled'], 'bg-muted-foreground/60'],
        ['Draf & ditolak', $this->stats['draft'], 'bg-muted-foreground/30'],
    ];
    $statusTotal = max(1, array_sum(array_column($statuses, 1)));
@endphp

<div class="grid gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Ringkasan redaksi</h1>
            <p class="text-muted-foreground">
                {{ auth()->user()->name }} · {{ auth()->user()->role->label() }} · {{ $siteWide ? 'statistik seluruh situs' : 'statistik artikel Anda' }}
            </p>
        </div>
        <div role="group" aria-label="Rentang waktu" class="inline-flex h-9 items-center rounded-lg bg-muted p-[3px] text-sm text-muted-foreground">
            @foreach (App\Livewire\Dashboard\Index::RANGES as $range)
                <button
                    type="button"
                    wire:click="$set('days', {{ $range }})"
                    aria-pressed="{{ $days === $range ? 'true' : 'false' }}"
                    @class(['h-full rounded-md px-3 font-medium transition-colors', 'bg-background text-foreground shadow-sm dark:bg-input/30' => $days === $range])
                >{{ $range }} hari</button>
            @endforeach
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" wire:loading.class="opacity-60">
        @foreach ($cards as [$label, $kpi, $hint])
            <x-ui.card class="gap-2 py-5" wire:key="kpi-{{ $loop->index }}">
                <x-ui.card.content class="grid gap-2">
                    <p class="text-sm text-muted-foreground">{{ $label }}</p>
                    <p class="text-3xl font-semibold tracking-tight tabular-nums">{{ Number::format($kpi['current'], locale: 'id') }}</p>
                    <p class="flex items-center gap-1 text-xs text-muted-foreground">
                        @if (array_key_exists('change', $kpi) && $kpi['change'] !== null)
                            <span @class(['inline-flex items-center gap-0.5 font-medium', 'text-success' => $kpi['change'] >= 0, 'text-destructive' => $kpi['change'] < 0])>
                                <x-ui.icon :name="$kpi['change'] >= 0 ? 'arrow-up' : 'arrow-down'" class="size-3" />
                                {{ Number::format(abs($kpi['change']), maxPrecision: 1, locale: 'id') }}%
                            </span>
                            <span>dari {{ $rangeLabel }} sebelumnya</span>
                        @elseif (array_key_exists('change', $kpi))
                            <span>{{ $hint }} · {{ $rangeLabel }} terakhir</span>
                        @else
                            <span>{{ $hint }}</span>
                        @endif
                    </p>
                </x-ui.card.content>
            </x-ui.card>
        @endforeach
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <x-ui.card class="lg:col-span-2">
            <x-ui.card.header>
                <x-ui.card.title>{{ $siteWide ? 'Pembaca & pengunjung' : 'Pembaca artikel Anda' }}</x-ui.card.title>
                <x-ui.card.description>Tren harian {{ $rangeLabel }} terakhir</x-ui.card.description>
            </x-ui.card.header>
            <x-ui.card.content>
                <x-dashboard.trend-chart
                    wire:key="trend-{{ $days }}"
                    :dates="$trend['dates']"
                    :series="$siteWide
                        ? [['label' => 'Pembaca artikel', 'values' => $trend['readers'], 'color' => 'chart-1'], ['label' => 'Pengunjung', 'values' => $trend['visitors'], 'color' => 'chart-2']]
                        : [['label' => 'Pembaca artikel', 'values' => $trend['readers'], 'color' => 'chart-1']]"
                />
            </x-ui.card.content>
        </x-ui.card>

        <x-ui.card>
            <x-ui.card.header>
                <x-ui.card.title>Status artikel</x-ui.card.title>
                <x-ui.card.description>{{ Number::format(array_sum(array_column($statuses, 1)), locale: 'id') }} artikel {{ $siteWide ? 'di seluruh situs' : 'milik Anda' }}</x-ui.card.description>
            </x-ui.card.header>
            <x-ui.card.content class="flex flex-1 flex-col gap-5">
                <div class="flex h-2.5 gap-0.5 overflow-hidden rounded-full bg-muted" aria-hidden="true">
                    @foreach ($statuses as [$label, $value, $color])
                        @if ($value > 0)
                            <div class="{{ $color }}" style="width: {{ $value / $statusTotal * 100 }}%"></div>
                        @endif
                    @endforeach
                </div>
                <dl class="grid gap-3 text-sm">
                    @foreach ($statuses as [$label, $value, $color])
                        <div class="flex items-center justify-between gap-2">
                            <dt class="inline-flex items-center gap-2 text-muted-foreground"><span class="size-2.5 rounded-full {{ $color }}"></span>{{ $label }}</dt>
                            <dd class="font-medium tabular-nums">{{ Number::format($value, locale: 'id') }}</dd>
                        </div>
                    @endforeach
                </dl>
                <div class="mt-auto border-t pt-4">
                    <p class="text-sm text-muted-foreground">Total dibaca sepanjang masa</p>
                    <p class="text-2xl font-semibold tabular-nums">{{ Number::format($this->stats['views'], locale: 'id') }}</p>
                </div>
            </x-ui.card.content>
        </x-ui.card>
    </div>

    @can('review', App\Models\Article::class)
        @if ($this->reviewQueue->isEmpty())
            <div class="flex items-center justify-between gap-4 rounded-xl border bg-card px-6 py-4 text-sm shadow-sm">
                <p><span class="font-medium">Antrean tinjauan</span> <span class="text-muted-foreground">· tidak ada artikel yang menunggu</span></p>
                <x-ui.button variant="link" size="sm" :href="route('dashboard.reviews.index')" wire:navigate>Buka tinjauan</x-ui.button>
            </div>
        @else
            <x-ui.card>
                <x-ui.card.header>
                    <div class="flex items-center justify-between gap-2">
                        <x-ui.card.title>Antrean tinjauan</x-ui.card.title>
                        <x-ui.button variant="link" size="sm" :href="route('dashboard.reviews.index')" wire:navigate>Lihat semua</x-ui.button>
                    </div>
                </x-ui.card.header>
                <x-ui.card.content class="grid gap-1">
                    @foreach ($this->reviewQueue as $article)
                        <a wire:key="queue-{{ $article->id }}" href="{{ route('dashboard.reviews.index', ['article' => $article->id]) }}" wire:navigate class="flex items-center justify-between gap-4 rounded-md p-2 text-sm transition-colors hover:bg-accent">
                            <span class="line-clamp-1 font-medium">{{ $article->title }}</span>
                            <span class="shrink-0 text-muted-foreground">{{ $article->author?->name }} · {{ $article->updated_at->diffForHumans() }}</span>
                        </a>
                    @endforeach
                </x-ui.card.content>
            </x-ui.card>
        @endif
    @endcan

    <div class="grid gap-6 lg:grid-cols-2">
        <x-ui.card>
            <x-ui.card.header>
                <x-ui.card.title>Artikel terpopuler</x-ui.card.title>
                <x-ui.card.description>Berdasarkan jumlah pembaca</x-ui.card.description>
            </x-ui.card.header>
            <x-ui.card.content>
                <x-ui.tabs default="week">
                    <x-ui.tabs.list>
                        <x-ui.tabs.trigger value="week">Minggu ini</x-ui.tabs.trigger>
                        <x-ui.tabs.trigger value="month">30 hari</x-ui.tabs.trigger>
                        <x-ui.tabs.trigger value="all">Sepanjang masa</x-ui.tabs.trigger>
                    </x-ui.tabs.list>
                    @foreach ($this->popular as $period => $articles)
                        <x-ui.tabs.content :value="$period" class="grid gap-1 pt-2">
                            @php($topReads = max(1, (int) $articles->max('total_reads')))
                            @forelse ($articles as $article)
                                <div wire:key="popular-{{ $period }}-{{ $article->id }}" class="grid grid-cols-[1.5rem_1fr_auto] items-center gap-x-3 gap-y-1.5 rounded-md p-2 text-sm hover:bg-accent">
                                    <span @class(['text-center font-mono text-lg font-medium tabular-nums', 'text-chart-1' => $loop->first, 'text-muted-foreground' => ! $loop->first])>{{ $loop->iteration }}</span>
                                    <div class="min-w-0">
                                        <a href="{{ route('dashboard.articles.preview', $article) }}" wire:navigate class="line-clamp-1 font-medium hover:underline">{{ $article->title }}</a>
                                        <p class="text-xs text-muted-foreground">{{ $article->category?->name ?? 'Tanpa kategori' }}</p>
                                    </div>
                                    <span class="tabular-nums text-muted-foreground">{{ Number::format((int) $article->total_reads, locale: 'id') }}</span>
                                    <div class="col-start-2 col-end-4 h-1 overflow-hidden rounded-full bg-muted">
                                        <div @class(['h-full rounded-full', 'bg-chart-1' => $loop->first, 'bg-muted-foreground/40' => ! $loop->first]) style="width: {{ $article->total_reads / $topReads * 100 }}%"></div>
                                    </div>
                                </div>
                            @empty
                                <p class="p-2 text-sm text-muted-foreground">Belum ada pembaca pada periode ini.</p>
                            @endforelse
                        </x-ui.tabs.content>
                    @endforeach
                </x-ui.tabs>
            </x-ui.card.content>
        </x-ui.card>

        <x-ui.card>
            <x-ui.card.header>
                <x-ui.card.title>Kategori terpopuler</x-ui.card.title>
                <x-ui.card.description>Pembaca per kategori, {{ $rangeLabel }} terakhir</x-ui.card.description>
            </x-ui.card.header>
            <x-ui.card.content class="grid gap-4">
                @php($topCategoryReads = max(1, (int) $this->topCategories->max('total_reads')))
                @forelse ($this->topCategories as $category)
                    <div wire:key="category-{{ $loop->index }}" class="grid gap-1.5 text-sm">
                        <div class="flex items-center justify-between gap-2">
                            <span class="line-clamp-1 font-medium">{{ $category->name }}</span>
                            <span class="tabular-nums text-muted-foreground">{{ Number::format((int) $category->total_reads, locale: 'id') }}</span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-muted">
                            <div class="h-full rounded-full bg-foreground/60" style="width: {{ $category->total_reads / $topCategoryReads * 100 }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-muted-foreground">Belum ada pembaca pada periode ini.</p>
                @endforelse
            </x-ui.card.content>
        </x-ui.card>

        @if ($siteWide)
            <x-ui.card>
                <x-ui.card.header>
                    <x-ui.card.title>Penulis teratas</x-ui.card.title>
                    <x-ui.card.description>Pembaca per penulis, {{ $rangeLabel }} terakhir</x-ui.card.description>
                </x-ui.card.header>
                <x-ui.card.content>
                    <x-ui.table>
                        <thead>
                            <tr>
                                <th>Penulis</th>
                                <th class="text-right!">Artikel dibaca</th>
                                <th class="text-right!">Pembaca</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($this->topAuthors as $author)
                                <tr wire:key="author-{{ $loop->index }}">
                                    <td class="font-medium">{{ $author->name }}</td>
                                    <td class="text-right tabular-nums">{{ Number::format((int) $author->articles, locale: 'id') }}</td>
                                    <td class="text-right tabular-nums">{{ Number::format((int) $author->total_reads, locale: 'id') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-muted-foreground">Belum ada pembaca pada periode ini.</td></tr>
                            @endforelse
                        </tbody>
                    </x-ui.table>
                </x-ui.card.content>
            </x-ui.card>
        @endif

        <x-ui.card>
            <x-ui.card.header>
                <div class="flex items-center justify-between gap-2">
                    <x-ui.card.title>Artikel terbaru</x-ui.card.title>
                    <x-ui.button variant="link" size="sm" :href="route('dashboard.articles.index')" wire:navigate>Lihat semua</x-ui.button>
                </div>
            </x-ui.card.header>
            <x-ui.card.content class="grid gap-1">
                @forelse ($this->latest as $article)
                    <div wire:key="latest-{{ $article->id }}" class="flex items-center justify-between gap-4 rounded-md p-2 text-sm hover:bg-accent">
                        <div class="min-w-0">
                            <a href="{{ route('dashboard.articles.preview', $article) }}" wire:navigate class="line-clamp-1 font-medium hover:underline">{{ $article->title }}</a>
                            <p class="text-xs text-muted-foreground">{{ $article->author?->name }} · {{ $article->updated_at->diffForHumans() }}</p>
                        </div>
                        <x-ui.badge :variant="$article->status->badgeVariant()">{{ $article->status->label() }}</x-ui.badge>
                    </div>
                @empty
                    <p class="text-sm text-muted-foreground">Belum ada artikel.</p>
                @endforelse
            </x-ui.card.content>
        </x-ui.card>
    </div>
</div>

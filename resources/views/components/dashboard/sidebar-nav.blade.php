@php
    /** @var array<string, list<array{route: string, label: string, icon: string, admin?: bool, staff?: bool}>> $groups */
    $groups = [
        '' => [
            ['route' => 'dashboard.index', 'label' => 'Ringkasan', 'icon' => 'layout-dashboard'],
        ],
        'Konten' => [
            ['route' => 'dashboard.articles.index', 'label' => 'Artikel', 'icon' => 'newspaper'],
            ['route' => 'dashboard.reviews.index', 'label' => 'Tinjauan', 'icon' => 'clipboard-check', 'staff' => true],
            ['route' => 'dashboard.headlines.index', 'label' => 'Headline', 'icon' => 'star', 'staff' => true],
            ['route' => 'dashboard.magazines.index', 'label' => 'E-Tabloid', 'icon' => 'book-open', 'staff' => true],
            ['route' => 'dashboard.media.index', 'label' => 'Media', 'icon' => 'image'],
            ['route' => 'dashboard.categories.index', 'label' => 'Kategori', 'icon' => 'folder', 'admin' => true],
            ['route' => 'dashboard.tags.index', 'label' => 'Tag', 'icon' => 'tag', 'admin' => true],
            ['route' => 'dashboard.pages.index', 'label' => 'Halaman', 'icon' => 'file-text', 'admin' => true],
        ],
        'Situs' => [
            ['route' => 'dashboard.homepage.index', 'label' => 'Tata Letak Beranda', 'icon' => 'house', 'admin' => true],
            ['route' => 'dashboard.menus.index', 'label' => 'Menu', 'icon' => 'menu', 'admin' => true],
            ['route' => 'dashboard.ads.index', 'label' => 'Iklan', 'icon' => 'megaphone', 'admin' => true],
            ['route' => 'dashboard.appearance', 'label' => 'Tampilan', 'icon' => 'palette', 'admin' => true],
        ],
        'Organisasi' => [
            ['route' => 'dashboard.editorial.index', 'label' => 'Redaksi', 'icon' => 'users-round', 'admin' => true],
            ['route' => 'dashboard.users.index', 'label' => 'Pengguna', 'icon' => 'users', 'admin' => true],
            ['route' => 'dashboard.messages.index', 'label' => 'Pesan', 'icon' => 'mail', 'admin' => true],
            ['route' => 'dashboard.settings', 'label' => 'Pengaturan', 'icon' => 'sliders-horizontal', 'admin' => true],
        ],
    ];

    $user = auth()->user();
    $groups = array_filter(array_map(fn (array $items): array => array_filter($items, fn (array $item): bool => Route::has($item['route'])
        && (empty($item['admin']) || $user->isAdmin())
        && (empty($item['staff']) || $user->isEditorialStaff())), $groups));
    /** @var array<string, array{0: int, 1: string}> $badges count and screen-reader suffix per route */
    $badges = [
        'dashboard.reviews.index' => [$user->isEditorialStaff() ? App\Models\Article::query()->where('status', App\Enums\ArticleStatus::Pending)->count() : 0, 'artikel dalam review redaksi'],
        'dashboard.users.index' => [$user->isAdmin() ? App\Models\User::query()->awaitingApproval()->count() : 0, 'akun menunggu persetujuan'],
        'dashboard.messages.index' => [$user->isAdmin() ? App\Models\ContactMessage::query()->whereNull('read_at')->count() : 0, 'pesan belum dibaca'],
    ];
@endphp

<nav aria-label="Navigasi dasbor" class="flex flex-col gap-1">
    @foreach ($groups as $heading => $items)
    @if ($heading !== '')
        <p x-show="! collapsed" class="mt-4 px-3 pb-1 text-xs font-medium text-muted-foreground/70">{{ $heading }}</p>
        <div x-show="collapsed" class="mx-auto my-2 h-px w-6 bg-border" aria-hidden="true"></div>
    @endif
    @foreach ($items as $item)
        @php($section = Str::beforeLast($item['route'], '.'))
        @php($active = request()->routeIs($item['route']) || ($section !== 'dashboard' && request()->routeIs($section.'.*')))
        <a
            href="{{ route($item['route']) }}"
            wire:navigate
            @if ($active) aria-current="page" @endif
            x-bind:title="collapsed ? @js($item['label']) : null"
            @class([
                'relative flex h-9 items-center gap-3 rounded-md px-3 text-sm font-medium transition-colors outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50',
                'bg-accent text-accent-foreground' => $active,
                'text-muted-foreground hover:bg-accent hover:text-accent-foreground' => ! $active,
            ])
        >
            <x-ui.icon :name="$item['icon']" />
            <span x-show="! collapsed" class="truncate">{{ $item['label'] }}</span>
            @php([$badgeCount, $badgeLabel] = $badges[$item['route']] ?? [0, ''])
            @if ($badgeCount > 0)
                <span x-show="! collapsed" class="ml-auto rounded-full bg-primary px-1.5 text-xs text-primary-foreground"><span aria-hidden="true">{{ $badgeCount }}</span><span class="sr-only">{{ $badgeCount }} {{ $badgeLabel }}</span></span>
                <span x-show="collapsed" class="absolute top-1.5 right-1.5 size-2 rounded-full bg-primary" aria-hidden="true"></span>
            @endif
        </a>
    @endforeach
    @endforeach
</nav>

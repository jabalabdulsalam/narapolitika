@inject('settings', 'App\Services\SettingService')
@inject('themes', 'App\Services\ThemeService')
@php
    $brandColor = $themes->cssVariables($themes->active())['--color-primary'] ?? null;
    $siteName = $settings->get('site_name', config('app.name'));
    $faviconId = $settings->get('favicon_media_id');
    $favicon = $faviconId ? App\Models\Media::find($faviconId) : null;
    $user = auth()->user();
    /** @var array<string, array{0: int, 1: string}> $navBadges count and screen-reader suffix per route, shared by the desktop and mobile nav */
    $navBadges = [
        'dashboard.reviews.index' => [$user->isEditorialStaff() ? App\Models\Article::query()->where('status', App\Enums\ArticleStatus::Pending)->count() : 0, 'artikel dalam review redaksi'],
        'dashboard.users.index' => [$user->isAdmin() ? App\Models\User::query()->awaitingApproval()->count() : 0, 'akun menunggu persetujuan'],
        'dashboard.messages.index' => [$user->isAdmin() ? App\Models\ContactMessage::query()->whereNull('read_at')->count() : 0, 'pesan belum dibaca'],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">
        <title>{{ isset($title) ? $title.' - ' : '' }}Dasbor {{ $siteName }}</title>
        <x-dashboard.theme-script />
        @if ($favicon)
            <link rel="icon" href="{{ $favicon->url() }}" type="{{ $favicon->mime }}">
        @endif
        @vite(['resources/css/dashboard.css', 'resources/js/dashboard.js'])
        @if ($brandColor)
            {{-- After the dashboard stylesheet so buttons, links, and focus rings follow the brand color, like the login page. --}}
            <style>:root, :root.dark { --primary: {!! $brandColor !!}; --primary-foreground: #ffffff; --ring: {!! $brandColor !!}; --chart-1: {!! $brandColor !!}; }</style>
        @endif
        @livewireStyles
    </head>
    <body class="min-h-screen antialiased">
        <div x-data="{ collapsed: $persist(false).as('sidebar-collapsed') }" class="flex min-h-screen">
            <aside
                x-bind:class="collapsed ? 'w-16' : 'w-64'"
                class="sticky top-0 hidden h-screen shrink-0 flex-col border-r bg-card transition-[width] duration-200 md:flex"
            >
                <div class="flex h-14 items-center border-b px-4" x-bind:class="collapsed && 'justify-center px-0'">
                    <a href="{{ route('dashboard.index') }}" wire:navigate class="flex min-w-0 items-center gap-2.5 font-semibold" aria-label="{{ $siteName }}">
                        @if ($favicon)
                            <img src="{{ $favicon->url() }}" alt="" class="size-8 shrink-0 rounded-md object-contain">
                        @endif
                        <span class="truncate" x-show="! collapsed">{{ $siteName }}</span>
                    </a>
                </div>
                <div class="flex-1 overflow-y-auto p-3">
                    <x-dashboard.sidebar-nav :badges="$navBadges" />
                </div>
            </aside>

            <x-ui.sheet name="sidebar" title="Navigasi" class="pt-14">
                <div x-data="{ collapsed: false }" class="min-h-0 flex-1 overflow-y-auto overscroll-contain p-3">
                    <x-dashboard.sidebar-nav :badges="$navBadges" />
                </div>
            </x-ui.sheet>

            <div class="flex min-w-0 flex-1 flex-col">
                <header class="sticky top-0 z-40 flex h-14 items-center gap-2 border-b bg-background/95 px-4 backdrop-blur">
                    <x-ui.button variant="ghost" size="icon" class="md:hidden" x-on:click="$dispatch('open-sheet', 'sidebar')" aria-label="Buka navigasi">
                        <x-ui.icon name="menu" />
                    </x-ui.button>
                    <x-ui.button variant="ghost" size="icon" class="max-md:hidden" x-on:click="collapsed = ! collapsed" x-bind:aria-label="collapsed ? 'Lebarkan sidebar' : 'Ciutkan sidebar'">
                        <x-ui.icon name="panel-left" />
                    </x-ui.button>
                    <div class="h-4 w-px bg-border"></div>
                    <x-ui.breadcrumb :items="$breadcrumbs ?? [['label' => $title ?? 'Dasbor']]" class="min-w-0 flex-1" />
                    <x-dashboard.theme-toggle />
                    <x-dashboard.user-menu />
                </header>

                <main class="flex-1 p-4 md:p-6">
                    {{ $slot }}
                </main>
            </div>
        </div>

        <x-ui.toaster />
        <x-ui.app-dialog />
        @livewireScripts
    </body>
</html>

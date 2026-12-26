@inject('settings', 'App\Services\SettingService')
@inject('themes', 'App\Services\ThemeService')
@php
    $theme = $themes->active();
    $fonts = $themes->fonts($theme);
    $siteName = $settings->get('site_name', config('app.name'));
    $logoId = $settings->get('logo_media_id');
    $logoUrl = $logoId ? App\Models\Media::find($logoId)?->url() : null;
    $faviconId = $settings->get('favicon_media_id');
    $favicon = $faviconId ? App\Models\Media::find($faviconId) : null;
    $themeVariables = $themes->cssVariables($theme);
    $primaryColor = $themeVariables['--color-primary'] ?? null;
    $fontFamily = $themeVariables['--font-sans'] ?? null;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="bg-background">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">
        <title>{{ isset($title) ? $title.' - ' : '' }}{{ $siteName }}</title>
        <x-dashboard.theme-script />
        @if ($favicon)
            <link rel="icon" href="{{ $favicon->url() }}" type="{{ $favicon->mime }}">
        @endif
        @if ($fonts)
            <link rel="preconnect" href="https://fonts.bunny.net">
            <link rel="stylesheet" href="https://fonts.bunny.net/css?family={{ collect($fonts)->map(fn (string $font) => Str::slug($font).':400,500,600,700')->implode('|') }}&display=swap">
        @endif
        @vite(['resources/css/dashboard.css', 'resources/js/dashboard.js'])
        {{-- After the dashboard stylesheet so the public theme's color and font win, in light and dark mode. --}}
        <style>
            :root, :root.dark {
                @if ($primaryColor)
                    --primary: {!! $primaryColor !!};
                    --primary-foreground: #ffffff;
                    --ring: {!! $primaryColor !!};
                @endif
                @if ($fontFamily)
                    --font-sans: {!! $fontFamily !!};
                @endif
            }
        </style>
        @livewireStyles
    </head>
    <body class="min-h-screen border-t-4 border-t-primary bg-muted/40 font-sans antialiased">
        <main class="flex min-h-[calc(100vh-4px)] flex-col items-center justify-center gap-6 px-4 py-10">
            <a href="{{ route('home') }}" class="inline-flex items-center" aria-label="{{ $siteName }} — beranda">
                @if ($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ $siteName }}" class="h-12 w-auto dark:rounded-md dark:bg-white dark:p-1">
                @else
                    <span class="text-3xl font-extrabold tracking-tight text-primary">{{ $siteName }}</span>
                @endif
            </a>
            <div class="w-full max-w-sm">
                {{ $slot }}
            </div>
            <div class="flex flex-col items-center gap-2 text-sm text-muted-foreground">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-1 font-medium hover:text-primary">
                    <x-ui.icon name="chevron-left" class="size-4" />
                    Kembali ke beranda
                </a>
                <p>&copy; {{ now()->year }} {{ $siteName }}</p>
            </div>
        </main>
        <x-ui.toaster />
        @livewireScripts
    </body>
</html>

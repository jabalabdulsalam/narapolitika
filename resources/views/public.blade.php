@inject('settings', 'App\Services\SettingService')
@inject('themes', 'App\Services\ThemeService')
@php
    $theme = $themes->active();
    $fonts = $themes->fonts($theme);
    $faviconId = $settings->get('favicon_media_id');
    $favicon = $faviconId ? App\Models\Media::find($faviconId) : null;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <x-dashboard.theme-script />
        @if ($favicon)
            <link rel="icon" href="{{ $favicon->url() }}" type="{{ $favicon->mime }}">
        @else
            <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
        @endif
        <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
        @if ($fonts)
            <link rel="preconnect" href="https://fonts.bunny.net">
            <link rel="stylesheet" href="https://fonts.bunny.net/css?family={{ collect($fonts)->map(fn (string $font) => Str::slug($font).':400,500,600,700')->implode('|') }}&display=swap">
        @endif
        <style>
            :root {
                @foreach ($themes->cssVariables($theme) as $variable => $value)
                    {{ $variable }}: {!! $value !!};
                @endforeach
            }
        </style>
        @viteReactRefresh
        @vite([$themes->styleEntry($theme), 'resources/js/public/app.tsx', $themes->pageEntry($theme, $page['component'])])
        <link rel="alternate" type="application/rss+xml" title="{{ $settings->get('site_name', config('app.name')) }}" href="{{ route('feed') }}">
        <x-inertia::head>
            @if ($seo = $page['props']['seo'] ?? null)
                @include('partials.seo', ['seo' => $seo])
            @else
                <title>{{ $settings->get('site_name', config('app.name')) }}</title>
            @endif
        </x-inertia::head>
    </head>
    <body class="antialiased">
        <x-inertia::app />
    </body>
</html>

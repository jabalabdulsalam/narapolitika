@inject('settings', 'App\Services\SettingService')
@php
    $font = in_array($settings->get('font_family'), App\Services\SettingService::FONT_FAMILIES, true) ? $settings->get('font_family') : 'Inter';
    $primaryColor = preg_match('/^#[0-9a-f]{6}$/i', (string) $settings->get('primary_color')) ? $settings->get('primary_color') : '#c8102e';
    $faviconId = $settings->get('favicon_media_id');
    $favicon = $faviconId ? App\Models\Media::find($faviconId) : null;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @if ($favicon)
            <link rel="icon" href="{{ $favicon->url() }}" type="{{ $favicon->mime }}">
        @endif
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link rel="stylesheet" href="https://fonts.bunny.net/css?family={{ Str::slug($font) }}:400,500,600,700&display=swap">
        <style>
            :root {
                --color-primary: {{ $primaryColor }};
                --font-sans: '{{ $font }}', ui-sans-serif, system-ui, sans-serif;
            }
        </style>
        @viteReactRefresh
        @vite(['resources/css/public.css', 'resources/js/public/app.tsx', "resources/js/public/Pages/{$page['component']}.tsx"])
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

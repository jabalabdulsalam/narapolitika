<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">
        <title>{{ isset($title) ? $title.' - ' : '' }}Dasbor {{ config('app.name') }}</title>
        @vite(['resources/css/dashboard.css', 'resources/js/dashboard.js'])
        @livewireStyles
    </head>
    <body class="min-h-screen bg-white text-zinc-900 antialiased">
        <main class="mx-auto max-w-6xl p-6">
            {{ $slot }}
        </main>
        @livewireScripts
    </body>
</html>

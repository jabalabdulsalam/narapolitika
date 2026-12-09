<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="bg-background">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">
        <title>{{ isset($title) ? $title.' - ' : '' }}{{ config('app.name') }}</title>
        <x-dashboard.theme-script />
        @vite(['resources/css/dashboard.css', 'resources/js/dashboard.js'])
        @livewireStyles
    </head>
    <body class="flex min-h-screen items-center justify-center bg-muted/40 p-4 antialiased">
        <div class="w-full max-w-sm">
            <div class="mb-6 text-center text-xl font-semibold">{{ config('app.name') }}</div>
            {{ $slot }}
        </div>
        <x-ui.toaster />
        @livewireScripts
    </body>
</html>

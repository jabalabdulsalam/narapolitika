@props(['variant' => 'default'])

@php
    $variants = [
        'default' => 'border-transparent bg-primary text-primary-foreground',
        'secondary' => 'border-transparent bg-secondary text-secondary-foreground',
        'outline' => 'text-foreground',
        'destructive' => 'border-destructive/40 bg-destructive/10 text-destructive',
        'success' => 'border-transparent bg-success text-white',
    ];
@endphp

<span {{ $attributes->class('inline-flex w-fit shrink-0 items-center justify-center gap-1 whitespace-nowrap rounded-md border px-2 py-0.5 text-xs font-medium '.$variants[$variant]) }}>{{ $slot }}</span>

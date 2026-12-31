@props([
    'variant' => 'default',
    'size' => 'default',
    'href' => null,
    'type' => 'button',
])

@php
    $variants = [
        'default' => 'bg-primary text-primary-foreground shadow-xs hover:bg-primary/90',
        'secondary' => 'bg-secondary text-secondary-foreground shadow-xs hover:bg-secondary/80',
        'outline' => 'border bg-background shadow-xs hover:bg-accent hover:text-accent-foreground',
        'ghost' => 'hover:bg-accent hover:text-accent-foreground',
        'destructive' => 'border border-destructive/40 bg-background text-destructive shadow-xs hover:bg-destructive/10',
        'link' => 'text-primary underline-offset-4 hover:underline',
    ];
    $sizes = [
        'default' => 'h-9 px-4 py-2',
        'sm' => 'h-8 gap-1.5 rounded-md px-3 text-xs',
        'lg' => 'h-10 rounded-md px-6',
        'icon' => 'size-9',
    ];
    $classes = 'inline-flex shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium transition-colors outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:pointer-events-none disabled:opacity-50 data-loading:opacity-60 '
        .$variants[$variant].' '.$sizes[$size];

    // Icon-only buttons get their accessible name as a hover tooltip too.
    if ($size === 'icon' && $attributes->has('aria-label') && ! $attributes->has('title')) {
        $attributes = $attributes->merge(['title' => $attributes->get('aria-label')]);
    }
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif

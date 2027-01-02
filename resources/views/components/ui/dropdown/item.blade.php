@props(['href' => null, 'variant' => 'default'])

@php
    $classes = 'relative flex w-full cursor-pointer items-center gap-2 rounded-sm px-2 py-1.5 text-sm outline-none select-none hover:bg-accent hover:text-accent-foreground focus-visible:bg-accent [&_svg]:size-4 [&_svg]:shrink-0 '
        .($variant === 'destructive' ? 'text-destructive hover:bg-destructive/10 hover:text-destructive' : '[&_svg]:text-muted-foreground');
@endphp

@if ($href)
    <a href="{{ $href }}" role="menuitem" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button role="menuitem" {{ $attributes->merge(['type' => 'button'])->class($classes) }}>{{ $slot }}</button>
@endif

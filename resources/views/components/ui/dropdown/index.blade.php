@props(['align' => 'end', 'width' => 'w-56'])

<div
    x-data="{ open: false }"
    x-on:keydown.escape="open = false; $refs.trigger.querySelector('button, a')?.focus()"
    x-on:click.outside="open = false"
    class="relative"
>
    <div x-ref="trigger" x-on:click="open = ! open">{{ $trigger }}</div>
    <div
        x-show="open"
        x-cloak
        x-transition.origin.top
        x-on:click="open = false"
        role="menu"
        {{ $attributes->class([
            'absolute z-50 mt-2 min-w-[8rem] overflow-hidden rounded-md border bg-popover p-1 text-popover-foreground shadow-md',
            $width,
            'right-0' => $align === 'end',
            'left-0' => $align === 'start',
        ]) }}
    >
        {{ $slot }}
    </div>
</div>

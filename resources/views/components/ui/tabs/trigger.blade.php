@props(['value'])

<button
    type="button"
    role="tab"
    x-on:click="tab = @js($value)"
    x-bind:aria-selected="tab === @js($value)"
    x-bind:class="tab === @js($value) ? 'bg-background text-foreground shadow-sm dark:bg-input/30' : ''"
    {{ $attributes->class('inline-flex h-full flex-1 items-center justify-center gap-1.5 rounded-md px-3 py-1 text-sm font-medium whitespace-nowrap transition-colors outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50') }}
>{{ $slot }}</button>

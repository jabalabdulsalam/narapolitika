@props(['invalid' => false])

{{-- The native select stays in the DOM (visually hidden) so wire:model, <label for>, and forms keep working. --}}
<div x-data="selectMenu" x-id="['listbox', 'option']" x-on:keydown="onKeydown($event)" x-on:click.outside="open && close(false)" {{ $attributes->only('class')->class(['relative', 'w-full' => ! str_contains((string) $attributes->get('class'), 'w-')]) }}>
    <select x-ref="select" tabindex="-1" aria-hidden="true" class="sr-only" {{ $attributes->except('class') }} @if ($invalid) aria-invalid="true" @endif>{{ $slot }}</select>

    <button
        type="button"
        x-ref="button"
        role="combobox"
        aria-haspopup="listbox"
        :aria-expanded="open"
        :aria-label="ariaLabel || null"
        :aria-activedescendant="open && activeIndex >= 0 ? $id('option', activeIndex) : null"
        :aria-controls="$id('listbox')"
        :disabled="disabled"
        x-on:click="toggle()"
        @if ($invalid) aria-invalid="true" @endif
        @class([
            'flex h-9 w-full items-center justify-between gap-2 rounded-md border border-input bg-transparent pr-2.5 pl-3 text-left text-sm whitespace-nowrap shadow-xs outline-none transition-[color,box-shadow]',
            'focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50',
            'disabled:cursor-not-allowed disabled:opacity-50 dark:bg-input/30 dark:hover:bg-input/50',
            'border-destructive ring-destructive/20' => $invalid,
        ])
    >
        <span class="truncate" :class="isPlaceholder && 'text-muted-foreground'" x-text="label || ' '"></span>
        <x-ui.icon name="chevron-down" class="text-muted-foreground transition-transform duration-150" x-bind:class="open && 'rotate-180'" />
    </button>

    <ul
        x-show="open"
        x-cloak
        x-ref="listbox"
        x-anchor.bottom-start.offset.4="$refs.button"
        x-transition:enter="transition ease-out duration-100"
        x-transition:enter-start="opacity-0 -translate-y-1"
        x-transition:leave="transition ease-in duration-75"
        x-transition:leave-end="opacity-0"
        :style="{ minWidth: width + 'px' }"
        :id="$id('listbox')"
        role="listbox"
        class="z-[100] max-h-64 max-w-[min(28rem,calc(100vw-1rem))] overflow-y-auto rounded-md border bg-popover p-1 text-sm text-popover-foreground shadow-md"
    >
        <template x-for="(option, index) in options" :key="index">
            <li
                role="option"
                :id="$id('option', index)"
                :data-index="index"
                :aria-selected="index === selectedIndex"
                :aria-disabled="option.disabled"
                x-on:mousedown.prevent
                x-on:click="choose(index)"
                x-on:mousemove="option.disabled || (activeIndex = index)"
                :class="{
                    'bg-accent text-accent-foreground': index === activeIndex,
                    'pointer-events-none opacity-50': option.disabled,
                    'text-muted-foreground': option.value === '' && index !== activeIndex,
                }"
                class="relative flex cursor-default items-center gap-2 rounded-sm py-1.5 pr-8 pl-2 select-none"
            >
                <span class="truncate" x-text="option.label"></span>
                <x-ui.icon name="check" class="absolute right-2 text-primary" x-show="index === selectedIndex" />
            </li>
        </template>
    </ul>
</div>

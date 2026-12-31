@props(['name', 'title' => null, 'description' => null])

{{-- Open with $dispatch('open-dialog', '{{ $name }}') or $this->dispatch('open-dialog', name: '...') --}}
<div
    x-data="{ open: false, name: @js($name) }"
    x-on:open-dialog.window="if ($event.detail === name || $event.detail?.name === name) open = true"
    x-on:close-dialog.window="if ($event.detail === name || $event.detail?.name === name) open = false"
    x-on:keydown.escape.window="open = false"
    {{ $attributes->only('wire:key') }}
>
    <template x-teleport="body">
        <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div x-show="open" x-transition.opacity class="fixed inset-0 bg-black/50" x-on:click="open = false"></div>
            <div
                x-show="open"
                x-transition
                x-trap.noscroll.inert="open"
                role="dialog"
                aria-modal="true"
                {{ $attributes->except('wire:key')->class(['relative z-50 grid max-h-full w-full gap-4 overflow-y-auto overscroll-contain','rounded-lg border bg-background p-6 shadow-lg', 'max-w-lg' => ! str_contains((string) $attributes->get('class'), 'max-w-')]) }}
            >
                @if ($title)
                    <div class="flex flex-col gap-2">
                        <h2 class="text-lg leading-none font-semibold">{{ $title }}</h2>
                        @if ($description)
                            <p class="text-sm text-muted-foreground">{{ $description }}</p>
                        @endif
                    </div>
                @endif
                {{ $slot }}
                @isset($footer)
                    <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">{{ $footer }}</div>
                @endisset
                <button type="button" x-on:click="open = false" class="absolute top-4 right-4 rounded-xs opacity-70 transition-opacity hover:opacity-100 focus-visible:ring-[3px] focus-visible:ring-ring/50 outline-none" aria-label="Tutup">
                    <x-ui.icon name="x" />
                </button>
            </div>
        </div>
    </template>
</div>

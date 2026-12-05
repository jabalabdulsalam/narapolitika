@props(['name', 'side' => 'left', 'title' => null])

{{-- Open with $dispatch('open-sheet', '{{ $name }}') --}}
<div
    x-data="{ open: false, name: @js($name) }"
    x-on:open-sheet.window="if ($event.detail === name || $event.detail?.name === name) open = true"
    x-on:close-sheet.window="open = false"
    x-on:keydown.escape.window="open = false"
>
    <template x-teleport="body">
        <div x-show="open" x-cloak class="fixed inset-0 z-50">
            <div x-show="open" x-transition.opacity class="fixed inset-0 bg-black/50" x-on:click="open = false"></div>
            <div
                x-show="open"
                x-trap.noscroll.inert="open"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="{{ $side === 'left' ? '-translate-x-full' : 'translate-x-full' }}"
                x-transition:enter-end="translate-x-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="translate-x-0"
                x-transition:leave-end="{{ $side === 'left' ? '-translate-x-full' : 'translate-x-full' }}"
                role="dialog"
                aria-modal="true"
                @if ($title) aria-label="{{ $title }}" @endif
                {{ $attributes->class([
                    'fixed inset-y-0 z-50 flex h-full w-3/4 max-w-sm flex-col gap-4 bg-background shadow-lg',
                    'left-0 border-r' => $side === 'left',
                    'right-0 border-l' => $side === 'right',
                ]) }}
            >
                {{ $slot }}
                <button type="button" x-on:click="open = false" class="absolute top-4 right-4 rounded-xs opacity-70 transition-opacity hover:opacity-100 focus-visible:ring-[3px] focus-visible:ring-ring/50 outline-none" aria-label="Tutup">
                    <x-ui.icon name="x" />
                </button>
            </div>
        </div>
    </template>
</div>

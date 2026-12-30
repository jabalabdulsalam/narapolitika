{{-- Drag handle for wire:sort lists; keyboard users reorder with the arrow buttons instead. --}}
<span wire:sort:handle title="Seret untuk mengurutkan" aria-hidden="true" {{ $attributes->class('flex size-8 shrink-0 cursor-grab touch-none items-center justify-center rounded-md text-muted-foreground hover:bg-accent active:cursor-grabbing') }}>
    <x-ui.icon name="grip-vertical" />
</span>

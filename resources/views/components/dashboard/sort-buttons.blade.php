@props(['id', 'index', 'count', 'label', 'action' => 'move'])

{{-- Keyboard-friendly reorder: each button sends the target zero-based position. --}}
<x-ui.button variant="ghost" size="icon" class="size-8" wire:click="{{ $action }}({{ $id }}, {{ $index - 1 }})" :disabled="$index === 0" aria-label="Naikkan {{ $label }}">
    <x-ui.icon name="arrow-up" />
</x-ui.button>
<x-ui.button variant="ghost" size="icon" class="size-8" wire:click="{{ $action }}({{ $id }}, {{ $index + 1 }})" :disabled="$index === $count - 1" aria-label="Turunkan {{ $label }}">
    <x-ui.icon name="arrow-down" />
</x-ui.button>

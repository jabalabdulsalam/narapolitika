{{--
    Shows toasts from session('toast') and from browser events:
    Livewire: $this->dispatch('toast', message: 'Tersimpan.', type: 'success');
--}}
@php
    $initial = session('toast');
@endphp

<div
    x-data="{
        toasts: [],
        add(detail) {
            const toast = { id: Date.now() + Math.random(), message: detail.message, type: detail.type ?? 'default' };
            this.toasts.push(toast);
            setTimeout(() => this.remove(toast.id), 4000);
        },
        remove(id) { this.toasts = this.toasts.filter(t => t.id !== id) },
    }"
    x-init="@if ($initial) add(@js(is_array($initial) ? $initial : ['message' => $initial])) @endif"
    x-on:toast.window="add($event.detail)"
    aria-live="polite"
    class="pointer-events-none fixed right-4 bottom-4 z-[60] flex w-full max-w-sm flex-col gap-2"
>
    <template x-for="toast in toasts" x-bind:key="toast.id">
        <div
            x-transition
            class="pointer-events-auto flex items-start gap-3 rounded-lg border bg-popover p-4 text-sm text-popover-foreground shadow-lg"
            x-bind:class="{ 'text-destructive': toast.type === 'error', 'text-success': toast.type === 'success' }"
            role="status"
        >
            <span class="flex-1" x-text="toast.message"></span>
            <button type="button" x-on:click="remove(toast.id)" class="opacity-70 hover:opacity-100" aria-label="Tutup">
                <x-ui.icon name="x" />
            </button>
        </div>
    </template>
</div>

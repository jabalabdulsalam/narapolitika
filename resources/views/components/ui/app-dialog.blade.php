{{-- Single host for $store.dialog: styled confirm/prompt/alert used by wire:confirm and the editor. --}}
<div
    x-data
    x-show="$store.dialog.open"
    x-cloak
    x-on:keydown.escape.window="$store.dialog.open && $store.dialog.finish(false)"
    class="fixed inset-0 z-[110] flex items-center justify-center p-4"
>
    <div x-show="$store.dialog.open" x-transition.opacity class="fixed inset-0 bg-black/50" x-on:click="$store.dialog.finish(false)"></div>

    <form
        x-show="$store.dialog.open"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-end="opacity-0 scale-95"
        x-trap.noscroll.inert="$store.dialog.open"
        x-on:submit.prevent="$store.dialog.finish(true)"
        :role="$store.dialog.mode === 'confirm' ? 'alertdialog' : 'dialog'"
        aria-modal="true"
        aria-labelledby="app-dialog-message"
        class="relative z-10 grid w-full max-w-md gap-5 rounded-xl border bg-background p-6 shadow-lg"
    >
        <div class="flex gap-4">
            <div
                class="flex size-10 shrink-0 items-center justify-center rounded-full"
                :class="$store.dialog.destructive ? 'bg-destructive/10 text-destructive' : 'bg-muted text-foreground'"
            >
                <x-ui.icon name="circle-alert" class="size-5" x-show="$store.dialog.destructive || $store.dialog.mode === 'alert'" />
                <x-ui.icon name="info" class="size-5" x-show="! $store.dialog.destructive && $store.dialog.mode !== 'alert'" />
            </div>
            <div class="grid min-w-0 flex-1 gap-3 pt-2">
                <p id="app-dialog-message" class="text-sm leading-6 font-medium whitespace-pre-line" x-text="$store.dialog.message"></p>
                <template x-if="$store.dialog.mode === 'prompt'">
                    <x-ui.input x-model="$store.dialog.value" x-bind:placeholder="$store.dialog.placeholder" aria-labelledby="app-dialog-message" />
                </template>
            </div>
        </div>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <x-ui.button variant="outline" x-show="$store.dialog.mode !== 'alert'" x-on:click="$store.dialog.finish(false)">Batal</x-ui.button>
            <button
                type="submit"
                class="inline-flex h-9 items-center justify-center rounded-md px-4 text-sm font-medium shadow-xs transition-colors outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                :class="$store.dialog.destructive ? 'bg-destructive text-white hover:bg-destructive/90' : 'bg-primary text-primary-foreground hover:bg-primary/90'"
                x-text="$store.dialog.confirmLabel"
            ></button>
        </div>
    </form>
</div>

<x-ui.card>
    <x-ui.card.header>
        <x-ui.card.title>Lupa kata sandi</x-ui.card.title>
        <x-ui.card.description>Masukkan email akun Anda. Kami akan mengirim tautan untuk mengatur ulang kata sandi.</x-ui.card.description>
    </x-ui.card.header>
    <x-ui.card.content class="grid gap-4">
        @if ($status)
            <x-ui.alert variant="success">{{ $status }}</x-ui.alert>
        @endif
        <form wire:submit="sendResetLink" class="grid gap-4">
            <div class="grid gap-2">
                <x-ui.label for="email">Email</x-ui.label>
                <x-ui.input id="email" type="email" wire:model="email" autocomplete="email" autofocus required :invalid="$errors->has('email')" />
                <x-ui.field-error for="email" />
            </div>
            <x-ui.button type="submit" class="w-full" wire:loading.attr="disabled">Kirim tautan</x-ui.button>
        </form>
        <a href="{{ route('login') }}" wire:navigate class="text-center text-sm text-muted-foreground underline-offset-4 hover:underline">Kembali ke halaman masuk</a>
    </x-ui.card.content>
</x-ui.card>

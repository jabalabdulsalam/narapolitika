<x-ui.card>
    <x-ui.card.header>
        <x-ui.card.title>Atur ulang kata sandi</x-ui.card.title>
        <x-ui.card.description>Buat kata sandi baru untuk akun Anda.</x-ui.card.description>
    </x-ui.card.header>
    <x-ui.card.content>
        <form wire:submit="resetPassword" class="grid gap-4">
            <div class="grid gap-2">
                <x-ui.label for="email">Email</x-ui.label>
                <x-ui.input id="email" type="email" wire:model="email" autocomplete="email" required :invalid="$errors->has('email')" />
                <x-ui.field-error for="email" />
            </div>
            <div class="grid gap-2">
                <x-ui.label for="password">Kata sandi baru</x-ui.label>
                <x-ui.input id="password" type="password" wire:model="password" autocomplete="new-password" required :invalid="$errors->has('password')" />
                <x-ui.field-error for="password" />
            </div>
            <div class="grid gap-2">
                <x-ui.label for="password_confirmation">Ulangi kata sandi</x-ui.label>
                <x-ui.input id="password_confirmation" type="password" wire:model="password_confirmation" autocomplete="new-password" required />
            </div>
            <x-ui.button type="submit" class="w-full" wire:loading.attr="disabled">Simpan kata sandi</x-ui.button>
        </form>
    </x-ui.card.content>
</x-ui.card>

<x-ui.card class="shadow-sm">
    <x-ui.card.header class="text-center">
        <x-ui.card.title class="text-xl">Masuk ke dasbor</x-ui.card.title>
        <x-ui.card.description>Untuk redaksi, wartawan, dan kontributor.</x-ui.card.description>
    </x-ui.card.header>
    <x-ui.card.content>
        <form wire:submit="login" class="grid gap-4">
            <div class="grid gap-2">
                <x-ui.label for="email">Email</x-ui.label>
                <x-ui.input id="email" type="email" wire:model="email" autocomplete="email" autofocus required :invalid="$errors->has('email')" />
                <x-ui.field-error for="email" />
                @if ($unverified && Route::has('contributors.verification.resend-form'))
                    <a href="{{ route('contributors.verification.resend-form') }}" class="text-sm underline underline-offset-4">Kirim ulang tautan verifikasi</a>
                @endif
            </div>
            <div class="grid gap-2">
                <div class="flex items-center justify-between">
                    <x-ui.label for="password">Kata sandi</x-ui.label>
                    <a href="{{ route('password.request') }}" wire:navigate class="text-sm text-muted-foreground underline-offset-4 hover:underline">Lupa kata sandi?</a>
                </div>
                <x-ui.input id="password" type="password" wire:model="password" autocomplete="current-password" required :invalid="$errors->has('password')" />
                <x-ui.field-error for="password" />
            </div>
            <x-ui.label>
                <x-ui.checkbox wire:model="remember" />
                Ingat saya
            </x-ui.label>
            <x-ui.button type="submit" class="w-full" wire:loading.attr="disabled">
                <x-ui.icon name="loader" class="animate-spin" wire:loading wire:target="login" />
                Masuk
            </x-ui.button>
        </form>
        <div class="my-6 flex items-center gap-3 text-xs text-muted-foreground">
            <span class="h-px flex-1 bg-border"></span>
            Belum punya akun?
            <span class="h-px flex-1 bg-border"></span>
        </div>
        <x-ui.button variant="outline" :href="route('contributors.register')" class="w-full">
            Daftar sebagai kontributor
        </x-ui.button>
        <p class="mt-2 text-center text-xs text-muted-foreground">Kirim tulisan opini. Akun ditinjau admin sebelum aktif.</p>
    </x-ui.card.content>
</x-ui.card>

@use('App\Livewire\Dashboard\Profile\Index')

<div class="grid max-w-3xl grid-cols-1 gap-6">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight">Profil</h1>
        <p class="text-muted-foreground">Nama, foto, jabatan, dan bio tampil di halaman penulis. Email tidak ditampilkan.</p>
    </div>

    <x-ui.card>
        <x-ui.card.header><x-ui.card.title>Data diri</x-ui.card.title></x-ui.card.header>
        <x-ui.card.content>
            <form wire:submit="saveProfile" class="grid gap-4">
                <div class="flex items-center gap-4">
                    @if ($this->avatar)
                        <img src="{{ $this->avatar->variantUrl('square') }}" alt="" class="size-16 rounded-full object-cover">
                    @else
                        <span class="flex size-16 items-center justify-center rounded-full bg-muted"><x-ui.icon name="user" class="size-6 text-muted-foreground" /></span>
                    @endif
                    <x-ui.button variant="outline" size="sm" x-on:click="$dispatch('open-media-picker', { target: 'avatar' })">
                        <x-ui.icon name="image" />
                        {{ $this->avatar ? 'Ganti foto' : 'Pilih foto' }}
                    </x-ui.button>
                    @if ($this->avatar)
                        <x-ui.button variant="ghost" size="sm" wire:click="$set('avatarId', null)">Hapus</x-ui.button>
                    @endif
                </div>
                <x-ui.field-error for="avatarId" />
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <x-ui.label for="profile-name">Nama</x-ui.label>
                        <x-ui.input id="profile-name" wire:model="name" :invalid="$errors->has('name')" />
                        <x-ui.field-error for="name" />
                    </div>
                    <div class="grid gap-2">
                        <x-ui.label for="profile-position">Jabatan</x-ui.label>
                        <x-ui.input id="profile-position" wire:model="position" :invalid="$errors->has('position')" />
                        <x-ui.field-error for="position" />
                    </div>
                </div>
                <div class="grid gap-2">
                    <x-ui.label for="profile-bio">Bio</x-ui.label>
                    <x-ui.textarea id="profile-bio" wire:model="bio" rows="4" :invalid="$errors->has('bio')" />
                    <x-ui.field-error for="bio" />
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @foreach (Index::SOCIAL_FIELDS as $key => $label)
                        <div class="grid gap-2" wire:key="social-{{ $key }}">
                            <x-ui.label for="social-{{ $key }}">{{ $label }}</x-ui.label>
                            <x-ui.input id="social-{{ $key }}" wire:model="socials.{{ $key }}" placeholder="https://…" :invalid="$errors->has('socials.'.$key)" />
                            <x-ui.field-error :for="'socials.'.$key" />
                        </div>
                    @endforeach
                </div>
                <div>
                    <x-ui.button type="submit">Simpan profil</x-ui.button>
                </div>
            </form>
        </x-ui.card.content>
    </x-ui.card>

    <x-ui.card>
        <x-ui.card.header><x-ui.card.title>Kata sandi</x-ui.card.title></x-ui.card.header>
        <x-ui.card.content>
            <form wire:submit="updatePassword" class="grid gap-4 sm:max-w-sm">
                <div class="grid gap-2">
                    <x-ui.label for="current-password">Kata sandi saat ini</x-ui.label>
                    <x-ui.input id="current-password" type="password" wire:model="currentPassword" autocomplete="current-password" :invalid="$errors->has('currentPassword')" />
                    <x-ui.field-error for="currentPassword" />
                </div>
                <div class="grid gap-2">
                    <x-ui.label for="new-password">Kata sandi baru</x-ui.label>
                    <x-ui.input id="new-password" type="password" wire:model="password" autocomplete="new-password" :invalid="$errors->has('password')" />
                    <x-ui.field-error for="password" />
                </div>
                <div class="grid gap-2">
                    <x-ui.label for="password-confirmation">Konfirmasi kata sandi baru</x-ui.label>
                    <x-ui.input id="password-confirmation" type="password" wire:model="passwordConfirmation" autocomplete="new-password" />
                </div>
                <div>
                    <x-ui.button type="submit">Ubah kata sandi</x-ui.button>
                </div>
            </form>
        </x-ui.card.content>
    </x-ui.card>

    <livewire:dashboard.media.picker />
</div>

@use('App\Livewire\Dashboard\Settings\Index')

<form wire:submit="save" class="grid max-w-3xl gap-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Pengaturan</h1>
            <p class="text-muted-foreground">Identitas situs, kontak, media sosial, dan info penerbit.</p>
        </div>
        <x-ui.button type="submit">
            <x-ui.icon name="loader" class="animate-spin" wire:loading wire:target="save" />
            Simpan
        </x-ui.button>
    </div>

    <x-ui.card>
        <x-ui.card.header><x-ui.card.title>Identitas</x-ui.card.title></x-ui.card.header>
        <x-ui.card.content class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2">
                <x-ui.label for="site-name">Nama situs</x-ui.label>
                <x-ui.input id="site-name" wire:model="siteName" :invalid="$errors->has('siteName')" />
                <x-ui.field-error for="siteName" />
            </div>
            <div class="grid gap-2">
                <x-ui.label for="site-tagline">Slogan</x-ui.label>
                <x-ui.input id="site-tagline" wire:model="siteTagline" :invalid="$errors->has('siteTagline')" />
                <x-ui.field-error for="siteTagline" />
            </div>
            @foreach (['logo' => ['Logo', $this->logo], 'favicon' => ['Favicon', $this->favicon]] as $target => [$label, $media])
                <div class="grid gap-2" wire:key="setting-{{ $target }}">
                    <x-ui.label>{{ $label }}</x-ui.label>
                    <div class="flex items-center gap-3">
                        @if ($media)
                            <img src="{{ $media->url() }}" alt="" class="h-10 max-w-40 rounded border object-contain p-1">
                        @endif
                        <x-ui.button variant="outline" size="sm" x-on:click="$dispatch('open-media-picker', { target: '{{ $target }}' })">
                            <x-ui.icon name="image" />
                            {{ $media ? 'Ganti' : 'Pilih' }}
                        </x-ui.button>
                        @if ($media)
                            <x-ui.button variant="ghost" size="sm" wire:click="$set('{{ $target }}MediaId', null)">Hapus</x-ui.button>
                        @endif
                    </div>
                </div>
            @endforeach
            <div class="grid gap-2">
                <x-ui.label for="primary-color">Warna utama</x-ui.label>
                <div class="flex gap-2">
                    <input type="color" x-bind:value="$wire.primaryColor" x-on:input="$wire.primaryColor = $event.target.value" class="h-9 w-12 cursor-pointer rounded-md border bg-transparent p-1" aria-label="Pilih warna utama">
                    <x-ui.input id="primary-color" wire:model="primaryColor" :invalid="$errors->has('primaryColor')" />
                </div>
                <x-ui.field-error for="primaryColor" />
            </div>
            <div class="grid gap-2">
                <x-ui.label for="font-family">Font</x-ui.label>
                <x-ui.select id="font-family" wire:model="fontFamily" :invalid="$errors->has('fontFamily')">
                    @foreach ($fonts as $font)
                        <option value="{{ $font }}">{{ $font }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.field-error for="fontFamily" />
            </div>
        </x-ui.card.content>
    </x-ui.card>

    @foreach ([
        'contact' => ['Kontak', Index::CONTACT_FIELDS],
        'socials' => ['Media sosial', Index::SOCIAL_FIELDS],
        'publisher' => ['Penerbit', Index::PUBLISHER_FIELDS],
    ] as $group => [$heading, $fields])
        <x-ui.card wire:key="settings-{{ $group }}">
            <x-ui.card.header><x-ui.card.title>{{ $heading }}</x-ui.card.title></x-ui.card.header>
            <x-ui.card.content class="grid gap-4 sm:grid-cols-2">
                @foreach ($fields as $key => $label)
                    <div class="grid gap-2" wire:key="{{ $group }}-{{ $key }}">
                        <x-ui.label for="{{ $group }}-{{ $key }}">{{ $label }}</x-ui.label>
                        <x-ui.input id="{{ $group }}-{{ $key }}" wire:model="{{ $group }}.{{ $key }}" :placeholder="$group === 'socials' ? 'https://…' : null" :invalid="$errors->has($group.'.'.$key)" />
                        <x-ui.field-error :for="$group.'.'.$key" />
                    </div>
                @endforeach
            </x-ui.card.content>
        </x-ui.card>
    @endforeach

    <livewire:dashboard.media.picker />
</form>

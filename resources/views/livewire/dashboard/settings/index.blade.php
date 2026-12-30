@use('App\Livewire\Dashboard\Settings\Index')

<form wire:submit="save" class="grid max-w-3xl gap-6">
    <div class="sticky top-14 z-30 -mx-4 -mt-4 flex flex-wrap items-center justify-between gap-4 border-b bg-background/95 px-4 py-4 backdrop-blur md:-mx-6 md:-mt-6 md:px-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Pengaturan</h1>
            <p class="text-muted-foreground">Identitas, kontak, media sosial, penerbit, dan footer.</p>
        </div>
        <div class="flex items-center gap-3">
            <span wire:dirty class="text-sm text-muted-foreground">Ada perubahan yang belum disimpan</span>
            <x-ui.button type="submit">
                <x-ui.icon name="loader" class="animate-spin" wire:loading wire:target="save" />
                Simpan
            </x-ui.button>
        </div>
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
        </x-ui.card.content>
    </x-ui.card>

    @foreach ([
        'contact' => ['Kontak', Index::CONTACT_FIELDS],
        'socials' => ['Media sosial', Index::SOCIAL_FIELDS],
        'publisher' => ['Penerbit', Index::PUBLISHER_FIELDS],
        'footerTitles' => ['Judul menu footer', Index::FOOTER_TITLE_FIELDS],
    ] as $group => [$heading, $fields])
        <x-ui.card wire:key="settings-{{ $group }}">
            <x-ui.card.header>
                <x-ui.card.title>{{ $heading }}</x-ui.card.title>
                @if ($group === 'footerTitles')
                    <x-ui.card.description>
                        Kosongkan untuk memakai judul bawaan. Tautan di tiap kolom diatur di halaman
                        <a href="{{ route('dashboard.menus.index') }}" wire:navigate class="font-medium text-foreground underline underline-offset-4">Menu</a>.
                    </x-ui.card.description>
                @endif
            </x-ui.card.header>
            <x-ui.card.content @class(['grid gap-4', 'sm:grid-cols-3' => $group === 'footerTitles', 'sm:grid-cols-2' => $group !== 'footerTitles'])>
                @foreach ($fields as $key => $label)
                    <div class="grid gap-2" wire:key="{{ $group }}-{{ $key }}">
                        <x-ui.label for="{{ $group }}-{{ $key }}">{{ $label }}</x-ui.label>
                        <x-ui.input id="{{ $group }}-{{ $key }}" wire:model="{{ $group }}.{{ $key }}" :placeholder="match ($group) { 'socials' => 'https://…', 'footerTitles' => App\Enums\MenuLocation::from($key)->defaultFooterTitle(), default => null }" :invalid="$errors->has($group.'.'.$key)" />
                        <x-ui.field-error :for="$group.'.'.$key" />
                    </div>
                @endforeach
            </x-ui.card.content>
        </x-ui.card>
    @endforeach

    <livewire:dashboard.media.picker />
</form>

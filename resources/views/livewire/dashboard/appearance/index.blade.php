@use('App\Enums\ThemeOptionType')

<div class="grid max-w-3xl grid-cols-1 gap-6">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight">Tampilan</h1>
        <p class="text-muted-foreground">Pilih tema situs publik dan atur warna, font, serta tata letaknya.</p>
    </div>

    <x-ui.card>
        <x-ui.card.header>
            <x-ui.card.title>Tema</x-ui.card.title>
            <x-ui.card.description>Tema yang aktif dipakai di seluruh situs publik.</x-ui.card.description>
        </x-ui.card.header>
        <x-ui.card.content class="grid gap-3">
            <x-ui.field-error for="theme" />
            @foreach ($themes as $theme)
                <div wire:key="theme-{{ $theme->slug }}" class="flex flex-wrap items-center justify-between gap-4 rounded-lg border p-4">
                    <div class="grid gap-1">
                        <div class="flex items-center gap-2">
                            <span class="font-medium">{{ $theme->name }}</span>
                            @if ($theme->version)
                                <span class="text-xs text-muted-foreground">v{{ $theme->version }}</span>
                            @endif
                            @if ($theme->slug === $activeTheme->slug)
                                <x-ui.badge variant="success">Aktif</x-ui.badge>
                            @endif
                        </div>
                        @if ($theme->description)
                            <p class="text-sm text-muted-foreground">{{ $theme->description }}</p>
                        @endif
                    </div>
                    @if ($theme->slug !== $activeTheme->slug)
                        <x-ui.button variant="outline" size="sm" wire:click="activate('{{ $theme->slug }}')" wire:confirm="Aktifkan tema {{ $theme->name }}?">
                            Aktifkan
                        </x-ui.button>
                    @endif
                </div>
            @endforeach
        </x-ui.card.content>
    </x-ui.card>

    <form wire:submit="save">
        <x-ui.card>
            <x-ui.card.header>
                <x-ui.card.title>Pengaturan tema {{ $activeTheme->name }}</x-ui.card.title>
            </x-ui.card.header>
            <x-ui.card.content class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                @forelse ($activeTheme->options as $option)
                    <div class="grid content-start gap-2" wire:key="option-{{ $activeTheme->slug }}-{{ $option->key }}">
                        @switch($option->type)
                            @case(ThemeOptionType::Color)
                                <x-ui.label for="option-{{ $option->key }}">{{ $option->label }}</x-ui.label>
                                <div class="flex gap-2">
                                    <input type="color" x-bind:value="$wire.options['{{ $option->key }}']" x-on:input="$wire.options['{{ $option->key }}'] = $event.target.value" class="h-9 w-12 cursor-pointer rounded-md border bg-transparent p-1" aria-label="Pilih {{ strtolower($option->label) }}">
                                    <x-ui.input id="option-{{ $option->key }}" wire:model="options.{{ $option->key }}" :invalid="$errors->has('options.'.$option->key)" />
                                </div>
                                @break
                            @case(ThemeOptionType::Font)
                                <x-ui.label for="option-{{ $option->key }}">{{ $option->label }}</x-ui.label>
                                <x-ui.select id="option-{{ $option->key }}" wire:model="options.{{ $option->key }}" :invalid="$errors->has('options.'.$option->key)">
                                    @foreach ($fonts as $font)
                                        <option value="{{ $font }}">{{ $font }}</option>
                                    @endforeach
                                </x-ui.select>
                                @break
                            @case(ThemeOptionType::Select)
                                <x-ui.label for="option-{{ $option->key }}">{{ $option->label }}</x-ui.label>
                                <x-ui.select id="option-{{ $option->key }}" wire:model="options.{{ $option->key }}" :invalid="$errors->has('options.'.$option->key)">
                                    @foreach ($option->choices as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </x-ui.select>
                                @break
                            @case(ThemeOptionType::Boolean)
                                <label class="flex items-center gap-3 pt-6 text-sm font-medium">
                                    <x-ui.switch wire:model="options.{{ $option->key }}" />
                                    {{ $option->label }}
                                </label>
                                @break
                            @default
                                <x-ui.label for="option-{{ $option->key }}">{{ $option->label }}</x-ui.label>
                                <x-ui.input id="option-{{ $option->key }}" wire:model="options.{{ $option->key }}" :invalid="$errors->has('options.'.$option->key)" />
                        @endswitch
                        <x-ui.field-error :for="'options.'.$option->key" />
                    </div>
                @empty
                    <p class="text-sm text-muted-foreground sm:col-span-2">Tema ini tidak memiliki pengaturan.</p>
                @endforelse
            </x-ui.card.content>
            @if ($activeTheme->options)
                <x-ui.card.footer class="justify-end">
                    <x-ui.button type="submit">
                        <x-ui.icon name="loader" class="animate-spin" wire:loading wire:target="save" />
                        Simpan
                    </x-ui.button>
                </x-ui.card.footer>
            @endif
        </x-ui.card>
    </form>
</div>

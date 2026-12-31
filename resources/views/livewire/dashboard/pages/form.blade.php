<form wire:submit="save" class="grid grid-cols-1 gap-6">
    <x-dashboard.sticky-header>
        <h1 class="text-2xl font-semibold tracking-tight">{{ $page ? 'Edit halaman' : 'Tambah halaman' }}</h1>
        <div class="flex items-center gap-2">
            <span wire:dirty class="text-sm text-muted-foreground">Belum disimpan</span>
            <x-ui.button variant="outline" :href="route('dashboard.pages.index')" wire:navigate>Batal</x-ui.button>
            <x-ui.button type="submit">
                <x-ui.icon name="loader" class="animate-spin" wire:loading wire:target="save" />
                Simpan
            </x-ui.button>
        </div>
    </x-dashboard.sticky-header>

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="grid gap-6">
            <div class="grid gap-2">
                <x-ui.label for="title">Judul</x-ui.label>
                <x-ui.input id="title" wire:model="title" class="h-11 text-lg" :invalid="$errors->has('title')" />
                <x-ui.field-error for="title" />
            </div>
            <div class="grid gap-2">
                <x-ui.label>Konten</x-ui.label>
                <x-dashboard.rich-editor wire:key="page-editor-{{ $page?->id ?? 'new' }}" :content="$content" model="content" />
                <x-ui.field-error for="content" />
            </div>
        </div>

        <div class="grid gap-6">
            <x-ui.card>
                <x-ui.card.content class="grid gap-4">
                    <div class="grid gap-2">
                        <x-ui.label for="slug">Alamat</x-ui.label>
                        <x-ui.input id="slug" wire:model="slug" placeholder="Otomatis dari judul" :invalid="$errors->has('slug')" />
                        <x-ui.field-error for="slug" />
                    </div>
                    <div class="grid gap-2">
                        <x-ui.label for="template">Template</x-ui.label>
                        <x-ui.select id="template" wire:model="template">
                            @foreach ($templates as $templateOption)
                                <option value="{{ $templateOption->value }}">{{ $templateOption->label() }}</option>
                            @endforeach
                        </x-ui.select>
                        <x-ui.field-error for="template" />
                    </div>
                    <x-ui.label>
                        <x-ui.switch wire:model="isPublished" />
                        Terbitkan
                    </x-ui.label>
                </x-ui.card.content>
            </x-ui.card>

            <x-ui.card>
                <x-ui.card.header><x-ui.card.title>SEO</x-ui.card.title></x-ui.card.header>
                <x-ui.card.content class="grid gap-4">
                    <div class="grid gap-2">
                        <x-ui.label for="meta-title">Judul SEO</x-ui.label>
                        <x-ui.input id="meta-title" wire:model="metaTitle" maxlength="70" :invalid="$errors->has('metaTitle')" />
                        <x-ui.field-error for="metaTitle" />
                    </div>
                    <div class="grid gap-2">
                        <x-ui.label for="meta-description">Deskripsi SEO</x-ui.label>
                        <x-ui.textarea id="meta-description" wire:model="metaDescription" rows="3" maxlength="160" :invalid="$errors->has('metaDescription')" />
                        <x-ui.field-error for="metaDescription" />
                    </div>
                </x-ui.card.content>
            </x-ui.card>
        </div>
    </div>

    <livewire:dashboard.media.picker />
</form>

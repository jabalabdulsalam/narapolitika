@use('App\Enums\ArticleStatus')

<div class="grid grid-cols-1 gap-6" @if ($this->canAutosave) wire:poll.30s="autosave" @endif>
    <x-dashboard.sticky-header>
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">{{ $article ? 'Edit artikel' : 'Tulis artikel' }}</h1>
            <p class="flex items-center gap-2 text-muted-foreground">
                @if ($article)
                    <x-ui.badge :variant="$article->status->badgeVariant()">{{ $article->status->label() }}</x-ui.badge>
                @endif
                <span x-data="{ time: null }" x-on:autosaved.window="time = $event.detail.time" x-show="time" x-cloak class="text-sm">
                    Tersimpan otomatis pukul <span x-text="time"></span>
                </span>
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <span wire:dirty class="text-sm text-muted-foreground">Belum disimpan</span>
            @if ($article)
                <x-ui.button variant="outline" :href="route('dashboard.articles.preview', $article)" target="_blank">
                    <x-ui.icon name="eye" />
                    Pratinjau
                </x-ui.button>
            @endif
            <x-ui.button :variant="$this->canAutosave ? 'outline' : 'default'" wire:click="save" wire:loading.attr="disabled" wire:target="save">
                <x-ui.icon name="loader" class="animate-spin" wire:loading wire:target="save" />
                {{ $this->canAutosave ? 'Simpan draf' : 'Simpan perubahan' }}
            </x-ui.button>
            @if ($this->canAutosave)
                @if (auth()->user()->can('review', App\Models\Article::class))
                    <x-ui.button wire:click="publishNow" wire:confirm="Terbitkan artikel ini sekarang?" wire:loading.attr="disabled" wire:target="publishNow">
                        <x-ui.icon name="circle-check" />
                        Terbitkan
                    </x-ui.button>
                @else
                    <x-ui.button wire:click="submit" wire:loading.attr="disabled" wire:target="submit">
                        <x-ui.icon name="send" />
                        Ajukan untuk ditinjau
                    </x-ui.button>
                @endif
            @elseif ($article?->status === ArticleStatus::Pending && auth()->user()->can('review', App\Models\Article::class))
                <x-ui.button :href="route('dashboard.reviews.index', ['article' => $article->id])" wire:navigate variant="secondary">
                    <x-ui.icon name="clipboard-check" />
                    Tinjau
                </x-ui.button>
            @endif
        </div>
    </x-dashboard.sticky-header>

    @if ($this->rejection)
        <x-ui.alert variant="destructive" title="Artikel perlu revisi{{ $this->rejection->user ? ' oleh '.$this->rejection->user->name : '' }}">
            <p class="whitespace-pre-line">{{ $this->rejection->note }}</p>
            <p class="mt-1">Perbaiki lalu ajukan kembali.</p>
        </x-ui.alert>
    @endif

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="grid gap-6">
            <div class="grid gap-2" x-data="{ length: 0, ideal: {{ \App\Livewire\Forms\ArticleForm::TITLE_IDEAL_LENGTH }}, max: {{ \App\Livewire\Forms\ArticleForm::TITLE_MAX_LENGTH }} }" x-init="length = $refs.title.value.length">
                <x-ui.label for="title">Judul</x-ui.label>
                <x-ui.input id="title" x-ref="title" x-on:input="length = $event.target.value.length" wire:model.blur="form.title" class="h-11 text-lg" aria-describedby="title-length" :invalid="$errors->has('form.title')" />
                <p id="title-length" role="status" class="flex items-start gap-1.5 text-sm" x-bind:class="length > max ? 'text-destructive' : (length > ideal ? 'text-amber-600 dark:text-amber-400' : 'text-muted-foreground')">
                    <x-ui.icon name="circle-alert" class="mt-0.5 size-4 shrink-0" x-show="length > ideal" x-cloak />
                    <span x-show="length <= ideal" x-text="`${length}/${ideal} karakter. Judul ideal maksimal ${ideal} karakter.`"></span>
                    <span x-show="length > ideal && length <= max" x-cloak x-text="`Judul agak panjang (${length} karakter). Usahakan maksimal ${ideal} karakter agar tidak terpotong di hasil pencarian Google.`"></span>
                    <span x-show="length > max" x-cloak x-text="`Judul terlalu panjang (${length} karakter). Maksimal ${max} karakter, artikel tidak bisa disimpan sebelum dipendekkan.`"></span>
                </p>
                <x-ui.field-error for="form.title" />
            </div>

            <div class="grid gap-2">
                <x-ui.label for="slug">Slug</x-ui.label>
                <x-ui.input id="slug" wire:model.blur="form.slug" :disabled="$this->slugLocked" :invalid="$errors->has('form.slug')" />
                @if ($this->slugLocked)
                    <p class="text-sm text-muted-foreground">Slug terkunci karena artikel sudah terbit. Hanya admin yang dapat mengubahnya.</p>
                @else
                    <p class="text-sm text-muted-foreground">Dibuat otomatis dari judul. Boleh diubah.</p>
                @endif
                <x-ui.field-error for="form.slug" />
            </div>

            <div class="grid gap-2">
                <x-ui.label for="excerpt">Ringkasan</x-ui.label>
                <x-ui.textarea id="excerpt" wire:model="form.excerpt" rows="2" :invalid="$errors->has('form.excerpt')" />
                <p class="text-sm text-muted-foreground">Tampil di daftar berita dan dipakai sebagai deskripsi SEO bila Deskripsi SEO kosong.</p>
                <x-ui.field-error for="form.excerpt" />
            </div>

            <div class="grid gap-2">
                <x-ui.label>Konten</x-ui.label>
                <x-dashboard.rich-editor wire:key="editor-{{ $article?->id ?? 'new' }}" :content="$form->content" :article-links="true" />
                <x-ui.field-error for="form.content" />
            </div>
        </div>

        <div class="grid gap-6">
            <x-ui.card>
                <x-ui.card.header><x-ui.card.title>Kategori</x-ui.card.title></x-ui.card.header>
                <x-ui.card.content class="grid gap-4">
                    <div class="grid gap-2">
                        <x-ui.label for="category">Kategori utama</x-ui.label>
                        <x-ui.select id="category" wire:model="form.categoryId" :invalid="$errors->has('form.categoryId')">
                            <option value="">Pilih kategori</option>
                            @foreach ($this->categoryOptions as $option)
                                <option value="{{ $option['id'] }}">{{ $option['label'] }}</option>
                            @endforeach
                        </x-ui.select>
                        <x-ui.field-error for="form.categoryId" />
                    </div>
                    <fieldset class="grid gap-2">
                        <legend class="mb-2 text-sm font-medium">Kategori tambahan</legend>
                        <div class="grid max-h-48 gap-2 overflow-y-auto">
                            @foreach ($this->categoryOptions as $option)
                                <x-ui.label wire:key="extra-category-{{ $option['id'] }}" class="font-normal">
                                    <x-ui.checkbox wire:model="form.additionalCategoryIds" value="{{ $option['id'] }}" />
                                    {{ $option['label'] }}
                                </x-ui.label>
                            @endforeach
                        </div>
                        <x-ui.field-error for="form.additionalCategoryIds.*" />
                    </fieldset>
                </x-ui.card.content>
            </x-ui.card>

            <x-ui.card>
                <x-ui.card.header><x-ui.card.title>Tag</x-ui.card.title></x-ui.card.header>
                <x-ui.card.content
                    class="grid gap-2"
                    x-data="{
                        tags: $wire.entangle('form.tags'),
                        draft: '',
                        add() {
                            const name = this.draft.trim().replace(/,$/, '').trim();
                            if (name && ! this.tags.some(t => t.toLowerCase() === name.toLowerCase())) this.tags.push(name);
                            this.draft = '';
                        },
                    }"
                >
                    <div class="flex flex-wrap gap-1.5" x-show="tags.length">
                        <template x-for="(tag, index) in tags" x-bind:key="tag">
                            <x-ui.badge variant="secondary">
                                <span x-text="tag"></span>
                                <button type="button" x-on:click="tags.splice(index, 1)" class="rounded-sm hover:text-destructive" x-bind:aria-label="'Hapus tag ' + tag">
                                    <x-ui.icon name="x" class="size-3" />
                                </button>
                            </x-ui.badge>
                        </template>
                    </div>
                    <x-ui.input
                        x-model="draft"
                        x-on:keydown.enter.prevent="add()"
                        x-on:keydown.comma.prevent="add()"
                        x-on:blur="add()"
                        list="tag-suggestions"
                        placeholder="Ketik tag lalu Enter"
                        aria-label="Tambah tag"
                    />
                    <datalist id="tag-suggestions">
                        @foreach ($this->tagSuggestions as $suggestion)
                            <option value="{{ $suggestion }}"></option>
                        @endforeach
                    </datalist>
                    <x-ui.field-error for="form.tags" />
                    <x-ui.field-error for="form.tags.*" />
                </x-ui.card.content>
            </x-ui.card>

            <x-ui.card>
                <x-ui.card.header><x-ui.card.title>Gambar utama</x-ui.card.title></x-ui.card.header>
                <x-ui.card.content class="grid gap-4">
                    @if ($this->featuredMedia)
                        <img src="{{ $this->featuredMedia->variantUrl('landscape') }}" alt="{{ $this->featuredMedia->alt }}" class="aspect-[320/222] w-full rounded-md border object-cover">
                        <div class="flex gap-2">
                            <x-ui.button variant="outline" size="sm" x-on:click="$dispatch('open-media-picker', { target: 'featured' })">Ganti</x-ui.button>
                            <x-ui.button variant="ghost" size="sm" wire:click="removeFeaturedMedia">Hapus</x-ui.button>
                        </div>
                    @else
                        <x-ui.button variant="outline" x-on:click="$dispatch('open-media-picker', { target: 'featured' })">
                            <x-ui.icon name="image" />
                            Pilih gambar
                        </x-ui.button>
                    @endif
                    <x-ui.field-error for="form.featuredMediaId" />
                    <div class="grid gap-2">
                        <x-ui.label for="image-caption">Keterangan</x-ui.label>
                        <x-ui.input id="image-caption" wire:model="form.imageCaption" :invalid="$errors->has('form.imageCaption')" />
                        <x-ui.field-error for="form.imageCaption" />
                    </div>
                    <div class="grid gap-2">
                        <x-ui.label for="image-credit">Kredit</x-ui.label>
                        <x-ui.input id="image-credit" wire:model="form.imageCredit" placeholder="Foto: …" :invalid="$errors->has('form.imageCredit')" />
                        <x-ui.field-error for="form.imageCredit" />
                    </div>
                </x-ui.card.content>
            </x-ui.card>

            <x-ui.card>
                <x-ui.card.header>
                    <x-ui.card.title>SEO</x-ui.card.title>
                    <x-ui.card.description>Kosongkan untuk memakai judul dan ringkasan.</x-ui.card.description>
                </x-ui.card.header>
                <x-ui.card.content class="grid gap-4">
                    <div class="grid gap-2">
                        <x-ui.label for="meta-title">Judul SEO</x-ui.label>
                        <x-ui.input id="meta-title" wire:model="form.metaTitle" maxlength="70" :invalid="$errors->has('form.metaTitle')" />
                        <x-ui.field-error for="form.metaTitle" />
                    </div>
                    <div class="grid gap-2">
                        <x-ui.label for="meta-description">Deskripsi SEO</x-ui.label>
                        <x-ui.textarea id="meta-description" wire:model="form.metaDescription" rows="3" maxlength="160" :invalid="$errors->has('form.metaDescription')" />
                        <x-ui.field-error for="form.metaDescription" />
                    </div>
                </x-ui.card.content>
            </x-ui.card>
        </div>
    </div>

    <livewire:dashboard.media.picker />
    <livewire:dashboard.articles.article-picker />
</div>

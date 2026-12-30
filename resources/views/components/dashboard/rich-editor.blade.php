@props(['content' => '', 'model' => 'form.content', 'articleLinks' => false])

@php
    $buttons = [
        ['action' => 'bold', 'icon' => 'bold', 'label' => 'Tebal'],
        ['action' => 'italic', 'icon' => 'italic', 'label' => 'Miring'],
        ['action' => 'heading2', 'icon' => 'heading-2', 'label' => 'Subjudul'],
        ['action' => 'heading3', 'icon' => 'heading-3', 'label' => 'Subjudul kecil'],
        ['action' => 'bulletList', 'icon' => 'list', 'label' => 'Daftar berbutir'],
        ['action' => 'orderedList', 'icon' => 'list-ordered', 'label' => 'Daftar bernomor'],
        ['action' => 'blockquote', 'icon' => 'quote', 'label' => 'Kutipan'],
        ['action' => 'link', 'icon' => 'link', 'label' => 'Tautan'],
        ['action' => 'image', 'icon' => 'image', 'label' => 'Gambar'],
        ['action' => 'youtube', 'icon' => 'youtube', 'label' => 'Video YouTube'],
    ];

    if ($articleLinks) {
        $buttons[] = ['action' => 'articleLink', 'icon' => 'newspaper', 'label' => 'Tautkan berita'];
        $buttons[] = ['action' => 'readAlso', 'icon' => 'book-open', 'label' => 'Sisipkan Baca Juga'];
    }
@endphp

<div
    wire:ignore
    x-data="richEditor({ content: @js($content), model: @js($model) })"
    x-on:media-selected.window="if ($event.detail.target === 'editor') insertImage($event.detail)"
    @if ($articleLinks) x-on:article-selected.window="handleArticleSelected($event.detail)" @endif
    {{ $attributes->class('overflow-clip rounded-md border border-input shadow-xs focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/50') }}
>
    <div role="toolbar" aria-label="Format teks" class="sticky top-14 z-20 flex flex-wrap items-center gap-0.5 border-b bg-muted p-1 md:top-[calc(3.5rem+var(--sticky-header-height,0px))]">
        @foreach ($buttons as $button)
            <button
                type="button"
                x-on:click="run(@js($button['action']))"
                x-bind:aria-pressed="isActive(@js($button['action']))"
                x-bind:class="isActive(@js($button['action'])) && 'bg-accent text-accent-foreground'"
                class="inline-flex size-8 items-center justify-center rounded-md text-muted-foreground outline-none hover:bg-accent hover:text-accent-foreground focus-visible:ring-[3px] focus-visible:ring-ring/50"
                title="{{ $button['label'] }}"
                aria-label="{{ $button['label'] }}"
            >
                <x-ui.icon :name="$button['icon']" />
            </button>
        @endforeach
        <div class="mx-1 h-5 w-px bg-border"></div>
        <button type="button" x-on:click="run('undo')" class="inline-flex size-8 items-center justify-center rounded-md text-muted-foreground outline-none hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring/50" title="Urungkan" aria-label="Urungkan">
            <x-ui.icon name="undo" />
        </button>
        <button type="button" x-on:click="run('redo')" class="inline-flex size-8 items-center justify-center rounded-md text-muted-foreground outline-none hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring/50" title="Ulangi" aria-label="Ulangi">
            <x-ui.icon name="redo" />
        </button>
    </div>
    <div x-ref="editor" class="article-content min-h-96 px-4 py-3"></div>
</div>

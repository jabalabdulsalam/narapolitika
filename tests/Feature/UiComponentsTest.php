<?php

use Illuminate\Support\Facades\Blade;

test('every ui component renders', function (string $template, string $expected) {
    expect(Blade::render($template))->toContain($expected);
})->with([
    'button' => ['<x-ui.button variant="outline" size="sm">Simpan</x-ui.button>', 'Simpan'],
    'button link' => ['<x-ui.button href="/x">Tautan</x-ui.button>', 'href="/x"'],
    'input' => ['<x-ui.input name="judul" :invalid="true" />', 'aria-invalid="true"'],
    'textarea' => ['<x-ui.textarea name="isi">teks</x-ui.textarea>', 'teks'],
    'select' => ['<x-ui.select><option>A</option></x-ui.select>', '<option>A</option>'],
    'checkbox' => ['<x-ui.checkbox name="c" />', 'type="checkbox"'],
    'switch' => ['<x-ui.switch name="s" />', 'role="switch"'],
    'label' => ['<x-ui.label for="a">Label</x-ui.label>', 'Label'],
    'card' => ['<x-ui.card><x-ui.card.header><x-ui.card.title>Judul</x-ui.card.title><x-ui.card.description>Desk</x-ui.card.description></x-ui.card.header><x-ui.card.content>Isi</x-ui.card.content><x-ui.card.footer>Kaki</x-ui.card.footer></x-ui.card>', 'Kaki'],
    'badge' => ['<x-ui.badge variant="success">Terbit</x-ui.badge>', 'Terbit'],
    'table' => ['<x-ui.table><tbody><tr><td>Sel</td></tr></tbody></x-ui.table>', 'Sel'],
    'dialog' => ['<x-ui.dialog name="hapus" title="Hapus?">Yakin?</x-ui.dialog>', 'Hapus?'],
    'dropdown' => ['<x-ui.dropdown><x-slot:trigger><button>Buka</button></x-slot:trigger><x-ui.dropdown.label>Akun</x-ui.dropdown.label><x-ui.dropdown.separator /><x-ui.dropdown.item href="/p">Profil</x-ui.dropdown.item></x-ui.dropdown>', 'role="menuitem"'],
    'tabs' => ['<x-ui.tabs default="a"><x-ui.tabs.list><x-ui.tabs.trigger value="a">A</x-ui.tabs.trigger></x-ui.tabs.list><x-ui.tabs.content value="a">Panel</x-ui.tabs.content></x-ui.tabs>', 'role="tabpanel"'],
    'toaster' => ['<x-ui.toaster />', 'aria-live="polite"'],
    'alert' => ['<x-ui.alert variant="destructive" title="Gagal">Pesan</x-ui.alert>', 'role="alert"'],
    'skeleton' => ['<x-ui.skeleton class="h-4" />', 'animate-pulse'],
    'sheet' => ['<x-ui.sheet name="nav">Navigasi</x-ui.sheet>', 'Navigasi'],
    'breadcrumb' => ['<x-ui.breadcrumb :items="[[\'label\' => \'Dasbor\', \'url\' => \'/d\'], [\'label\' => \'Artikel\']]" />', 'aria-current="page"'],
    'empty state' => ['<x-ui.empty-state title="Belum ada data" />', 'Belum ada data'],
    'icon' => ['<x-ui.icon name="check" />', '<svg'],
]);

test('ui components escape user content', function () {
    $html = Blade::render('<x-ui.badge>{{ $text }}</x-ui.badge>', ['text' => '<script>alert(1)</script>']);

    expect($html)->toContain('&lt;script&gt;')->not->toContain('<script>alert(1)</script>');
});

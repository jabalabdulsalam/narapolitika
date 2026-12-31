<?php

use App\Enums\PageTemplate;
use App\Livewire\Dashboard\Pages\Form;
use App\Models\Page;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

test('admins can create a page with sanitized content', function () {
    Livewire::actingAs($this->admin)
        ->test(Form::class)
        ->set('title', 'Tentang Kami')
        ->set('content', '<p>Profil</p><script>alert(1)</script>')
        ->set('template', 'default')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('dashboard.pages.index'));

    expect(Page::where('title', 'Tentang Kami')->sole())
        ->slug->toBe('tentang-kami')
        ->content->toBe('<p>Profil</p>')
        ->template->toBe(PageTemplate::Default);
});

test('a page slug cannot use a word taken by a route', function (string $field, string $value) {
    Livewire::actingAs($this->admin)
        ->test(Form::class)
        ->set('title', 'Halaman')
        ->set($field, $value)
        ->call('save')
        ->assertHasErrors('slug');

    expect(Page::where('title', 'Halaman')->exists())->toBeFalse();
})->with([
    'explicit slug' => ['slug', 'dashboard'],
    'slug generated from the title' => ['title', 'News'],
]);

<?php

use App\Livewire\Dashboard\Media\Index;
use App\Livewire\Dashboard\Media\Picker;
use App\Models\Article;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('public');
});

test('uploading an image stores it under a random name and generates WebP variants', function () {
    $author = User::factory()->reporter()->create();

    Livewire::actingAs($author)
        ->test(Index::class)
        ->set('uploads', [UploadedFile::fake()->image('foto-saya.jpg', 1600, 900)])
        ->assertHasNoErrors();

    $media = Media::sole();

    expect($media)
        ->user_id->toBe($author->id)
        ->width->toBe(1600)
        ->height->toBe(900)
        ->path->not->toContain('foto-saya')
        ->path->toEndWith('.webp')
        ->mime->toBe('image/webp')
        ->and(array_keys($media->variants))->toEqualCanonicalizing(['large', 'landscape', 'square', 'portrait']);

    Storage::disk('public')->assertExists([$media->path, ...array_values($media->variants)]);
    [$width, $height] = getimagesizefromstring(Storage::disk('public')->get($media->variants['landscape']));
    expect([$width, $height])->toBe([640, 444]);
});

test('uploads reject SVG files and files larger than 4 MB', function (UploadedFile $file) {
    Livewire::actingAs(User::factory()->reporter()->create())
        ->test(Index::class)
        ->set('uploads', [$file])
        ->assertHasErrors('uploads.0');

    expect(Media::count())->toBe(0);
})->with([
    'svg' => fn () => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'),
    'too large' => fn () => UploadedFile::fake()->image('besar.jpg')->size(4097),
]);

test('authors only see their own media', function () {
    $author = User::factory()->reporter()->create();
    $own = Media::factory()->for($author)->create(['alt' => 'Milik saya']);
    Media::factory()->create(['alt' => 'Milik orang lain']);

    Livewire::actingAs($author)
        ->test(Index::class)
        ->assertSee('Milik saya')
        ->assertDontSee('Milik orang lain');
});

test('an author cannot edit or delete another user\'s media', function (string $method) {
    $foreign = Media::factory()->create();

    Livewire::actingAs(User::factory()->reporter()->create())
        ->test(Index::class)
        ->call($method, $foreign->id)
        ->assertNotFound();

    expect($foreign->fresh())->not->toBeNull();
})->with(['edit', 'delete']);

test('deleting media removes the original file and its variants', function () {
    $author = User::factory()->reporter()->create();
    $media = Media::factory()->for($author)->create([
        'path' => 'media/a.jpg',
        'variants' => ['square' => 'media/a-square.webp'],
    ]);
    Storage::disk('public')->put('media/a.jpg', 'x');
    Storage::disk('public')->put('media/a-square.webp', 'x');

    Livewire::actingAs($author)->test(Index::class)->call('delete', $media->id);

    expect(Media::count())->toBe(0);
    Storage::disk('public')->assertMissing(['media/a.jpg', 'media/a-square.webp']);
});

test('the picker opens its dialog by name so the dialog component recognises the event', function () {
    Livewire::actingAs(User::factory()->reporter()->create())
        ->test(Picker::class)
        ->call('open', 'logo')
        ->assertDispatched('open-dialog', name: 'media-picker');
});

test('the picker cannot select another user\'s media', function () {
    Livewire::actingAs(User::factory()->reporter()->create())
        ->test(Picker::class)
        ->call('open', 'featured')
        ->call('select', Media::factory()->create()->id)
        ->assertNotFound()
        ->assertNotDispatched('media-selected');
});

test('the library can be searched by alt text and filtered to images missing alt text', function () {
    $admin = User::factory()->admin()->create();
    Media::factory()->create(['alt' => 'Bupati meresmikan jembatan']);
    Media::factory()->create(['alt' => 'Pasar murah']);
    Media::factory()->create(['alt' => null, 'credit' => 'Foto tanpa alt']);

    Livewire::actingAs($admin)
        ->test(Index::class)
        ->set('search', 'jembatan')
        ->assertSee('Bupati meresmikan jembatan')
        ->assertDontSee('Pasar murah')
        ->set('search', '')
        ->set('missingAlt', true)
        ->assertSee('Tanpa teks alternatif')
        ->assertDontSee('Pasar murah');
});

test('the convert command replaces non-WebP originals and rewrites inline references to them', function () {
    $image = UploadedFile::fake()->image('lama.jpg', 800, 600);
    Storage::disk('public')->put('media/wp/lama.jpg', file_get_contents($image->getRealPath()));
    $media = Media::factory()->create(['path' => 'media/wp/lama.jpg', 'mime' => 'image/jpeg']);
    $sharingFile = Media::factory()->create(['path' => 'media/wp/lama.jpg', 'mime' => 'image/jpeg']);
    $missing = Media::factory()->create(['path' => 'media/wp/hilang.png', 'mime' => 'image/png']);
    $article = Article::factory()->create(['content' => '<p><img src="/storage/media/wp/lama.jpg"></p>']);

    $this->artisan('media:convert-webp')->assertSuccessful();

    expect($media->fresh())
        ->path->toBe('media/wp/lama.webp')
        ->mime->toBe('image/webp')
        ->width->toBe(800)
        ->and($sharingFile->fresh()->path)->toBe('media/wp/lama.webp')
        ->and($missing->fresh()->path)->toBe('media/wp/hilang.png')
        ->and($article->fresh()->content)->toBe('<p><img src="/storage/media/wp/lama.webp"></p>');
    expect(getimagesizefromstring(Storage::disk('public')->get('media/wp/lama.webp'))['mime'])->toBe('image/webp');
    Storage::disk('public')->assertMissing('media/wp/lama.jpg');
});

test('uploads go to the configured media disk', function () {
    config(['filesystems.media' => 'r2']);
    Storage::fake('r2');

    Livewire::actingAs(User::factory()->reporter()->create())
        ->test(Index::class)
        ->set('uploads', [UploadedFile::fake()->image('foto.jpg', 800, 600)])
        ->assertHasNoErrors();

    $media = Media::sole();
    expect($media->disk)->toBe('r2');
    Storage::disk('r2')->assertExists([$media->path, ...array_values($media->variants)]);
});

test('the move command copies every file to the new disk and rewrites media rows and inline references', function () {
    Storage::fake('r2', ['url' => 'https://media.portal.test']);
    Storage::disk('public')->put('media/wp/a.webp', 'a');
    Storage::disk('public')->put('media/wp/tanpa-baris.jpg', 'b');
    $media = Media::factory()->create(['disk' => 'public', 'path' => 'media/wp/a.webp']);
    $absolute = Storage::disk('public')->url('media/wp/a.webp');
    $article = Article::factory()->create(['content' => "<p><img src=\"/storage/media/wp/tanpa-baris.jpg\"><img src=\"{$absolute}\"><a href=\"https://luar.test/storage/x\">x</a></p>"]);

    $this->artisan('media:move public r2')->assertSuccessful();

    Storage::disk('r2')->assertExists(['media/wp/a.webp', 'media/wp/tanpa-baris.jpg']);
    Storage::disk('public')->assertExists('media/wp/a.webp');
    expect($media->fresh()->disk)->toBe('r2')
        ->and($media->fresh()->url())->toBe('https://media.portal.test/media/wp/a.webp')
        ->and($article->fresh()->content)->toBe('<p><img src="https://media.portal.test/media/wp/tanpa-baris.jpg"><img src="https://media.portal.test/media/wp/a.webp"><a href="https://luar.test/storage/x">x</a></p>');
});

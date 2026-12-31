<?php

use App\Enums\ArticleStatus;
use App\Livewire\Dashboard\Articles\Form;
use App\Models\Article;
use App\Models\Category;
use App\Models\Media;
use App\Models\Tag;
use App\Models\User;
use Livewire\Livewire;

test('an author can create a draft with categories, tags, and sanitized content', function () {
    $author = User::factory()->reporter()->create();
    $primary = Category::factory()->create();
    $extra = Category::factory()->create();
    $existingTag = Tag::factory()->create(['name' => 'Pemilu', 'slug' => 'pemilu']);

    Livewire::actingAs($author)
        ->test(Form::class)
        ->set('form.title', 'Debat Calon Gubernur Digelar Malam Ini')
        ->set('form.content', '<p>Isi berita.</p><script>alert(1)</script>')
        ->set('form.categoryId', (string) $primary->id)
        ->set('form.additionalCategoryIds', [(string) $primary->id, (string) $extra->id])
        ->set('form.tags', ['pemilu', 'Debat Publik'])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('dashboard.articles.edit', Article::sole()));

    $article = Article::sole();

    expect($article)
        ->author_id->toBe($author->id)
        ->status->toBe(ArticleStatus::Draft)
        ->slug->toBe('debat-calon-gubernur-digelar-malam-ini')
        ->content->toBe('<p>Isi berita.</p>')
        ->and($article->categories->pluck('id')->all())->toBe([$extra->id])
        ->and($article->tags->pluck('name')->sort()->values()->all())->toBe(['Debat Publik', 'Pemilu'])
        ->and(Tag::count())->toBe(2)
        ->and($article->tags->pluck('id'))->toContain($existingTag->id);
});

test('the title and main category are required', function () {
    Livewire::actingAs(User::factory()->reporter()->create())
        ->test(Form::class)
        ->call('save')
        ->assertHasErrors(['form.title' => 'required', 'form.categoryId' => 'required'])
        ->assertSee('judul wajib diisi.');

    expect(Article::count())->toBe(0);
});

test('a duplicate title gets a unique slug', function () {
    $category = Category::factory()->create();
    Article::factory()->create(['slug' => 'banjir-rob']);

    Livewire::actingAs(User::factory()->reporter()->create())
        ->test(Form::class)
        ->set('form.title', 'Banjir Rob')
        ->set('form.categoryId', (string) $category->id)
        ->call('save')
        ->assertHasNoErrors();

    expect(Article::latest('id')->first()->slug)->toBe('banjir-rob-2');
});

test('an author cannot use another user\'s media as the featured image', function () {
    $author = User::factory()->reporter()->create();
    $foreignMedia = Media::factory()->create();

    Livewire::actingAs($author)
        ->test(Form::class)
        ->set('form.title', 'Judul')
        ->set('form.categoryId', (string) Category::factory()->create()->id)
        ->set('form.featuredMediaId', $foreignMedia->id)
        ->call('save')
        ->assertHasErrors(['form.featuredMediaId' => 'exists']);

    expect(Article::count())->toBe(0);
});

test('an author gets 404 when editing an article written by someone else', function () {
    $this->actingAs(User::factory()->reporter()->create())
        ->get(route('dashboard.articles.edit', Article::factory()->create()))
        ->assertNotFound();
});

test('an author cannot edit their own article while it is pending review', function () {
    $author = User::factory()->reporter()->create();
    $article = Article::factory()->pending()->for($author, 'author')->create();

    $this->actingAs($author)
        ->get(route('dashboard.articles.edit', $article))
        ->assertForbidden();
});

test('an author keeps the slug of a previously published article', function () {
    $author = User::factory()->reporter()->create();
    $article = Article::factory()->for($author, 'author')->create([
        'slug' => 'slug-lama',
        'published_at' => now()->subDay(),
    ]);

    Livewire::actingAs($author)
        ->test(Form::class, ['article' => $article])
        ->set('form.slug', 'slug-baru')
        ->call('save')
        ->assertHasNoErrors();

    expect($article->fresh()->slug)->toBe('slug-lama');
});

test('an admin can change the slug of a published article and the old slug is kept for redirects', function () {
    $article = Article::factory()->published()->create(['slug' => 'slug-lama']);

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(Form::class, ['article' => $article])
        ->set('form.slug', 'slug-baru')
        ->call('save')
        ->assertHasNoErrors();

    expect($article->fresh()->slug)->toBe('slug-baru')
        ->and($article->slugRedirects()->pluck('old_slug')->all())->toBe(['slug-lama']);
});

test('autosave creates a draft once the form is valid and skips unchanged forms', function () {
    $author = User::factory()->reporter()->create();

    $component = Livewire::actingAs($author)
        ->test(Form::class)
        ->set('form.title', 'Draf otomatis')
        ->call('autosave')
        ->assertHasNoErrors();

    expect(Article::count())->toBe(0);

    $component->set('form.categoryId', (string) Category::factory()->create()->id)
        ->call('autosave')
        ->assertDispatched('autosaved');

    $article = Article::sole();

    $component->call('autosave')->assertNotDispatched('autosaved');

    expect($article->fresh()->updated_at->equalTo($article->updated_at))->toBeTrue();
});

test('autosave does not run for published articles', function () {
    $article = Article::factory()->published()->create(['title' => 'Asli']);

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(Form::class, ['article' => $article])
        ->set('form.title', 'Diubah')
        ->call('autosave')
        ->assertNotDispatched('autosaved');

    expect($article->fresh()->title)->toBe('Asli');
});

test('the preview of another author\'s article is forbidden', function () {
    $this->actingAs(User::factory()->reporter()->create())
        ->get(route('dashboard.articles.preview', Article::factory()->create()))
        ->assertForbidden();
});

test('the preview escapes the title and renders the stored content', function () {
    $author = User::factory()->reporter()->create();
    $article = Article::factory()->for($author, 'author')->create([
        'title' => '<script>alert("x")</script>Judul',
        'content' => '<p>Isi <strong>tebal</strong></p>',
    ]);

    $this->actingAs($author)
        ->get(route('dashboard.articles.preview', $article))
        ->assertOk()
        ->assertSee('&lt;script&gt;', false)
        ->assertDontSee('<script>alert("x")</script>', false)
        ->assertSee('<p>Isi <strong>tebal</strong></p>', false);
});

test('a headline longer than the maximum cannot be saved', function () {
    Livewire::actingAs(User::factory()->reporter()->create())
        ->test(Form::class)
        ->set('form.title', str_repeat('a', 121))
        ->set('form.categoryId', (string) Category::factory()->create()->id)
        ->call('save')
        ->assertHasErrors(['form.title' => 'max']);
});

test('an autosave and a submit racing on a new article produce one article', function (string $first, string $second) {
    $author = User::factory()->contributor()->create();
    $category = Category::factory()->create(['is_open_to_contributors' => true]);

    $component = Livewire::actingAs($author)
        ->test(Form::class)
        ->set('form.title', 'Opini tentang pemilu')
        ->set('form.content', '<p>Isi opini.</p>')
        ->set('form.categoryId', (string) $category->id);

    // Both requests leave the browser before either response returns, so both carry a snapshot without the article.
    $stale = clone $component;
    $component->call($first);
    $stale->call($second);

    expect(Article::sole()->status)->toBe(ArticleStatus::Pending);
})->with([
    'autosave lands first' => ['autosave', 'submit'],
    'submit lands first' => ['submit', 'autosave'],
]);

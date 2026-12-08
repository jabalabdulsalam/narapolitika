<?php

use App\Enums\PageTemplate;
use App\Models\Article;
use App\Models\ContactMessage;
use App\Models\EditorialGroup;
use App\Models\EditorialMember;
use App\Models\Page;
use App\Models\User;
use Database\Seeders\SettingSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(SettingSeeder::class);
});

test('an author page shows the public profile and published article count without the email', function () {
    $author = User::factory()->reporter()->create(['username' => 'rina', 'email' => 'rina@example.com', 'bio' => 'Wartawan politik.']);
    Article::factory()->published()->for($author, 'author')->count(2)->create();
    Article::factory()->draft()->for($author, 'author')->create();

    $this->get(route('authors.show', 'rina'))
        ->assertOk()
        ->assertDontSee('rina@example.com')
        ->assertInertia(fn (Assert $page) => $page
            ->component('Author/Show')
            ->where('author.bio', 'Wartawan politik.')
            ->where('author.articleCount', 2)
            ->missing('author.email'));
});

test('an approved contributor without articles has a profile with the contributor label', function () {
    User::factory()->contributor()->create(['username' => 'sari', 'email' => 'sari@example.com', 'bio' => 'Guru.']);

    $this->get(route('authors.show', 'sari'))
        ->assertOk()
        ->assertDontSee('sari@example.com')
        ->assertInertia(fn (Assert $page) => $page
            ->where('author.roleLabel', 'Kontributor')
            ->where('author.articleCount', 0)
            ->where('seo.robots', 'noindex, follow')
            ->missing('author.email'));
});

test('editors and admins are labelled as Redaksi', function (string $state) {
    User::factory()->{$state}()->create(['username' => 'red']);

    $this->get(route('authors.show', 'red'))->assertInertia(fn (Assert $page) => $page->where('author.roleLabel', 'Redaksi'));
})->with(['editor', 'admin']);

test('a profile with published articles is indexed', function () {
    $writer = User::factory()->reporter()->create(['username' => 'rina']);
    Article::factory()->published()->for($writer, 'author')->create();

    $this->get(route('authors.show', 'rina'))->assertInertia(fn (Assert $page) => $page
        ->where('author.roleLabel', 'Wartawan')
        ->where('seo.robots', null));
});

test('applicants awaiting approval have no public profile', function () {
    User::factory()->contributor()->pendingApproval()->create(['username' => 'calon']);

    $this->get(route('authors.show', 'calon'))->assertNotFound();
});

test('an inactive user is public only with published articles or an editorial membership', function () {
    User::factory()->reporter()->inactive()->create(['username' => 'lama']);
    $member = User::factory()->reporter()->inactive()->create(['username' => 'anggota']);
    EditorialMember::factory()->for(EditorialGroup::factory(), 'group')->create(['user_id' => $member->id]);
    $writer = User::factory()->reporter()->inactive()->create(['username' => 'penulis-lama']);
    Article::factory()->published()->for($writer, 'author')->create();

    $this->get(route('authors.show', 'lama'))->assertNotFound();
    $this->get(route('authors.show', 'anggota'))->assertOk();
    $this->get(route('authors.show', 'penulis-lama'))->assertOk();
});

test('a published static page renders; drafts and unknown slugs are 404', function () {
    Page::factory()->create(['slug' => 'tentang-kami', 'title' => 'Tentang Kami', 'is_published' => true, 'template' => PageTemplate::Default]);
    Page::factory()->create(['slug' => 'draf', 'is_published' => false, 'template' => PageTemplate::Default]);

    $this->get('/tentang-kami')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Page/Default')->where('page.title', 'Tentang Kami'));
    $this->get('/draf')->assertNotFound();
    $this->get('/tidak-ada')->assertNotFound();
});

test('the Redaksi page lists publisher info and editorial groups with links to authors', function () {
    $user = User::factory()->reporter()->create(['username' => 'pemred']);
    $group = EditorialGroup::factory()->create(['name' => 'Redaksi']);
    EditorialMember::factory()->for($group, 'group')->create(['name' => 'Budi', 'position' => 'Pemimpin Redaksi', 'user_id' => $user->id, 'sort_order' => 0]);
    EditorialMember::factory()->for($group, 'group')->create(['name' => 'Sari', 'position' => 'Redaktur', 'user_id' => null, 'sort_order' => 1]);

    $this->get(route('pages.redaksi'))->assertInertia(fn (Assert $page) => $page
        ->component('Page/Redaksi')
        ->where('publisher.company_name', 'PT Contoh Media Nusantara')
        ->where('groups.0.name', 'Redaksi')
        ->where('groups.0.members.0.authorUrl', route('authors.show', 'pemred', absolute: false))
        ->where('groups.0.members.1.authorUrl', null));
});

test('a page using the Kontak template redirects to the contact URL', function () {
    Page::factory()->create(['slug' => 'hubungi-kami', 'is_published' => true, 'template' => PageTemplate::Contact]);

    $this->get('/hubungi-kami')->assertRedirect(route('pages.contact'))->assertStatus(301);
});

test('the contact form stores a valid message', function () {
    $this->post(route('contact.store'), [
        'name' => 'Pembaca',
        'email' => 'pembaca@example.com',
        'subject' => 'Koreksi berita',
        'message' => 'Ada salah ketik.',
    ])->assertRedirect(route('pages.contact'));

    expect(ContactMessage::sole())->subject->toBe('Koreksi berita')->read_at->toBeNull();
});

test('the contact form validates required fields', function () {
    $this->post(route('contact.store'), [])->assertSessionHasErrors(['name', 'email', 'subject', 'message']);

    expect(ContactMessage::count())->toBe(0);
});

test('the contact honeypot silently drops bot submissions', function () {
    $this->post(route('contact.store'), [
        'name' => 'Bot',
        'email' => 'bot@example.com',
        'subject' => 'Promo',
        'message' => 'Spam',
        'website' => 'https://spam.example',
    ])->assertRedirect(route('pages.contact'));

    expect(ContactMessage::count())->toBe(0);
});

test('the contact form is limited to 5 submissions per minute', function () {
    $payload = ['name' => 'A', 'email' => 'a@example.com', 'subject' => 'S', 'message' => 'M'];

    foreach (range(1, 5) as $attempt) {
        $this->post(route('contact.store'), $payload)->assertRedirect();
    }

    $this->post(route('contact.store'), $payload)->assertTooManyRequests();
    expect(ContactMessage::count())->toBe(5);
});

test('unknown public URLs render the Inertia error page with the site layout', function () {
    Article::factory()->published()->create(['title' => 'Berita Terbaru Sekali']);

    $this->get('/news/tidak-ada')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Error')
            ->where('status', 404)
            ->where('latest.0.title', 'Berita Terbaru Sekali')
            ->has('layout.site'));
});

test('dashboard errors keep the default Laravel response', function () {
    $this->actingAs(User::factory()->reporter()->create())
        ->get(route('dashboard.categories.index'))
        ->assertForbidden()
        ->assertDontSee('data-page', false);
});

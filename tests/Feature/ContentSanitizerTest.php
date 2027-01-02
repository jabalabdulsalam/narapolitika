<?php

use App\Services\ContentSanitizer;

beforeEach(function () {
    config(['app.url' => 'https://portal.test']);
    $this->sanitizer = new ContentSanitizer;
});

test('it strips scripts, event handlers, and javascript links', function () {
    $clean = $this->sanitizer->sanitize('<p onclick="steal()">Hai<script>alert(1)</script> <a href="javascript:alert(1)">x</a></p><style>p{}</style>');

    expect($clean)
        ->not->toContain('script')
        ->not->toContain('onclick')
        ->not->toContain('javascript:')
        ->not->toContain('<style');
});

test('it keeps editor formatting and forces safe link rel', function () {
    $clean = $this->sanitizer->sanitize('<h2>Sub</h2><p><strong>a</strong> <em>b</em> <a href="https://contoh.id" target="_blank">c</a></p><ul><li>d</li></ul><blockquote>e</blockquote>');

    expect($clean)
        ->toContain('<h2>Sub</h2>')
        ->toContain('<strong>a</strong>')
        ->toContain('<ul><li>d</li></ul>')
        ->toContain('<blockquote>e</blockquote>')
        ->toContain('<a href="https://contoh.id" target="_blank" rel="noopener noreferrer nofollow">c</a>');
});

test('it keeps YouTube embeds and drops other iframes', function () {
    $clean = $this->sanitizer->sanitize(
        '<div data-youtube-video><iframe src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ" allowfullscreen="true"></iframe></div>'
        .'<iframe src="https://evil.example/embed/dQw4w9WgXcQ"></iframe>'
        .'<iframe src="https://www.youtube.com/watch?v=dQw4w9WgXcQ"></iframe>'
    );

    expect($clean)
        ->toContain('src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ"')
        ->not->toContain('evil.example')
        ->not->toContain('watch?v=')
        ->and(substr_count($clean, '<iframe'))->toBe(1);
});

test('it keeps images from the site and drops images from other hosts', function () {
    $clean = $this->sanitizer->sanitize(
        '<figure><img src="https://portal.test/storage/a.webp" alt="A" onerror="x()"><figcaption>Cap</figcaption></figure>'
        .'<img src="https://tracker.example/pixel.gif">'
    );

    expect($clean)
        ->toContain('<img src="https://portal.test/storage/a.webp" alt="A" />')
        ->toContain('<figcaption>Cap</figcaption>')
        ->not->toContain('onerror')
        ->not->toContain('tracker.example')
        ->and(substr_count($clean, '<img'))->toBe(1);
});

test('it keeps images from the media disk host', function () {
    config(['filesystems.media' => 'r2', 'filesystems.disks.r2.url' => 'https://media.portal.test']);

    expect((new ContentSanitizer)->sanitize('<img src="https://media.portal.test/media/a.webp">'))
        ->toBe('<img src="https://media.portal.test/media/a.webp" />');
});

test('internal links are followed and external links stay nofollow', function () {
    config(['app.url' => 'https://narapolitika.test']);

    $html = app(ContentSanitizer::class)->sanitize(
        '<p><a href="/news/a" target="_blank">A</a> <a href="https://narapolitika.test/news/b" rel="nofollow">B</a> <a href="https://luar.com">C</a> <a href="#bagian">D</a></p>'
    );

    expect($html)->toContain('<a href="/news/a">A</a>')
        ->toContain('<a href="https://narapolitika.test/news/b">B</a>')
        ->toContain('<a href="https://luar.com" rel="noopener noreferrer nofollow">C</a>')
        ->toContain('<a href="#bagian">D</a>');
});

test('protocol-relative links count as external', function () {
    expect(app(ContentSanitizer::class)->sanitize('<p><a href="//luar.com/x">x</a></p>'))
        ->toContain('rel="noopener noreferrer nofollow"');
});

test('read-also asides keep a numeric id and plain text only', function () {
    $html = app(ContentSanitizer::class)->sanitize(
        '<aside data-article-id="12"><strong>Judul</strong> lama</aside><aside data-article-id="abc">x</aside><aside>y</aside><aside data-article-id="0">z</aside>'
    );

    expect($html)->toBe('<aside data-article-id="12">Judul lama</aside>');
});

test('links to the www variant of the site host are internal', function (string $appUrl, string $href) {
    config(['app.url' => $appUrl]);

    expect(app(ContentSanitizer::class)->sanitize("<p><a href=\"{$href}\">x</a></p>"))->toBe("<p><a href=\"{$href}\">x</a></p>");
})->with([
    ['https://narapolitika.test', 'https://www.narapolitika.test/news/a'],
    ['https://www.narapolitika.test', 'https://narapolitika.test/news/a'],
]);

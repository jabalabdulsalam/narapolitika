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

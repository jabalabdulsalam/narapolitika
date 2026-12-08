<?php

use App\Models\Article;
use App\Services\ArticleContentRenderer;

test('headings get unique ids and build the table of contents', function () {
    $body = app(ArticleContentRenderer::class)->render(
        '<h2>Latar Belakang</h2><p>a</p><h3><strong>A &amp; B</strong></h3><h2>Latar Belakang</h2><h2>!!!</h2><h2>???</h2>'
    );

    expect($body->toc)->toBe([
        ['id' => 'latar-belakang', 'text' => 'Latar Belakang', 'level' => 2],
        ['id' => 'a-b', 'text' => 'A & B', 'level' => 3],
        ['id' => 'latar-belakang-2', 'text' => 'Latar Belakang', 'level' => 2],
        ['id' => 'bagian', 'text' => '!!!', 'level' => 2],
        ['id' => 'bagian-2', 'text' => '???', 'level' => 2],
    ])->and($body->html)->toContain('<h2 id="latar-belakang-2">Latar Belakang</h2>');
});

test('a single heading produces no table of contents', function () {
    expect(app(ArticleContentRenderer::class)->render('<h2>Satu</h2><p>x</p>')->toc)->toBe([]);
});

test('empty content renders to an empty body', function () {
    $body = app(ArticleContentRenderer::class)->render('');

    expect($body->html)->toBe('')->and($body->toc)->toBe([])->and($body->readAlsoIds)->toBe([]);
});

test('read-also blocks show published articles and drop the rest', function () {
    $live = Article::factory()->published()->create(['title' => 'Berita <Hidup>', 'slug' => 'berita-hidup']);
    $draft = Article::factory()->draft()->create();
    $future = Article::factory()->scheduled()->create(['published_at' => now()->addDay()]);

    $body = app(ArticleContentRenderer::class)->render(
        "<aside data-article-id=\"{$live->id}\">lama</aside><aside data-article-id=\"{$draft->id}\"></aside><aside data-article-id=\"{$future->id}\"></aside>"
    );

    expect($body->html)->toBe('<aside class="read-also"><span>Baca Juga:</span> <a href="/news/berita-hidup">Berita &lt;Hidup&gt;</a></aside>')
        ->and($body->readAlsoIds)->toBe([$live->id]);
});

test('content without headings or asides passes through intact', function () {
    $html = '<p>Teks <a href="https://luar.com" rel="noopener noreferrer nofollow">luar</a></p><figure><img src="/storage/a.webp" alt="x"><figcaption>Foto</figcaption></figure><div data-youtube-video=""><iframe src="https://www.youtube-nocookie.com/embed/abcdefg" width="640" height="480" allowfullscreen="true"></iframe></div>';

    expect(app(ArticleContentRenderer::class)->render($html)->html)->toBe($html);
});

test('internal links stored with nofollow before the change are followed on the public page', function () {
    $body = app(ArticleContentRenderer::class)->render('<p><a href="/news/lama" rel="noopener noreferrer nofollow">lama</a></p>');

    expect($body->html)->toBe('<p><a href="/news/lama">lama</a></p>');
});

test('content with headings and media survives the DOM round trip', function () {
    $media = '<figure><img src="/storage/a.webp" alt="x"><figcaption>Foto &amp; teks</figcaption></figure><div data-youtube-video=""><iframe src="https://www.youtube-nocookie.com/embed/abcdefg?start=5&amp;rel=0" width="640" height="480" allowfullscreen="true"></iframe></div>';

    expect(app(ArticleContentRenderer::class)->render('<h2>Satu</h2>'.$media)->html)->toBe('<h2 id="satu">Satu</h2>'.$media);
});

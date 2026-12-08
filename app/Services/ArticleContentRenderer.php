<?php

namespace App\Services;

use App\DTOs\Public\ArticleBodyData;
use App\Models\Article;
use Dom\Element;
use Dom\HTMLDocument;
use Illuminate\Support\Str;

class ArticleContentRenderer
{
    private const MIN_TOC_HEADINGS = 2;

    private const FALLBACK_HEADING_ID = 'bagian';

    public function __construct(
        private PublicArticleService $articles,
        private LinkRelNormalizer $links,
    ) {}

    /**
     * Adds heading anchors for the table of contents, fills "Baca Juga" blocks with live article links,
     * and normalizes link rel attributes.
     */
    public function render(string $html): ArticleBodyData
    {
        if (trim($html) === '' || (! str_contains($html, '<h') && ! str_contains($html, '<aside') && ! str_contains($html, '<a'))) {
            return new ArticleBodyData($html, [], []);
        }

        $document = HtmlFragment::parse($html);
        $toc = $this->anchorHeadings($document);
        $readAlsoIds = $this->renderReadAlso($document);
        // Content saved before internal links became followable still carries nofollow.
        $this->links->normalize($document);

        return new ArticleBodyData(
            html: HtmlFragment::toHtml($document),
            toc: count($toc) >= self::MIN_TOC_HEADINGS ? $toc : [],
            readAlsoIds: $readAlsoIds,
        );
    }

    /**
     * @return list<array{id: string, text: string, level: int}>
     */
    private function anchorHeadings(HTMLDocument $document): array
    {
        $toc = [];
        $used = [];

        foreach ($document->querySelectorAll('h2, h3') as $heading) {
            /** @var Element $heading */
            $text = trim((string) preg_replace('/\s+/', ' ', (string) $heading->textContent));
            $base = Str::slug($text) ?: self::FALLBACK_HEADING_ID;
            $id = $base;

            for ($suffix = 2; isset($used[$id]); $suffix++) {
                $id = "{$base}-{$suffix}";
            }

            $used[$id] = true;
            $heading->setAttribute('id', $id);
            $toc[] = ['id' => $id, 'text' => $text, 'level' => $heading->localName === 'h2' ? 2 : 3];
        }

        return $toc;
    }

    /**
     * @return list<int>
     */
    private function renderReadAlso(HTMLDocument $document): array
    {
        $asides = iterator_to_array($document->querySelectorAll('aside[data-article-id]'));

        if ($asides === []) {
            return [];
        }

        $ids = array_map(fn (Element $aside): int => (int) $aside->getAttribute('data-article-id'), $asides);
        $articles = $this->articles->query()->without(['category', 'featuredMedia'])->whereKey(array_unique($ids))->get(['id', 'slug', 'title'])->keyBy('id');
        $rendered = [];

        foreach ($asides as $index => $aside) {
            $article = $articles->get($ids[$index]);

            if (! $article instanceof Article) {
                $aside->remove();

                continue;
            }

            $aside->replaceWith($this->readAlsoBlock($document, $article));
            $rendered[] = $article->id;
        }

        return array_values(array_unique($rendered));
    }

    private function readAlsoBlock(HTMLDocument $document, Article $article): Element
    {
        $block = $document->createElement('aside');
        $block->setAttribute('class', 'read-also');

        $label = $document->createElement('span');
        $label->textContent = 'Baca Juga:';

        $link = $document->createElement('a');
        $link->setAttribute('href', route('articles.show', $article->slug, absolute: false));
        $link->textContent = $article->title;

        $block->append($label, ' ', $link);

        return $block;
    }
}

<?php

namespace App\DTOs\Public;

/**
 * Article content prepared for the public page.
 */
final readonly class ArticleBodyData
{
    /**
     * @param  list<array{id: string, text: string, level: int}>  $toc  Empty when there are fewer than two headings.
     * @param  list<int>  $readAlsoIds  Articles shown in "Baca Juga" blocks, in order of appearance.
     */
    public function __construct(
        public string $html,
        public array $toc,
        public array $readAlsoIds,
    ) {}
}

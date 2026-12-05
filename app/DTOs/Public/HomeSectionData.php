<?php

namespace App\DTOs\Public;

use App\Enums\SectionLayout;

final readonly class HomeSectionData
{
    /**
     * @param  list<ArticleCardData>  $items
     * @param  list<ArticleCardData>  $trending  Only filled for the feature layout.
     */
    public function __construct(
        public int $id,
        public string $title,
        public string $url,
        public SectionLayout $layout,
        public array $items,
        public array $trending = [],
    ) {}
}

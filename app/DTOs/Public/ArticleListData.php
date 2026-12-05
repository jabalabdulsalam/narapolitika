<?php

namespace App\DTOs\Public;

use App\Models\Article;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * One page of article cards with numbered pagination.
 */
final readonly class ArticleListData
{
    /**
     * @param  list<ArticleCardData>  $items
     * @param  list<array{label: string, url: string|null, active: bool}>  $links
     */
    public function __construct(
        public array $items,
        public int $currentPage,
        public int $lastPage,
        public int $total,
        public array $links,
    ) {}

    /**
     * @param  LengthAwarePaginator<int, Article>  $paginator
     */
    public static function fromPaginator(LengthAwarePaginator $paginator): self
    {
        return new self(
            items: collect($paginator->items())->map(fn (Article $article): ArticleCardData => ArticleCardData::fromModel($article))->values()->all(),
            currentPage: $paginator->currentPage(),
            lastPage: $paginator->lastPage(),
            total: $paginator->total(),
            links: collect($paginator->linkCollection())
                ->map(fn (array $link): array => [
                    'label' => match (true) {
                        str_contains($link['label'], 'pagination.previous') || str_contains($link['label'], '&laquo;') => 'Sebelumnya',
                        str_contains($link['label'], 'pagination.next') || str_contains($link['label'], '&raquo;') => 'Berikutnya',
                        default => strip_tags($link['label']),
                    },
                    'url' => $link['url'],
                    'active' => (bool) $link['active'],
                ])
                ->values()
                ->all(),
        );
    }
}

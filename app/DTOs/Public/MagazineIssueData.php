<?php

namespace App\DTOs\Public;

use App\Models\Article;
use App\Models\MagazineIssue;

/**
 * A magazine issue: the lead story, then the remaining articles grouped by category in editor order.
 */
final readonly class MagazineIssueData
{
    /**
     * @param  list<array{category: CategoryLinkData|null, articles: list<ArticleCardData>}>  $sections
     */
    public function __construct(
        public string $title,
        public string $period,
        public ?ArticleCardData $lead,
        public array $sections,
    ) {}

    /**
     * Expects `articles.category` and `articles.featuredMedia` to be loaded.
     */
    public static function fromModel(MagazineIssue $issue): self
    {
        $cards = $issue->articles->map(fn (Article $article): ArticleCardData => ArticleCardData::fromModel($article));

        return new self(
            title: $issue->title,
            period: $issue->periodLabel(),
            lead: $cards->first(),
            sections: $cards->skip(1)
                ->groupBy(fn (ArticleCardData $card): string => $card->category->url ?? '')
                ->map(fn ($group): array => ['category' => $group->first()->category, 'articles' => $group->values()->all()])
                ->values()
                ->all(),
        );
    }
}

<?php

namespace App\DTOs\Public;

use App\Enums\MagazineLayout;
use App\Models\Article;
use App\Models\MagazineIssue;
use Closure;

/**
 * A magazine issue laid out as a tabloid: page 1 is the uploaded cover (blank without one), then each article in editor order with its page template.
 */
final readonly class MagazineIssueData
{
    /**
     * @param  list<array{number: int, article: ArticleCardData, content: string, layout: string}>  $pages  Article pages, numbered from 2.
     */
    public function __construct(
        public string $title,
        public string $period,
        public ?ImageData $cover,
        public array $pages,
    ) {}

    /**
     * Expects `coverMedia`, `articles.category` and `articles.featuredMedia` to be loaded.
     *
     * @param  Closure(Article): string  $renderContent
     */
    public static function fromModel(MagazineIssue $issue, Closure $renderContent): self
    {
        $pages = $issue->articles->values()->map(fn (Article $article, int $index): array => [
            'number' => $index + 2,
            'article' => ArticleCardData::fromModel($article),
            'content' => $renderContent($article),
            'layout' => MagazineLayout::resolve(MagazineLayout::tryFrom((string) $article->pivot->layout), $index, $article->featuredMedia !== null)->value,
        ])->all();

        return new self(
            title: $issue->title,
            period: $issue->periodLabel(),
            cover: ImageData::fromMedia($issue->coverMedia, $issue->title),
            pages: $pages,
        );
    }
}

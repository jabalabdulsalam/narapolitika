<?php

namespace App\DTOs\Public;

use App\Models\MagazineIssue;

final readonly class MagazineIssueCardData
{
    public function __construct(
        public string $title,
        public string $url,
        public string $period,
        public int $articleCount,
        public ?ImageData $cover,
    ) {}

    /**
     * Expects `articles_count` and the first `articles.featuredMedia` to be loaded.
     */
    public static function fromModel(MagazineIssue $issue): self
    {
        $first = $issue->articles->first();

        return new self(
            title: $issue->title,
            url: route('magazines.show', $issue->slug, absolute: false),
            period: $issue->periodLabel(),
            articleCount: (int) $issue->articles_count,
            cover: $first ? ImageData::fromMedia($first->featuredMedia, $issue->title) : null,
        );
    }
}

<?php

namespace App\DTOs\Public;

use App\Models\MagazineIssue;

final readonly class MagazineIssueCardData
{
    public function __construct(
        public string $title,
        public ?string $headline,
        public string $url,
        public string $readUrl,
        public int $edition,
        public int $year,
        public string $period,
        public string $publishedDate,
        public int $articleCount,
        public ?ImageData $cover,
    ) {}

    /**
     * Expects `coverMedia`, `articles_count` and the first `articles.featuredMedia` to be loaded.
     */
    public static function fromModel(MagazineIssue $issue, int $edition): self
    {
        $lead = $issue->articles->first();

        return new self(
            title: $issue->title,
            headline: $lead?->title,
            url: route('magazines.show', $issue->slug, absolute: false),
            readUrl: route('magazines.read', $issue->slug, absolute: false),
            edition: $edition,
            year: $issue->week_start->year,
            period: $issue->periodLabel(),
            publishedDate: ($issue->published_at ?? $issue->period_end)->translatedFormat('d F Y'),
            articleCount: (int) $issue->articles_count,
            cover: ImageData::fromMedia($issue->coverMedia, $issue->title) ?? ImageData::fromMedia($lead?->featuredMedia, $issue->title),
        );
    }
}

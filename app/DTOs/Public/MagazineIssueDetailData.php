<?php

namespace App\DTOs\Public;

/**
 * The landing page of one issue: its card, the reader link, the articles in editor order, and other issues to browse.
 */
final readonly class MagazineIssueDetailData
{
    /**
     * @param  list<array{id: int, title: string, category: ?string}>  $contents
     * @param  list<MagazineIssueCardData>  $others
     */
    public function __construct(
        public MagazineIssueCardData $issue,
        public array $contents,
        public array $others,
    ) {}
}

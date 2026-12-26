<?php

namespace App\DTOs\Public;

final readonly class HomeData
{
    /**
     * @param  list<ArticleCardData>  $headlines
     * @param  list<ArticleCardData>  $latestNews
     * @param  list<ArticleCardData>  $trending
     * @param  list<ArticleCardData>  $recent
     * @param  list<HomeSectionData>  $sections
     * @param  list<TagLinkData>  $popularTags
     */
    public function __construct(
        public array $headlines,
        public array $latestNews,
        public array $trending,
        public array $recent,
        public string $recentUrl,
        public array $sections,
        public array $popularTags,
        public string $contributorUrl,
        public string $widgetsUrl,
    ) {}
}

<?php

namespace App\DTOs\Public;

/**
 * Data every public page needs for the header, navigation, sidebar, and footer.
 */
final readonly class LayoutData
{
    /**
     * @param  array<string, list<MenuItemData>>  $menus  Keyed by menu location.
     * @param  list<ArticleCardData>  $trending
     * @param  list<ArticleCardData>  $latest
     */
    public function __construct(
        public SiteData $site,
        public array $menus,
        public ?AdSlotData $headerAd,
        public ?AdSlotData $sidebarAd,
        public array $trending,
        public array $latest,
    ) {}
}

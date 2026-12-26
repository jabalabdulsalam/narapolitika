<?php

namespace App\Services;

use App\DTOs\HomepageSectionData;
use App\DTOs\Public\ArticleCardData;
use App\DTOs\Public\HomeData;
use App\DTOs\Public\HomeSectionData;
use App\Enums\HomepageSectionType;
use App\Enums\SectionLayout;
use App\Models\HomepageSection;

class HomepageService
{
    public const LATEST_NEWS_COUNT = 5;

    public const TRENDING_COUNT = 5;

    public const RECENT_COUNT = 10;

    public const POPULAR_TAG_COUNT = 12;

    public function __construct(
        private SortOrder $sortOrder,
        private PublicArticleService $articles,
        private PublicCacheService $cache,
    ) {}

    /**
     * Everything the public home page shows, in PRD order. Slider and Berita Terkini never repeat an article.
     */
    public function homeData(): HomeData
    {
        return $this->cache->remember('home', fn (): HomeData => $this->buildHomeData());
    }

    private function buildHomeData(): HomeData
    {
        $headlines = $this->articles->headlines();
        $latestNews = $this->articles->latest(self::LATEST_NEWS_COUNT, $this->ids($headlines));
        $recent = $this->articles->latest(self::RECENT_COUNT, [...$this->ids($headlines), ...$this->ids($latestNews)]);

        $sections = HomepageSection::query()
            ->where('is_active', true)
            ->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->with('category')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (HomepageSection $section): HomeSectionData => $this->sectionData($section))
            ->filter(fn (HomeSectionData $section): bool => $section->items !== [])
            ->values()
            ->all();

        return new HomeData(
            headlines: $headlines,
            latestNews: $latestNews,
            trending: $this->articles->trending(self::TRENDING_COUNT),
            recent: $recent,
            recentUrl: route('articles.index', absolute: false),
            sections: $sections,
            popularTags: $this->articles->popularTags(self::POPULAR_TAG_COUNT),
            contributorUrl: route('contributors.register', absolute: false),
            widgetsUrl: route('widgets', absolute: false),
        );
    }

    public function createSection(HomepageSectionData $data): HomepageSection
    {
        return HomepageSection::create([
            ...$this->attributes($data),
            'sort_order' => (int) HomepageSection::max('sort_order') + 1,
        ]);
    }

    public function updateSection(HomepageSection $section, HomepageSectionData $data): HomepageSection
    {
        $section->update($this->attributes($data));

        return $section;
    }

    public function deleteSection(HomepageSection $section): void
    {
        $section->delete();
    }

    public function moveSection(HomepageSection $section, int $direction): void
    {
        $this->sortOrder->move(HomepageSection::query()->orderBy('sort_order')->orderBy('id')->get(), $section, $direction);
    }

    /**
     * The feature layout shows one large card plus the section's limit of latest items, and a trending list.
     */
    private function sectionData(HomepageSection $section): HomeSectionData
    {
        $isFeature = $section->layout === SectionLayout::Feature;
        $items = $this->articles->inCategory($section->category, $section->item_limit + ($isFeature ? 1 : 0));

        return new HomeSectionData(
            id: $section->id,
            title: $section->title,
            url: route('categories.show', $section->category->slug, absolute: false),
            layout: $section->layout,
            items: $items,
            trending: $isFeature
                ? $this->articles->trending($section->item_limit, $this->articles->categoryTreeIds($section->category))
                : [],
        );
    }

    /**
     * @param  list<ArticleCardData>  $cards
     * @return list<int>
     */
    private function ids(array $cards): array
    {
        return array_map(fn (ArticleCardData $card): int => $card->id, $cards);
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(HomepageSectionData $data): array
    {
        return [
            'type' => HomepageSectionType::Category,
            'category_id' => $data->categoryId,
            'title' => $data->title,
            'layout' => $data->layout,
            'item_limit' => $data->itemLimit,
            'is_active' => $data->isActive,
        ];
    }
}

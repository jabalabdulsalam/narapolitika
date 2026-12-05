<?php

namespace App\Services;

use App\DTOs\Public\AdSlotData;
use App\DTOs\Public\LayoutData;
use App\DTOs\Public\MenuItemData;
use App\DTOs\Public\SiteData;
use App\Enums\AdPosition;
use App\Enums\MenuLocation;
use App\Models\Ad;
use App\Models\Media;
use App\Models\Menu;
use Illuminate\Database\Eloquent\Builder;

class PublicLayoutService
{
    public const SIDEBAR_TRENDING_COUNT = 7;

    public const SIDEBAR_LATEST_COUNT = 5;

    public function __construct(
        private SettingService $settings,
        private PublicArticleService $articles,
        private PublicCacheService $cache,
    ) {}

    public function layoutData(): LayoutData
    {
        return new LayoutData(
            site: $this->site(),
            menus: $this->cache->remember('menus', fn (): array => $this->menus()),
            headerAd: $this->cache->remember('ad:header', fn (): ?AdSlotData => $this->ad(AdPosition::Header)),
            sidebarAd: $this->cache->remember('ad:sidebar', fn (): ?AdSlotData => $this->ad(AdPosition::Sidebar)),
            trending: $this->cache->remember('sidebar:trending', fn (): array => $this->articles->trending(self::SIDEBAR_TRENDING_COUNT)),
            latest: $this->cache->remember('sidebar:latest', fn (): array => $this->articles->latest(self::SIDEBAR_LATEST_COUNT)),
        );
    }

    public function site(): SiteData
    {
        $logoId = $this->settings->get('logo_media_id');

        return new SiteData(
            name: (string) $this->settings->get('site_name', config('app.name')),
            tagline: $this->settings->get('site_tagline'),
            logoUrl: $logoId ? Media::find($logoId)?->url() : null,
            primaryColor: (string) $this->settings->get('primary_color', '#c8102e'),
            contact: (array) $this->settings->get('contact', []),
            socials: (array) $this->settings->get('socials', []),
            publisher: (array) $this->settings->get('publisher', []),
            today: now()->translatedFormat('l, d F Y'),
            year: now()->year,
            homeUrl: route('home'),
            searchUrl: route('search'),
            feedUrl: route('feed'),
        );
    }

    /**
     * @return array<string, list<MenuItemData>>
     */
    private function menus(): array
    {
        $menus = Menu::query()
            ->whereNull('parent_id')
            ->with([
                'category:id,slug',
                'page:id,slug,template',
                'children' => fn ($query) => $query->with(['category:id,slug', 'page:id,slug,template'])->orderBy('sort_order')->orderBy('id'),
            ])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->groupBy(fn (Menu $menu): string => $menu->location->value);

        $result = [];

        foreach (MenuLocation::cases() as $location) {
            $result[$location->value] = $menus->get($location->value, collect())
                ->map(fn (Menu $menu): MenuItemData => MenuItemData::fromModel($menu))
                ->values()
                ->all();
        }

        return $result;
    }

    /**
     * The newest active ad for the position whose schedule includes now.
     */
    private function ad(AdPosition $position): ?AdSlotData
    {
        $ad = Ad::query()
            ->with('media')
            ->where('position', $position)
            ->where('is_active', true)
            ->where(fn (Builder $query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn (Builder $query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->latest('id')
            ->first();

        return $ad && ($ad->html_code || $ad->media) ? AdSlotData::fromModel($ad) : null;
    }
}

<?php

namespace App\DTOs\Public;

use App\Enums\PageTemplate;
use App\Models\Menu;

final readonly class MenuItemData
{
    /**
     * @param  list<MenuItemData>  $children
     */
    public function __construct(
        public string $label,
        public string $url,
        public bool $external,
        public array $children = [],
    ) {}

    /**
     * Expects `category`, `page`, and `children` (with their targets) to be eager loaded.
     */
    public static function fromModel(Menu $menu): self
    {
        $url = match (true) {
            $menu->category !== null => route('categories.show', $menu->category->slug, absolute: false),
            $menu->page !== null => match ($menu->page->template) {
                PageTemplate::Redaksi => route('pages.redaksi', absolute: false),
                PageTemplate::Contact => route('pages.contact', absolute: false),
                PageTemplate::Default => route('pages.show', $menu->page->slug, absolute: false),
            },
            default => (string) $menu->url,
        };

        return new self(
            label: $menu->label,
            url: $url,
            external: str_starts_with($url, 'http') && ! str_starts_with($url, (string) config('app.url')),
            children: $menu->relationLoaded('children')
                ? $menu->children->map(fn (Menu $child): self => self::fromModel($child))->values()->all()
                : [],
        );
    }
}

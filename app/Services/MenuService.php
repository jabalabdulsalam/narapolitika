<?php

namespace App\Services;

use App\DTOs\MenuData;
use App\Models\Menu;
use DomainException;

class MenuService
{
    public function __construct(private SortOrder $sortOrder) {}

    public function create(MenuData $data): Menu
    {
        $this->ensureValidParent($data);

        return Menu::create([
            ...$this->attributes($data),
            'sort_order' => $this->nextSortOrder($data),
        ]);
    }

    public function update(Menu $menu, MenuData $data): Menu
    {
        if ($data->parentId === $menu->id) {
            throw new DomainException('Menu tidak bisa menjadi sub-menu dari dirinya sendiri.');
        }

        if ($data->parentId !== null && $menu->children()->exists()) {
            throw new DomainException('Menu yang memiliki sub-menu tidak bisa dijadikan sub-menu.');
        }

        $this->ensureValidParent($data);

        $moved = $menu->location->value !== $data->location->value || $menu->parent_id !== $data->parentId;

        $menu->update([
            ...$this->attributes($data),
            ...($moved ? ['sort_order' => $this->nextSortOrder($data)] : []),
        ]);

        return $menu;
    }

    /**
     * Deleting a menu item also deletes its sub-items.
     */
    public function delete(Menu $menu): void
    {
        $menu->delete();
    }

    public function move(Menu $menu, int $direction): void
    {
        $siblings = Menu::query()
            ->where('location', $menu->location)
            ->where('parent_id', $menu->parent_id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $this->sortOrder->move($siblings, $menu, $direction);
    }

    private function ensureValidParent(MenuData $data): void
    {
        if ($data->parentId === null) {
            return;
        }

        $parent = Menu::find($data->parentId);

        if (! $parent || $parent->parent_id !== null || $parent->location !== $data->location) {
            throw new DomainException('Induk menu harus menu utama di lokasi yang sama.');
        }
    }

    private function nextSortOrder(MenuData $data): int
    {
        return (int) Menu::query()
            ->where('location', $data->location)
            ->where('parent_id', $data->parentId)
            ->max('sort_order') + 1;
    }

    /**
     * Exactly one link target is stored: a category, a page, or a URL.
     *
     * @return array<string, mixed>
     */
    private function attributes(MenuData $data): array
    {
        return [
            'location' => $data->location,
            'parent_id' => $data->parentId,
            'label' => $data->label,
            'category_id' => $data->categoryId,
            'page_id' => $data->categoryId ? null : $data->pageId,
            'url' => $data->categoryId || $data->pageId ? null : $data->url,
        ];
    }
}

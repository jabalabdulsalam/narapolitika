<?php

namespace App\Services;

use App\DTOs\CategoryData;
use App\Models\Category;
use DomainException;

class CategoryService
{
    public function __construct(private SlugGenerator $slugs) {}

    public function create(CategoryData $data): Category
    {
        return Category::create([
            ...$this->attributes($data),
            'slug' => $this->slugs->unique(Category::class, $data->slug ?? $data->name, fallback: 'kategori'),
            'sort_order' => $this->nextSortOrder($data->parentId),
        ]);
    }

    public function update(Category $category, CategoryData $data): Category
    {
        if ($data->parentId === $category->id) {
            throw new DomainException('Kategori tidak bisa menjadi sub-kategori dari dirinya sendiri.');
        }

        if ($data->parentId !== null && $category->children()->exists()) {
            throw new DomainException('Kategori yang memiliki sub-kategori tidak bisa dijadikan sub-kategori.');
        }

        $category->update([
            ...$this->attributes($data),
            'slug' => $this->slugs->unique(Category::class, $data->slug ?? $data->name, $category->id, 'kategori'),
            ...($category->parent_id !== $data->parentId ? ['sort_order' => $this->nextSortOrder($data->parentId)] : []),
        ]);

        return $category;
    }

    public function delete(Category $category): void
    {
        if ($category->articles()->withTrashed()->exists() || $category->additionalArticles()->exists()) {
            throw new DomainException('Kategori masih memiliki artikel. Nonaktifkan atau pindahkan artikelnya terlebih dahulu.');
        }

        if ($category->children()->exists()) {
            throw new DomainException('Kategori masih memiliki sub-kategori.');
        }

        $category->delete();
    }

    /**
     * Swap the category's position with its previous (-1) or next (+1) sibling.
     */
    public function move(Category $category, int $direction): void
    {
        $siblings = Category::query()
            ->where('parent_id', $category->parent_id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->values();

        $index = $siblings->search(fn (Category $sibling): bool => $sibling->is($category));
        $targetIndex = $index + ($direction < 0 ? -1 : 1);

        if (! $siblings->has($targetIndex)) {
            return;
        }

        $ordered = $siblings->all();
        [$ordered[$index], $ordered[$targetIndex]] = [$ordered[$targetIndex], $ordered[$index]];

        foreach ($ordered as $position => $sibling) {
            if ($sibling->sort_order !== $position) {
                $sibling->update(['sort_order' => $position]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(CategoryData $data): array
    {
        return [
            'name' => $data->name,
            'parent_id' => $data->parentId,
            'description' => $data->description,
            'color' => $data->color,
            'is_active' => $data->isActive,
        ];
    }

    private function nextSortOrder(?int $parentId): int
    {
        return (int) Category::query()->where('parent_id', $parentId)->max('sort_order') + 1;
    }
}

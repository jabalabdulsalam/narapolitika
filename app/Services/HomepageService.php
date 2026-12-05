<?php

namespace App\Services;

use App\DTOs\HomepageSectionData;
use App\Enums\HomepageSectionType;
use App\Models\HomepageSection;

class HomepageService
{
    public function __construct(private SortOrder $sortOrder) {}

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

<?php

namespace Database\Factories;

use App\Enums\HomepageSectionType;
use App\Enums\SectionLayout;
use App\Models\Category;
use App\Models\HomepageSection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HomepageSection>
 */
class HomepageSectionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'type' => HomepageSectionType::Category,
            'title' => fake()->words(2, true),
            'layout' => SectionLayout::Triple,
            'item_limit' => 3,
            'sort_order' => 0,
            'is_active' => true,
        ];
    }
}

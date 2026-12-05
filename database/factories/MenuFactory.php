<?php

namespace Database\Factories;

use App\Enums\MenuLocation;
use App\Models\Menu;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Menu>
 */
class MenuFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'location' => MenuLocation::Main,
            'parent_id' => null,
            'label' => fake()->word(),
            'url' => fake()->url(),
            'category_id' => null,
            'page_id' => null,
            'sort_order' => 0,
        ];
    }
}

<?php

namespace Database\Factories;

use App\Enums\AdPosition;
use App\Models\Ad;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ad>
 */
class AdFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Iklan '.fake()->company(),
            'position' => AdPosition::Sidebar,
            'media_id' => null,
            'target_url' => fake()->url(),
            'html_code' => null,
            'starts_at' => null,
            'ends_at' => null,
            'is_active' => true,
        ];
    }
}

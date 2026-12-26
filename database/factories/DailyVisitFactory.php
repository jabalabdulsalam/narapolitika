<?php

namespace Database\Factories;

use App\Models\DailyVisit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DailyVisit>
 */
class DailyVisitFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $visitors = fake()->numberBetween(10, 500);

        return [
            'date' => today(),
            'visitors' => $visitors,
            'page_views' => $visitors * fake()->numberBetween(1, 4),
        ];
    }
}

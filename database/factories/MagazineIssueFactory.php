<?php

namespace Database\Factories;

use App\Models\MagazineIssue;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MagazineIssue>
 */
class MagazineIssueFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $weekStart = now()->startOfWeek()->subWeeks(fake()->unique()->numberBetween(1, 1000))->toImmutable();

        return [
            'title' => 'Majalah Mingguan '.$weekStart->format('o-W'),
            'slug' => $weekStart->format('o-\wW'),
            'week_start' => $weekStart,
            'period_end' => $weekStart->addDays(6),
            'published_at' => null,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (): array => ['published_at' => now()]);
    }
}

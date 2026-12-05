<?php

namespace Database\Factories;

use App\Models\Article;
use App\Models\SlugRedirect;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SlugRedirect>
 */
class SlugRedirectFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'article_id' => Article::factory(),
            'old_slug' => fake()->unique()->slug(),
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\Article;
use App\Models\ArticleView;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ArticleView>
 */
class ArticleViewFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'article_id' => Article::factory(),
            'date' => today(),
            'count' => fake()->numberBetween(1, 500),
        ];
    }
}

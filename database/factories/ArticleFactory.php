<?php

namespace Database\Factories;

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Article>
 */
class ArticleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = rtrim(fake()->sentence(8), '.');

        return [
            'author_id' => User::factory(),
            'category_id' => Category::factory(),
            'title' => $title,
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(6)),
            'excerpt' => fake()->paragraph(),
            'content' => collect(fake()->paragraphs(6))->map(fn (string $p) => "<p>{$p}</p>")->implode("\n"),
            'featured_media_id' => null,
            'image_caption' => null,
            'image_credit' => null,
            'status' => ArticleStatus::Draft,
            'is_headline' => false,
            'headline_order' => null,
            'published_at' => null,
            'meta_title' => null,
            'meta_description' => null,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ArticleStatus::Draft,
            'published_at' => null,
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ArticleStatus::Pending,
            'published_at' => null,
        ]);
    }

    public function scheduled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ArticleStatus::Scheduled,
            'published_at' => fake()->dateTimeBetween(now()->addHour(), now()->addDays(7)),
        ]);
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ArticleStatus::Published,
            'published_at' => fake()->dateTimeBetween(now()->subDays(30), now()->subMinutes(5)),
            'views_count' => fake()->numberBetween(0, 5000),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ArticleStatus::Rejected,
            'published_at' => null,
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ArticleStatus::Archived,
            'published_at' => fake()->dateTimeBetween(now()->subDays(90), now()->subDays(31)),
        ]);
    }

    public function headline(int $order = 1): static
    {
        return $this->published()->state(fn (array $attributes) => [
            'is_headline' => true,
            'headline_order' => $order,
        ]);
    }
}

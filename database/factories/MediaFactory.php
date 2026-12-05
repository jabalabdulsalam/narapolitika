<?php

namespace Database\Factories;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Media>
 */
class MediaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'disk' => 'public',
            'path' => 'media/'.now()->format('Y/m').'/'.Str::random(40).'.jpg',
            'variants' => null,
            'mime' => 'image/jpeg',
            'size' => fake()->numberBetween(50_000, 4_000_000),
            'width' => 1280,
            'height' => 720,
            'alt' => fake()->sentence(4),
            'credit' => null,
        ];
    }
}

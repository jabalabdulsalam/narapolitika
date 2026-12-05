<?php

namespace Database\Factories;

use App\Models\EditorialGroup;
use App\Models\EditorialMember;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EditorialMember>
 */
class EditorialMemberFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'group_id' => EditorialGroup::factory(),
            'user_id' => null,
            'name' => fake()->name(),
            'position' => fake()->randomElement(['Redaktur', 'Reporter', 'Fotografer', 'Editor Video']),
            'photo_id' => null,
            'sort_order' => 0,
        ];
    }
}

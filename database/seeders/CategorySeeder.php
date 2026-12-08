<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach ((new WordPressExport)->categories() as $order => $category) {
            Category::create([
                'name' => $category['name'],
                'slug' => $category['slug'],
                'description' => "Kumpulan berita dan artikel seputar {$category['name']}.",
                'sort_order' => $order,
                'is_open_to_contributors' => $category['slug'] === 'opini',
            ]);
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\Tag;
use Illuminate\Database\Seeder;

class TagSeeder extends Seeder
{
    public function run(): void
    {
        foreach ((new WordPressExport)->tags() as $slug => $name) {
            Tag::firstOrCreate(['slug' => $slug], ['name' => $name]);
        }
    }
}

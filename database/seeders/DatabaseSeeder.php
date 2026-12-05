<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            SettingSeeder::class,
            CategorySeeder::class,
            TagSeeder::class,
            ArticleSeeder::class,
            PageSeeder::class,
            EditorialSeeder::class,
            MenuSeeder::class,
            HomepageSectionSeeder::class,
            AdSeeder::class,
            ContactMessageSeeder::class,
        ]);
    }
}

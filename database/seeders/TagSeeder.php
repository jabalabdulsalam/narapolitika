<?php

namespace Database\Seeders;

use App\Models\Tag;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TagSeeder extends Seeder
{
    public function run(): void
    {
        $names = [
            'Pemilu', 'DPR', 'Pemerintah', 'Kebijakan', 'Ekonomi Digital', 'Pendidikan',
            'Kesehatan', 'Sepak Bola', 'Seni', 'Sastra', 'Lingkungan', 'Pariwisata',
            'Teknologi', 'Pertanian', 'Hukum Pidana', 'Pilkada',
        ];

        foreach ($names as $name) {
            Tag::create(['name' => $name, 'slug' => Str::slug($name)]);
        }
    }
}

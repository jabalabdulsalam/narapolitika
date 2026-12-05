<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    /**
     * @var array<string, list<string>>
     */
    private const CATEGORIES = [
        'Berita' => [],
        'Politik' => [],
        'Daerah' => [],
        'Ekonomi' => [],
        'Hukum' => [],
        'Olahraga' => [],
        'Awards' => [],
        'Budaya' => ['Novel', 'Cerpen'],
        'Opini' => [],
        'Foto' => [],
        'Video' => [],
        'Infografis' => [],
        'UMKM' => [],
        'Puisi' => [],
    ];

    public function run(): void
    {
        $order = 0;

        foreach (self::CATEGORIES as $name => $children) {
            $parent = Category::create([
                'name' => $name,
                'slug' => Str::slug($name),
                'description' => "Kumpulan berita dan artikel seputar {$name}.",
                'sort_order' => $order++,
            ]);

            foreach ($children as $childOrder => $childName) {
                Category::create([
                    'parent_id' => $parent->id,
                    'name' => $childName,
                    'slug' => Str::slug($childName),
                    'description' => "Kumpulan {$childName} pilihan.",
                    'sort_order' => $childOrder,
                ]);
            }
        }
    }
}

<?php

namespace Database\Seeders;

use App\Enums\HomepageSectionType;
use App\Enums\SectionLayout;
use App\Models\Category;
use App\Models\HomepageSection;
use Illuminate\Database\Seeder;

class HomepageSectionSeeder extends Seeder
{
    public function run(): void
    {
        $sections = [
            ['awards', SectionLayout::Triple, 3],
            ['daerah', SectionLayout::Feature, 5],
            ['olahraga', SectionLayout::Triple, 3],
            ['budaya', SectionLayout::Feature, 5],
            ['infografis', SectionLayout::PortraitGrid, 4],
        ];

        $categories = Category::all()->keyBy('slug');

        foreach ($sections as $order => [$slug, $layout, $limit]) {
            HomepageSection::create([
                'category_id' => $categories[$slug]->id,
                'type' => HomepageSectionType::Category,
                'title' => $categories[$slug]->name,
                'layout' => $layout,
                'item_limit' => $limit,
                'sort_order' => $order,
            ]);
        }
    }
}

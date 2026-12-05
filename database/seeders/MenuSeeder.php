<?php

namespace Database\Seeders;

use App\Enums\MenuLocation;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Page;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    private const MAIN = ['berita', 'nasional', 'daerah', 'politik', 'hukum', 'kriminal', 'pendidikan', 'agama', 'opini'];

    private const MORE = ['budaya', 'otomotif'];

    private const SECONDARY = ['internasional', 'kampus', 'info-dayah', 'olahraga'];

    private const FOOTER_INFO = ['tentang-kami', 'redaksi', 'kode-etik', 'pedoman-media-siber'];

    private const FOOTER_SERVICE = ['karir', 'info-iklan', 'pasang-iklan', 'media-partner', 'kontak'];

    public function run(): void
    {
        $categories = Category::with('children')->get()->keyBy('slug');
        $pages = Page::all()->keyBy('slug');

        Menu::create([
            'location' => MenuLocation::Topbar,
            'label' => 'TV',
            'url' => 'https://youtube.com/@example',
            'sort_order' => 0,
        ]);

        foreach (self::MAIN as $order => $slug) {
            $category = $categories[$slug];
            $item = $this->categoryItem(MenuLocation::Main, $category, $order);

            foreach ($category->children as $childOrder => $child) {
                $this->categoryItem(MenuLocation::Main, $child, $childOrder, $item);
            }
        }

        $more = Menu::create([
            'location' => MenuLocation::Main,
            'label' => 'Lainnya',
            'sort_order' => count(self::MAIN),
        ]);

        foreach (self::MORE as $order => $slug) {
            $this->categoryItem(MenuLocation::Main, $categories[$slug], $order, $more);
        }

        foreach (self::SECONDARY as $order => $slug) {
            $this->categoryItem(MenuLocation::Secondary, $categories[$slug], $order);
        }

        foreach (self::FOOTER_INFO as $order => $slug) {
            $this->pageItem(MenuLocation::FooterInfo, $pages[$slug], $order);
        }

        foreach (self::FOOTER_SERVICE as $order => $slug) {
            $this->pageItem(MenuLocation::FooterService, $pages[$slug], $order);
        }

        foreach (['Media Contoh Satu', 'Media Contoh Dua', 'Media Contoh Tiga'] as $order => $label) {
            Menu::create([
                'location' => MenuLocation::FooterNetwork,
                'label' => $label,
                'url' => 'https://example.com/'.($order + 1),
                'sort_order' => $order,
            ]);
        }
    }

    private function categoryItem(MenuLocation $location, Category $category, int $order, ?Menu $parent = null): Menu
    {
        return Menu::create([
            'location' => $location,
            'parent_id' => $parent?->id,
            'label' => $category->name,
            'category_id' => $category->id,
            'sort_order' => $order,
        ]);
    }

    private function pageItem(MenuLocation $location, Page $page, int $order): Menu
    {
        return Menu::create([
            'location' => $location,
            'label' => $page->title,
            'page_id' => $page->id,
            'sort_order' => $order,
        ]);
    }
}

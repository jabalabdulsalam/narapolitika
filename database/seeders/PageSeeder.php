<?php

namespace Database\Seeders;

use App\Enums\PageTemplate;
use App\Models\Page;
use Illuminate\Database\Seeder;

class PageSeeder extends Seeder
{
    public function run(): void
    {
        $pages = [
            'tentang-kami' => ['Tentang Kami', PageTemplate::Default],
            'redaksi' => ['Redaksi', PageTemplate::Redaksi],
            'kode-etik' => ['Kode Etik', PageTemplate::Default],
            'pedoman-media-siber' => ['Pedoman Media Siber', PageTemplate::Default],
            'karir' => ['Karir', PageTemplate::Default],
            'info-iklan' => ['Info Iklan', PageTemplate::Default],
            'pasang-iklan' => ['Pasang Iklan', PageTemplate::Default],
            'media-partner' => ['Media Partner', PageTemplate::Default],
            'kontak' => ['Kontak', PageTemplate::Contact],
        ];

        foreach ($pages as $slug => [$title, $template]) {
            Page::create([
                'title' => $title,
                'slug' => $slug,
                'content' => "<p>Konten halaman {$title} akan diperbarui oleh redaksi.</p>",
                'template' => $template,
                'is_published' => true,
            ]);
        }
    }
}

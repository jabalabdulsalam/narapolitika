<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            'site_name' => config('app.name'),
            'site_tagline' => 'Portal berita terkini',
            'logo_media_id' => null,
            'favicon_media_id' => null,
            'primary_color' => '#c8102e',
            'font_family' => 'Inter',
            'contact' => [
                'address' => 'Jl. Contoh No. 1, Kota Contoh 12345',
                'editorial_email' => 'redaksi@example.com',
                'editorial_phone' => '0800-0000-0001',
                'marketing_email' => 'iklan@example.com',
                'marketing_phone' => '0800-0000-0002',
            ],
            'socials' => [
                'facebook' => 'https://facebook.com/example',
                'x' => 'https://x.com/example',
                'instagram' => 'https://instagram.com/example',
                'youtube' => 'https://youtube.com/@example',
                'tiktok' => 'https://tiktok.com/@example',
                'google_news' => 'https://news.google.com/',
                'whatsapp_channel' => 'https://whatsapp.com/channel/example',
            ],
            'publisher' => [
                'company_name' => 'PT Contoh Media Nusantara',
                'legal_info' => 'Akta pendirian dan pengesahan badan hukum (contoh).',
                'address' => 'Jl. Contoh No. 1, Kota Contoh 12345',
            ],
        ];

        foreach ($settings as $key => $value) {
            Setting::create(['key' => $key, 'value' => $value]);
        }
    }
}

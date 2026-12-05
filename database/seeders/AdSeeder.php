<?php

namespace Database\Seeders;

use App\Enums\AdPosition;
use App\Models\Ad;
use Illuminate\Database\Seeder;

class AdSeeder extends Seeder
{
    public function run(): void
    {
        Ad::create([
            'name' => 'Banner Header Contoh',
            'position' => AdPosition::Header,
            'html_code' => '<div style="width:728px;height:90px;background:#eee;display:flex;align-items:center;justify-content:center">Ruang Iklan 728x90</div>',
            'is_active' => true,
        ]);

        Ad::create([
            'name' => 'Banner Sidebar Contoh',
            'position' => AdPosition::Sidebar,
            'html_code' => '<div style="width:300px;height:250px;background:#eee;display:flex;align-items:center;justify-content:center">Ruang Iklan 300x250</div>',
            'is_active' => true,
        ]);

        Ad::factory()->create([
            'name' => 'Iklan Sidebar Kedaluwarsa',
            'position' => AdPosition::Sidebar,
            'starts_at' => now()->subMonths(2),
            'ends_at' => now()->subMonth(),
        ]);
    }
}

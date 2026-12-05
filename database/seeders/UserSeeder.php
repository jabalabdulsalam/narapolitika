<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->admin()->create([
            'name' => 'Admin Redaksi',
            'username' => 'admin',
            'email' => 'admin@example.com',
        ]);

        User::factory()->author()->create([
            'name' => 'Penulis Contoh',
            'username' => 'penulis',
            'email' => 'penulis@example.com',
        ]);

        User::factory()->author()->count(5)->create();

        User::factory()->author()->inactive()->create([
            'name' => 'Penulis Nonaktif',
            'username' => 'nonaktif',
            'email' => 'nonaktif@example.com',
        ]);
    }
}

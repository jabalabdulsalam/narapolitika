<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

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

        foreach ((new WordPressExport)->authors() as $author) {
            $username = Str::slug($author['login']);

            User::factory()->author()->create([
                'name' => $author['name'],
                'username' => $username,
                'email' => "{$username}@narapolitika.test",
            ]);
        }

        User::factory()->author()->inactive()->create([
            'name' => 'Penulis Nonaktif',
            'username' => 'nonaktif',
            'email' => 'nonaktif@example.com',
        ]);
    }
}

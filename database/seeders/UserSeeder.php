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

        User::factory()->reporter()->create([
            'name' => 'Penulis Contoh',
            'username' => 'penulis',
            'email' => 'penulis@example.com',
        ]);

        User::factory()->editor()->create([
            'name' => 'Editor Contoh',
            'username' => 'editor',
            'email' => 'editor@example.com',
        ]);

        User::factory()->contributor()->create([
            'name' => 'Kontributor Contoh',
            'username' => 'kontributor',
            'email' => 'kontributor@example.com',
        ]);

        foreach ((new WordPressExport)->authors() as $author) {
            $username = Str::slug($author['login']);

            User::factory()->reporter()->create([
                'name' => $author['name'],
                'username' => $username,
                'email' => "{$username}@narapolitika.test",
            ]);
        }

        User::factory()->reporter()->inactive()->create([
            'name' => 'Penulis Nonaktif',
            'username' => 'nonaktif',
            'email' => 'nonaktif@example.com',
        ]);
    }
}

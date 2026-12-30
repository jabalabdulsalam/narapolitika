<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    /**
     * Outside production every account uses the factory password ("password"). In production no demo
     * account is created and every new account gets an unguessable password, to be set via a reset.
     */
    public function run(): void
    {
        $isProduction = app()->isProduction();
        $credentials = fn (): array => $isProduction ? ['password' => Str::random(48)] : [];

        if (! User::where('role', UserRole::Admin)->exists()) {
            User::factory()->admin()->create([
                'name' => 'Admin Redaksi',
                'username' => 'admin',
                'email' => 'admin@example.com',
                ...$credentials(),
            ]);
        }

        if (! $isProduction) {
            $this->seedDemoAccounts();
        }

        foreach ((new WordPressExport)->authors() as $author) {
            $username = Str::slug($author['login']);

            if (User::where('username', $username)->exists()) {
                continue;
            }

            User::factory()->reporter()->create([
                'name' => $author['name'],
                'username' => $username,
                'email' => "{$username}@narapolitika.test",
                ...$credentials(),
            ]);
        }
    }

    private function seedDemoAccounts(): void
    {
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

        User::factory()->reporter()->inactive()->create([
            'name' => 'Penulis Nonaktif',
            'username' => 'nonaktif',
            'email' => 'nonaktif@example.com',
        ]);
    }
}

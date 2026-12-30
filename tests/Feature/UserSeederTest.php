<?php

use App\Models\User;
use Database\Seeders\UserSeeder;
use Database\Seeders\WordPressExport;
use Illuminate\Support\Facades\Hash;

test('seeding users in production creates no demo accounts, no default passwords, and no duplicates on re-run', function () {
    app()->detectEnvironment(fn (): string => 'production');

    app(UserSeeder::class)->run();
    app(UserSeeder::class)->run();

    $users = User::all();

    expect($users)->toHaveCount(1 + count((new WordPressExport)->authors()))
        ->and($users->pluck('username'))->not->toContain('penulis', 'editor', 'kontributor', 'nonaktif')
        ->and($users->filter(fn (User $user): bool => Hash::check('password', $user->password)))->toBeEmpty();
});

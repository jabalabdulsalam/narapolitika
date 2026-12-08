<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\EditorialGroup;
use App\Models\EditorialMember;
use App\Models\User;
use Illuminate\Database\Seeder;

class EditorialSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', UserRole::Admin)->firstOrFail();
        $authors = User::where('role', UserRole::Reporter)->where('is_active', true)->get();

        $redaksi = EditorialGroup::create(['name' => 'Redaksi', 'sort_order' => 0]);

        EditorialMember::create([
            'group_id' => $redaksi->id,
            'user_id' => $admin->id,
            'name' => $admin->name,
            'position' => 'Pemimpin Redaksi',
            'sort_order' => 0,
        ]);

        $authors->each(fn (User $author, int $index) => EditorialMember::create([
            'group_id' => $redaksi->id,
            'user_id' => $author->id,
            'name' => $author->name,
            'position' => $index === 0 ? 'Redaktur Pelaksana' : 'Reporter',
            'sort_order' => $index + 1,
        ]));

        $bisnis = EditorialGroup::create(['name' => 'Bisnis & Administrasi', 'sort_order' => 1]);
        EditorialMember::factory()->count(3)->sequence(
            ['position' => 'Manajer Bisnis', 'sort_order' => 0],
            ['position' => 'Staf Pemasaran', 'sort_order' => 1],
            ['position' => 'Administrasi', 'sort_order' => 2],
        )->create(['group_id' => $bisnis->id]);

        $tv = EditorialGroup::create(['name' => 'Tim TV', 'sort_order' => 2]);
        EditorialMember::factory()->count(2)->sequence(
            ['position' => 'Produser', 'sort_order' => 0],
            ['position' => 'Editor Video', 'sort_order' => 1],
        )->create(['group_id' => $tv->id]);
    }
}

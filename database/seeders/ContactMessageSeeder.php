<?php

namespace Database\Seeders;

use App\Models\ContactMessage;
use Illuminate\Database\Seeder;

class ContactMessageSeeder extends Seeder
{
    public function run(): void
    {
        ContactMessage::factory()->count(3)->create();
        ContactMessage::factory()->read()->count(2)->create();
    }
}

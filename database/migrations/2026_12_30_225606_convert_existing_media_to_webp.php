<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;

/**
 * One-off run of the WebP conversion on deploy, since production is only reachable through the deploy pipeline.
 */
return new class extends Migration
{
    public function up(): void
    {
        Artisan::call('media:convert-webp');
    }
};

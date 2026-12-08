<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('approved_at')->nullable()->after('is_active');
            $table->string('role')->default('reporter')->change();
        });

        DB::table('users')->where('role', 'author')->update(['role' => 'reporter']);

        // Existing accounts were created by an admin, so they count as verified and approved.
        DB::table('users')->whereNull('approved_at')->update(['approved_at' => now()]);
        DB::table('users')->whereNull('email_verified_at')->update(['email_verified_at' => now()]);

        Schema::table('categories', function (Blueprint $table) {
            $table->boolean('is_open_to_contributors')->default(false)->after('is_active');
        });

        DB::table('categories')->where('slug', 'opini')->update(['is_open_to_contributors' => true]);
    }

    public function down(): void
    {
        // The old schema has no approval step or contributor rubric, so these accounts must not log in as authors.
        DB::table('users')->where('role', 'contributor')->orWhereNull('approved_at')->update(['is_active' => false]);
        DB::table('users')->whereIn('role', ['reporter', 'editor', 'contributor'])->update(['role' => 'author']);

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('approved_at');
            $table->string('role')->default('author')->change();
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('is_open_to_contributors');
        });
    }
};

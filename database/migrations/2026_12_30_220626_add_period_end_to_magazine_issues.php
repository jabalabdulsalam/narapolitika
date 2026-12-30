<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('magazine_issues', function (Blueprint $table) {
            $table->date('period_end')->nullable()->after('week_start');
        });

        // Issues before the switch to monthly editions covered one week.
        DB::table('magazine_issues')->select(['id', 'week_start'])->orderBy('id')->each(function (object $issue): void {
            DB::table('magazine_issues')->where('id', $issue->id)->update([
                'period_end' => CarbonImmutable::parse($issue->week_start)->addDays(6)->toDateString(),
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('magazine_issues', function (Blueprint $table) {
            $table->dropColumn('period_end');
        });
    }
};

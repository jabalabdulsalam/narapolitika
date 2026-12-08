<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Runs the migration's down() for real, so it lives outside the transactional Feature suite.
 */
test('rolling back deactivates contributors and applicants instead of turning them into authors', function () {
    $migration = require database_path('migrations/2026_12_08_102220_add_editorial_roles_and_contributor_approval.php');
    $reporter = User::factory()->reporter()->create();
    $contributor = User::factory()->contributor()->create();
    $applicant = User::factory()->contributor()->pendingApproval()->unverified()->create();

    $migration->down();

    try {
        $rows = DB::table('users')->get(['id', 'role', 'is_active'])->keyBy('id');

        expect($rows[$reporter->id]->role)->toBe('author')
            ->and((bool) $rows[$reporter->id]->is_active)->toBeTrue()
            ->and((bool) $rows[$contributor->id]->is_active)->toBeFalse()
            ->and((bool) $rows[$applicant->id]->is_active)->toBeFalse();
    } finally {
        $migration->up();
    }
});

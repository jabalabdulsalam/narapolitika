<?php

use App\Enums\UserRole;
use App\Models\User;

test('roles expose dashboard and public labels', function (UserRole $role, string $label, string $public, bool $staff) {
    expect($role->label())->toBe($label)
        ->and($role->publicLabel())->toBe($public)
        ->and($role->isEditorialStaff())->toBe($staff);
})->with([
    [UserRole::Admin, 'Admin', 'Redaksi', true],
    [UserRole::Editor, 'Editor', 'Redaksi', true],
    [UserRole::Reporter, 'Wartawan', 'Wartawan', false],
    [UserRole::Contributor, 'Kontributor', 'Kontributor', false],
]);

test('a factory user is approved and the pending state is not', function () {
    expect(User::factory()->create()->isApproved())->toBeTrue()
        ->and(User::factory()->contributor()->pendingApproval()->create()->isApproved())->toBeFalse();
});

test('user role helpers follow the role', function () {
    expect(User::factory()->editor()->make()->isEditorialStaff())->toBeTrue()
        ->and(User::factory()->reporter()->make()->isEditorialStaff())->toBeFalse()
        ->and(User::factory()->contributor()->make()->isContributor())->toBeTrue();
});

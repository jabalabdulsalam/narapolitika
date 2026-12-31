<?php

namespace App\Services;

use App\DTOs\ContributorRegistrationData;
use App\Enums\UserRole;
use App\Models\User;

/**
 * Contributor sign-up: the account waits for an admin's approval before it can use the dashboard.
 */
class ContributorRegistrationService
{
    public function register(ContributorRegistrationData $data): User
    {
        return User::create([
            'name' => $data->name,
            'username' => $data->username,
            'email' => $data->email,
            'password' => $data->password,
            'bio' => $data->bio,
            'role' => UserRole::Contributor,
            'is_active' => true,
        ]);
    }
}

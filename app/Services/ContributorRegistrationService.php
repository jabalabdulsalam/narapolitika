<?php

namespace App\Services;

use App\DTOs\ContributorRegistrationData;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Events\Verified;

class ContributorRegistrationService
{
    private const UNVERIFIED_RETENTION_DAYS = 7;

    public function register(ContributorRegistrationData $data): User
    {
        $user = User::create([
            'name' => $data->name,
            'username' => $data->username,
            'email' => $data->email,
            'password' => $data->password,
            'bio' => $data->bio,
            'role' => UserRole::Contributor,
            'is_active' => true,
        ]);

        $user->sendEmailVerificationNotification();

        return $user;
    }

    /**
     * Safe to repeat: a second click on the same link changes nothing.
     */
    public function verify(User $user): void
    {
        if ($user->hasVerifiedEmail()) {
            return;
        }

        $user->markEmailAsVerified();
        event(new Verified($user));
    }

    /**
     * Sends a new link only to unverified contributors; stays silent otherwise so emails cannot be probed.
     */
    public function resend(string $email): void
    {
        $user = User::query()
            ->where('email', $email)
            ->where('role', UserRole::Contributor)
            ->whereNull('email_verified_at')
            ->first();

        $user?->sendEmailVerificationNotification();
    }

    /**
     * Frees the usernames and emails of applicants who never verified. Returns the number removed.
     */
    public function pruneUnverified(): int
    {
        return User::query()
            ->where('role', UserRole::Contributor)
            ->unverifiedApplicants()
            ->where('created_at', '<', now()->subDays(self::UNVERIFIED_RETENTION_DAYS))
            ->delete();
    }
}

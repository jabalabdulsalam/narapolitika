<?php

namespace App\Services;

use App\DTOs\ContributorRegistrationData;
use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\ContributorApplicationReceived;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * Contributor sign-up: the account waits for an admin's approval before it can use the dashboard.
 */
class ContributorRegistrationService
{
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

        // A mail outage must not lose the application; it still shows in the approval queue.
        try {
            Notification::route('mail', config('mail.editorial_address'))->notify(new ContributorApplicationReceived($user));
        } catch (TransportExceptionInterface $exception) {
            report($exception);
        }

        return $user;
    }
}

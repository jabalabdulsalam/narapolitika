<?php

namespace App\Policies;

use App\Models\Media;
use App\Models\User;

class MediaPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Media $media): bool
    {
        return $this->ownsOrAdmin($user, $media);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Media $media): bool
    {
        return $this->ownsOrAdmin($user, $media);
    }

    public function delete(User $user, Media $media): bool
    {
        return $this->ownsOrAdmin($user, $media);
    }

    private function ownsOrAdmin(User $user, Media $media): bool
    {
        return $user->isEditorialStaff() || $media->user()->is($user);
    }
}

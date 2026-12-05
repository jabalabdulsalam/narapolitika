<?php

namespace App\Services;

use App\DTOs\ProfileData;
use App\DTOs\UserData;
use App\Enums\UserRole;
use App\Models\User;
use DomainException;

class UserService
{
    public function create(UserData $data): User
    {
        if ($data->password === null) {
            throw new DomainException('Kata sandi wajib diisi untuk pengguna baru.');
        }

        return User::create([
            ...$this->attributes($data),
            'password' => $data->password,
        ]);
    }

    /**
     * A blank password keeps the current one; admins cannot demote or deactivate themselves.
     */
    public function update(User $user, UserData $data, User $actor): User
    {
        if ($user->is($actor) && ($data->role !== UserRole::Admin || ! $data->isActive)) {
            throw new DomainException('Anda tidak dapat menurunkan peran atau menonaktifkan akun sendiri.');
        }

        $user->update([
            ...$this->attributes($data),
            ...($data->password !== null ? ['password' => $data->password] : []),
        ]);

        return $user;
    }

    public function delete(User $user): void
    {
        if ($user->articles()->withTrashed()->exists()) {
            throw new DomainException('Pengguna masih memiliki artikel. Nonaktifkan akunnya atau pindahkan artikelnya terlebih dahulu.');
        }

        $user->delete();
    }

    public function updateProfile(User $user, ProfileData $data): User
    {
        $user->update([
            'name' => $data->name,
            'bio' => $data->bio,
            'position' => $data->position,
            'avatar_id' => $data->avatarId,
            'socials' => $data->socials ?: null,
        ]);

        return $user;
    }

    public function updatePassword(User $user, string $password): void
    {
        $user->update(['password' => $password]);
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(UserData $data): array
    {
        return [
            'name' => $data->name,
            'username' => $data->username,
            'email' => $data->email,
            'role' => $data->role,
            'position' => $data->position,
            'is_active' => $data->isActive,
        ];
    }
}

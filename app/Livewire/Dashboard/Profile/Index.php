<?php

namespace App\Livewire\Dashboard\Profile;

use App\DTOs\ProfileData;
use App\Models\Media;
use App\Services\UserService;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.dashboard')]
#[Title('Profil')]
class Index extends Component
{
    public const SOCIAL_FIELDS = [
        'website' => 'Situs pribadi',
        'facebook' => 'Facebook',
        'x' => 'X',
        'instagram' => 'Instagram',
        'linkedin' => 'LinkedIn',
    ];

    public string $name = '';

    public string $position = '';

    public string $bio = '';

    public ?int $avatarId = null;

    /** @var array<string, string> */
    public array $socials = [];

    public string $currentPassword = '';

    public string $password = '';

    public string $passwordConfirmation = '';

    public function mount(): void
    {
        $user = auth()->user();

        $this->name = $user->name;
        $this->position = (string) $user->position;
        $this->bio = (string) $user->bio;
        $this->avatarId = $user->avatar_id;
        $this->socials = array_map(fn (string $key): string => (string) ($user->socials[$key] ?? ''), array_combine(array_keys(self::SOCIAL_FIELDS), array_keys(self::SOCIAL_FIELDS)));
    }

    #[On('media-selected')]
    public function selectAvatar(int $id, string $target, string $url = '', string $alt = ''): void
    {
        if ($target === 'avatar') {
            $this->authorize('view', Media::findOrFail($id));
            $this->avatarId = $id;
        }
    }

    public function saveProfile(UserService $users): void
    {
        $user = auth()->user();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'position' => ['nullable', 'string', 'max:100'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'avatarId' => ['nullable', 'integer', Rule::exists('media', 'id')->when(! $user->isEditorialStaff(), fn ($rule) => $rule->where('user_id', $user->id))],
            'socials' => ['array:'.implode(',', array_keys(self::SOCIAL_FIELDS))],
            'socials.*' => ['nullable', 'url:https,http', 'max:255'],
        ], attributes: [
            'name' => 'nama',
            'position' => 'jabatan',
            'bio' => 'bio',
            'avatarId' => 'foto profil',
            'socials.*' => 'tautan',
        ]);

        $users->updateProfile($user, ProfileData::fromArray([
            'name' => $validated['name'],
            'position' => $validated['position'],
            'bio' => $validated['bio'],
            'avatar_id' => $validated['avatarId'],
            'socials' => $validated['socials'] ?? [],
        ]));

        $this->dispatch('toast', message: 'Profil tersimpan.', type: 'success');
    }

    public function updatePassword(UserService $users): void
    {
        $this->validate([
            'currentPassword' => ['required', 'current_password'],
            'password' => ['required', 'string', Password::defaults(), 'same:passwordConfirmation'],
        ], attributes: [
            'currentPassword' => 'kata sandi saat ini',
            'password' => 'kata sandi baru',
            'passwordConfirmation' => 'konfirmasi kata sandi',
        ]);

        $users->updatePassword(auth()->user(), $this->password);
        $this->reset('currentPassword', 'password', 'passwordConfirmation');

        $this->dispatch('toast', message: 'Kata sandi diperbarui.', type: 'success');
    }

    #[Computed]
    public function avatar(): ?Media
    {
        return $this->avatarId ? Media::find($this->avatarId) : null;
    }

    public function render(): View
    {
        return view('livewire.dashboard.profile.index');
    }
}

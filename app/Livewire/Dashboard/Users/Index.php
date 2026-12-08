<?php

namespace App\Livewire\Dashboard\Users;

use App\DTOs\UserData;
use App\Enums\UserRole;
use App\Models\User;
use App\Services\UserService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.dashboard')]
#[Title('Pengguna')]
class Index extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    /**
     * '' for every account, 'pending' for verified applicants, 'unverified' for applicants without a verified email.
     */
    #[Url(except: '')]
    public string $status = '';

    #[Locked]
    public ?int $editingId = null;

    public string $name = '';

    public string $username = '';

    public string $email = '';

    public string $role = 'reporter';

    public string $position = '';

    public bool $isActive = true;

    public string $password = '';

    public function mount(): void
    {
        $this->authorize('viewAny', User::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function approve(int $id, UserService $users): void
    {
        $user = User::findOrFail($id);
        $this->authorize('update', $user);

        try {
            $users->approve($user);
        } catch (DomainException $exception) {
            $this->dispatch('toast', message: $exception->getMessage(), type: 'error');

            return;
        }

        $this->dispatch('toast', message: "Akun {$user->name} disetujui.", type: 'success');
    }

    public function rejectApplication(int $id, UserService $users): void
    {
        $user = User::findOrFail($id);
        $this->authorize('update', $user);

        try {
            $users->rejectApplication($user);
        } catch (DomainException $exception) {
            $this->dispatch('toast', message: $exception->getMessage(), type: 'error');

            return;
        }

        $this->dispatch('toast', message: 'Pendaftaran ditolak dan akun dihapus.', type: 'success');
    }

    public function create(): void
    {
        $this->authorize('create', User::class);

        $this->reset('editingId', 'name', 'username', 'email', 'role', 'position', 'isActive', 'password');
        $this->resetErrorBag();
        $this->dispatch('open-dialog', name: 'user-form');
    }

    public function edit(int $id): void
    {
        $user = User::findOrFail($id);
        $this->authorize('update', $user);

        $this->editingId = $user->id;
        $this->name = $user->name;
        $this->username = $user->username;
        $this->email = $user->email;
        $this->role = $user->role->value;
        $this->position = (string) $user->position;
        $this->isActive = $user->is_active;
        $this->password = '';
        $this->resetErrorBag();
        $this->dispatch('open-dialog', name: 'user-form');
    }

    public function save(UserService $users): void
    {
        $user = $this->editingId ? User::findOrFail($this->editingId) : null;
        $this->authorize($user ? 'update' : 'create', $user ?? User::class);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('users')->ignore($user)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'role' => ['required', Rule::enum(UserRole::class)],
            'position' => ['nullable', 'string', 'max:100'],
            'isActive' => ['boolean'],
            'password' => [$user ? 'nullable' : 'required', 'string', Password::defaults()],
        ], attributes: [
            'name' => 'nama',
            'role' => 'peran',
            'position' => 'jabatan',
        ]);

        $data = UserData::fromArray([...$validated, 'is_active' => $validated['isActive']]);

        try {
            $user ? $users->update($user, $data, auth()->user()) : $users->create($data);
        } catch (DomainException $exception) {
            $this->addError('role', $exception->getMessage());

            return;
        }

        $this->dispatch('close-dialog', name: 'user-form');
        $this->dispatch('toast', message: 'Pengguna tersimpan.', type: 'success');
    }

    public function delete(int $id, UserService $users): void
    {
        $user = User::findOrFail($id);
        $this->authorize('delete', $user);

        try {
            $users->delete($user);
        } catch (DomainException $exception) {
            $this->dispatch('toast', message: $exception->getMessage(), type: 'error');

            return;
        }

        $this->dispatch('toast', message: 'Pengguna dihapus.', type: 'success');
    }

    /**
     * @return LengthAwarePaginator<int, User>
     */
    #[Computed]
    public function users(): LengthAwarePaginator
    {
        return User::query()
            ->withCount('articles')
            ->when($this->status === 'pending', fn (Builder $query) => $query->awaitingApproval())
            ->when($this->status === 'unverified', fn (Builder $query) => $query->unverifiedApplicants())
            ->when($this->search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('name', 'like', '%'.$this->search.'%')
                ->orWhere('username', 'like', '%'.$this->search.'%')
                ->orWhere('email', 'like', '%'.$this->search.'%')))
            ->orderBy('name')
            ->paginate(20);
    }

    public function render(): View
    {
        return view('livewire.dashboard.users.index', ['roles' => UserRole::cases()]);
    }
}

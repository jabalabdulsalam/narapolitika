<?php

namespace App\Livewire\Dashboard\Messages;

use App\Models\ContactMessage;
use App\Services\ContactMessageService;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.dashboard')]
#[Title('Pesan')]
class Index extends Component
{
    use WithPagination;

    #[Locked]
    public ?int $openId = null;

    public function mount(): void
    {
        $this->authorize('viewAny', ContactMessage::class);
    }

    public function open(int $id, ContactMessageService $messages): void
    {
        $message = ContactMessage::findOrFail($id);
        $this->authorize('view', $message);

        $messages->markAsRead($message);
        $this->openId = $message->id;

        $this->dispatch('open-dialog', name: 'message-detail');
    }

    public function delete(int $id, ContactMessageService $messages): void
    {
        $message = ContactMessage::findOrFail($id);
        $this->authorize('delete', $message);

        $messages->delete($message);
        $this->openId = null;

        $this->dispatch('close-dialog', name: 'message-detail');
        $this->dispatch('toast', message: 'Pesan dihapus.', type: 'success');
    }

    /**
     * @return LengthAwarePaginator<int, ContactMessage>
     */
    #[Computed]
    public function messages(): LengthAwarePaginator
    {
        return ContactMessage::query()->latest()->paginate(20);
    }

    #[Computed]
    public function openMessage(): ?ContactMessage
    {
        return $this->openId ? ContactMessage::find($this->openId) : null;
    }

    public function render(): View
    {
        return view('livewire.dashboard.messages.index');
    }
}

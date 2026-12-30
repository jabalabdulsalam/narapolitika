<?php

namespace App\Livewire\Dashboard\Media;

use App\DTOs\MediaData;
use App\Models\Media;
use App\Services\MediaService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.dashboard')]
#[Title('Media')]
class Index extends Component
{
    use WithFileUploads, WithPagination;

    /** @var list<UploadedFile> */
    public array $uploads = [];

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: false)]
    public bool $missingAlt = false;

    #[Locked]
    public ?int $editingId = null;

    public string $alt = '';

    public string $credit = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedMissingAlt(): void
    {
        $this->resetPage();
    }

    public function updatedUploads(MediaService $mediaService): void
    {
        $this->authorize('create', Media::class);
        $this->validate(
            [
                'uploads' => ['array', 'max:10'],
                'uploads.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            ],
            attributes: ['uploads' => 'gambar', 'uploads.*' => 'gambar'],
        );

        foreach ($this->uploads as $file) {
            $mediaService->upload($file, auth()->user(), new MediaData);
        }

        $count = count($this->uploads);
        $this->uploads = [];
        $this->resetPage();

        $this->dispatch('toast', message: "{$count} gambar diunggah.", type: 'success');
    }

    public function edit(int $id): void
    {
        $media = $this->query()->findOrFail($id);
        $this->authorize('update', $media);

        $this->editingId = $media->id;
        $this->alt = (string) $media->alt;
        $this->credit = (string) $media->credit;
        $this->resetErrorBag();

        $this->dispatch('open-dialog', name: 'edit-media');
    }

    public function update(MediaService $mediaService): void
    {
        $media = $this->query()->findOrFail($this->editingId);
        $this->authorize('update', $media);

        $validated = $this->validate(
            ['alt' => ['nullable', 'string', 'max:255'], 'credit' => ['nullable', 'string', 'max:255']],
            attributes: ['alt' => 'teks alternatif', 'credit' => 'kredit'],
        );

        $mediaService->update($media, MediaData::fromArray($validated));

        $this->dispatch('close-dialog', name: 'edit-media');
        $this->dispatch('toast', message: 'Media diperbarui.', type: 'success');
    }

    public function delete(int $id, MediaService $mediaService): void
    {
        $media = $this->query()->findOrFail($id);
        $this->authorize('delete', $media);

        $mediaService->delete($media);

        $this->dispatch('toast', message: 'Media dihapus.', type: 'success');
    }

    /**
     * @return LengthAwarePaginator<int, Media>
     */
    #[Computed]
    public function items(): LengthAwarePaginator
    {
        return $this->query()
            ->with('user:id,name')
            ->when($this->search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('alt', 'like', '%'.$this->search.'%')
                ->orWhere('credit', 'like', '%'.$this->search.'%')))
            ->when($this->missingAlt, fn (Builder $query) => $query->where(fn (Builder $query) => $query->whereNull('alt')->orWhere('alt', '')))
            ->latest()
            ->paginate(24);
    }

    public function render(): View
    {
        return view('livewire.dashboard.media.index');
    }

    /**
     * Admins see every file; authors only their own uploads.
     *
     * @return Builder<Media>
     */
    private function query(): Builder
    {
        $user = auth()->user();

        return Media::query()->unless($user->isEditorialStaff(), fn (Builder $query) => $query->where('user_id', $user->id));
    }
}

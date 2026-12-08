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
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class Picker extends Component
{
    use WithFileUploads, WithPagination;

    public string $target = '';

    /** @var UploadedFile|null */
    public $upload = null;

    #[On('open-media-picker')]
    public function open(string $target): void
    {
        $this->target = $target;
        $this->resetPage('pickerPage');
        $this->dispatch('open-dialog', name: 'media-picker');
    }

    public function updatedUpload(MediaService $mediaService): void
    {
        $this->authorize('create', Media::class);
        $this->validate(
            ['upload' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096']],
            attributes: ['upload' => 'gambar'],
        );

        $media = $mediaService->upload($this->upload, auth()->user(), new MediaData);
        $this->upload = null;

        $this->select($media->id);
    }

    public function select(int $id): void
    {
        $media = $this->query()->findOrFail($id);
        $this->authorize('view', $media);

        $this->dispatch('media-selected', id: $media->id, target: $this->target, url: $media->variantUrl('large'), alt: (string) $media->alt);
        $this->dispatch('close-dialog', name: 'media-picker');
    }

    /**
     * @return LengthAwarePaginator<int, Media>
     */
    #[Computed]
    public function items(): LengthAwarePaginator
    {
        return $this->query()->latest()->paginate(18, pageName: 'pickerPage');
    }

    public function render(): View
    {
        return view('livewire.dashboard.media.picker');
    }

    /**
     * @return Builder<Media>
     */
    private function query(): Builder
    {
        $user = auth()->user();

        return Media::query()->unless($user->isEditorialStaff(), fn (Builder $query) => $query->where('user_id', $user->id));
    }
}

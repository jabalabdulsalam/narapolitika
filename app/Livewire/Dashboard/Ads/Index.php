<?php

namespace App\Livewire\Dashboard\Ads;

use App\DTOs\AdData;
use App\Enums\AdPosition;
use App\Models\Ad;
use App\Models\Media;
use App\Services\AdService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.dashboard')]
#[Title('Iklan')]
class Index extends Component
{
    #[Locked]
    public ?int $editingId = null;

    public string $name = '';

    public string $position = 'sidebar';

    public ?int $mediaId = null;

    public string $targetUrl = '';

    public string $htmlCode = '';

    public string $startsAt = '';

    public string $endsAt = '';

    public bool $isActive = true;

    public function mount(): void
    {
        $this->authorize('viewAny', Ad::class);
    }

    public function create(): void
    {
        $this->authorize('create', Ad::class);

        $this->reset('editingId', 'name', 'position', 'mediaId', 'targetUrl', 'htmlCode', 'startsAt', 'endsAt', 'isActive');
        $this->resetErrorBag();
        $this->dispatch('open-dialog', name: 'ad-form');
    }

    public function edit(int $id): void
    {
        $ad = Ad::findOrFail($id);
        $this->authorize('update', $ad);

        $this->editingId = $ad->id;
        $this->name = $ad->name;
        $this->position = $ad->position->value;
        $this->mediaId = $ad->media_id;
        $this->targetUrl = (string) $ad->target_url;
        $this->htmlCode = (string) $ad->html_code;
        $this->startsAt = (string) $ad->starts_at?->format('Y-m-d\TH:i');
        $this->endsAt = (string) $ad->ends_at?->format('Y-m-d\TH:i');
        $this->isActive = $ad->is_active;
        $this->resetErrorBag();
        $this->dispatch('open-dialog', name: 'ad-form');
    }

    #[On('media-selected')]
    public function selectMedia(int $id, string $target, string $url = '', string $alt = ''): void
    {
        if ($target === 'ad') {
            $this->authorize('view', Media::findOrFail($id));
            $this->mediaId = $id;
            $this->dispatch('open-dialog', name: 'ad-form');
        }
    }

    /**
     * Ads show either an uploaded image (optionally linked) or admin-provided HTML such as an ad network tag.
     */
    public function save(AdService $ads): void
    {
        $ad = $this->editingId ? Ad::findOrFail($this->editingId) : null;
        $this->authorize($ad ? 'update' : 'create', $ad ?? Ad::class);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'position' => ['required', Rule::enum(AdPosition::class)],
            'mediaId' => ['nullable', 'required_without:htmlCode', 'integer', Rule::exists('media', 'id')],
            'targetUrl' => ['nullable', 'url:https,http', 'max:255'],
            'htmlCode' => ['nullable', 'required_without:mediaId', 'string', 'max:10000'],
            'startsAt' => ['nullable', 'date'],
            'endsAt' => ['nullable', 'date', 'after:startsAt'],
            'isActive' => ['boolean'],
        ], [
            'mediaId.required_without' => 'Pilih gambar iklan atau isi kode HTML.',
            'htmlCode.required_without' => 'Pilih gambar iklan atau isi kode HTML.',
        ], [
            'name' => 'nama',
            'position' => 'posisi',
            'mediaId' => 'gambar',
            'targetUrl' => 'tautan tujuan',
            'htmlCode' => 'kode HTML',
            'startsAt' => 'mulai tayang',
            'endsAt' => 'selesai tayang',
        ]);

        $data = AdData::fromArray([
            'name' => $validated['name'],
            'position' => $validated['position'],
            'media_id' => $validated['mediaId'],
            'target_url' => $validated['targetUrl'],
            'html_code' => $validated['htmlCode'],
            'starts_at' => $validated['startsAt'],
            'ends_at' => $validated['endsAt'],
            'is_active' => $validated['isActive'],
        ]);

        $ad ? $ads->update($ad, $data) : $ads->create($data);

        $this->dispatch('close-dialog', name: 'ad-form');
        $this->dispatch('toast', message: 'Iklan tersimpan.', type: 'success');
    }

    public function delete(int $id, AdService $ads): void
    {
        $ad = Ad::findOrFail($id);
        $this->authorize('delete', $ad);

        $ads->delete($ad);

        $this->dispatch('toast', message: 'Iklan dihapus.', type: 'success');
    }

    /**
     * @return Collection<int, Ad>
     */
    #[Computed]
    public function ads(): Collection
    {
        return Ad::query()->with('media')->orderBy('position')->orderBy('name')->get();
    }

    #[Computed]
    public function selectedMedia(): ?Media
    {
        return $this->mediaId ? Media::find($this->mediaId) : null;
    }

    public function render(): View
    {
        return view('livewire.dashboard.ads.index', ['positions' => AdPosition::cases()]);
    }
}

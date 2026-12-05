<?php

namespace App\Livewire\Dashboard\Tags;

use App\DTOs\TagData;
use App\Models\Tag;
use App\Services\TagService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.dashboard')]
#[Title('Tag')]
class Index extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Locked]
    public ?int $editingId = null;

    public string $name = '';

    public string $slug = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Tag::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->authorize('create', Tag::class);

        $this->reset('editingId', 'name', 'slug');
        $this->resetErrorBag();
        $this->dispatch('open-dialog', name: 'tag-form');
    }

    public function edit(int $id): void
    {
        $tag = Tag::findOrFail($id);
        $this->authorize('update', $tag);

        $this->editingId = $tag->id;
        $this->name = $tag->name;
        $this->slug = $tag->slug;
        $this->resetErrorBag();

        $this->dispatch('open-dialog', name: 'tag-form');
    }

    public function save(TagService $tags): void
    {
        $tag = $this->editingId ? Tag::findOrFail($this->editingId) : null;
        $this->authorize($tag ? 'update' : 'create', $tag ?? Tag::class);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:50'],
            'slug' => ['nullable', 'string', 'max:60', 'alpha_dash:ascii'],
        ], attributes: ['name' => 'nama']);

        $duplicate = Tag::query()
            ->where('slug', Str::slug($validated['name']))
            ->when($tag, fn (Builder $query) => $query->whereKeyNot($tag->id))
            ->exists();

        if ($duplicate) {
            $this->addError('name', 'Tag dengan nama ini sudah ada.');

            return;
        }

        $data = TagData::fromArray($validated);
        $tag ? $tags->update($tag, $data) : $tags->create($data);

        $this->dispatch('close-dialog', name: 'tag-form');
        $this->dispatch('toast', message: 'Tag tersimpan.', type: 'success');
    }

    public function delete(int $id, TagService $tags): void
    {
        $tag = Tag::findOrFail($id);
        $this->authorize('delete', $tag);

        $tags->delete($tag);

        $this->dispatch('toast', message: 'Tag dihapus.', type: 'success');
    }

    /**
     * @return LengthAwarePaginator<int, Tag>
     */
    #[Computed]
    public function tags(): LengthAwarePaginator
    {
        return Tag::query()
            ->withCount('articles')
            ->when($this->search !== '', fn (Builder $query) => $query->where('name', 'like', '%'.$this->search.'%'))
            ->orderBy('name')
            ->paginate(25);
    }

    public function render(): View
    {
        return view('livewire.dashboard.tags.index');
    }
}

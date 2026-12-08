<?php

namespace App\Livewire\Dashboard\Categories;

use App\DTOs\CategoryData;
use App\Models\Category;
use App\Services\CategoryService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.dashboard')]
#[Title('Kategori')]
class Index extends Component
{
    #[Locked]
    public ?int $editingId = null;

    public string $name = '';

    public string $slug = '';

    public string $parentId = '';

    public string $description = '';

    public string $color = '';

    public bool $isActive = true;

    public bool $isOpenToContributors = false;

    public function mount(): void
    {
        $this->authorize('viewAny', Category::class);
    }

    public function create(): void
    {
        $this->authorize('create', Category::class);

        $this->reset('editingId', 'name', 'slug', 'parentId', 'description', 'color', 'isActive', 'isOpenToContributors');
        $this->resetErrorBag();
        $this->dispatch('open-dialog', name: 'category-form');
    }

    public function edit(int $id): void
    {
        $category = Category::findOrFail($id);
        $this->authorize('update', $category);

        $this->editingId = $category->id;
        $this->name = $category->name;
        $this->slug = $category->slug;
        $this->parentId = (string) $category->parent_id;
        $this->description = (string) $category->description;
        $this->color = (string) $category->color;
        $this->isActive = $category->is_active;
        $this->isOpenToContributors = $category->is_open_to_contributors;
        $this->resetErrorBag();

        $this->dispatch('open-dialog', name: 'category-form');
    }

    public function save(CategoryService $categories): void
    {
        $category = $this->editingId ? Category::findOrFail($this->editingId) : null;
        $this->authorize($category ? 'update' : 'create', $category ?? Category::class);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:100', 'alpha_dash:ascii'],
            'parentId' => ['nullable', 'integer', Rule::exists('categories', 'id')->whereNull('parent_id')],
            'description' => ['nullable', 'string', 'max:500'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'isActive' => ['boolean'],
            'isOpenToContributors' => ['boolean'],
        ], attributes: [
            'name' => 'nama',
            'parentId' => 'induk',
            'description' => 'deskripsi',
            'color' => 'warna',
        ]);

        $data = CategoryData::fromArray([
            ...$validated,
            'parent_id' => $validated['parentId'],
            'is_active' => $validated['isActive'],
            'is_open_to_contributors' => $validated['isOpenToContributors'],
        ]);

        try {
            $category ? $categories->update($category, $data) : $categories->create($data);
        } catch (DomainException $exception) {
            $this->addError('parentId', $exception->getMessage());

            return;
        }

        $this->dispatch('close-dialog', name: 'category-form');
        $this->dispatch('toast', message: 'Kategori tersimpan.', type: 'success');
    }

    public function move(int $id, int $direction, CategoryService $categories): void
    {
        $category = Category::findOrFail($id);
        $this->authorize('update', $category);

        $categories->move($category, $direction);
    }

    public function delete(int $id, CategoryService $categories): void
    {
        $category = Category::findOrFail($id);
        $this->authorize('delete', $category);

        try {
            $categories->delete($category);
        } catch (DomainException $exception) {
            $this->dispatch('toast', message: $exception->getMessage(), type: 'error');

            return;
        }

        $this->dispatch('toast', message: 'Kategori dihapus.', type: 'success');
    }

    /**
     * Top-level categories with their sub-categories, in display order.
     *
     * @return Collection<int, Category>
     */
    #[Computed]
    public function tree(): Collection
    {
        return Category::query()
            ->whereNull('parent_id')
            ->with(['children' => fn ($query) => $query->withCount('articles')->orderBy('id')])
            ->withCount('articles')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    public function render(): View
    {
        return view('livewire.dashboard.categories.index');
    }
}

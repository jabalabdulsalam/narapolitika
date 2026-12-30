<?php

namespace App\Livewire\Dashboard\Homepage;

use App\DTOs\HomepageSectionData;
use App\Enums\SectionLayout;
use App\Models\Category;
use App\Models\HomepageSection;
use App\Services\HomepageService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.dashboard')]
#[Title('Tata Letak Beranda')]
class Index extends Component
{
    #[Locked]
    public ?int $editingId = null;

    public string $title = '';

    public string $categoryId = '';

    public string $layout = 'triple';

    public int $itemLimit = 3;

    public bool $isActive = true;

    public function mount(): void
    {
        $this->authorize('viewAny', HomepageSection::class);
    }

    public function create(): void
    {
        $this->authorize('create', HomepageSection::class);

        $this->reset('editingId', 'title', 'categoryId', 'layout', 'itemLimit', 'isActive');
        $this->resetErrorBag();
        $this->dispatch('open-dialog', name: 'section-form');
    }

    public function edit(int $id): void
    {
        $section = HomepageSection::findOrFail($id);
        $this->authorize('update', $section);

        $this->editingId = $section->id;
        $this->title = $section->title;
        $this->categoryId = (string) $section->category_id;
        $this->layout = $section->layout->value;
        $this->itemLimit = $section->item_limit;
        $this->isActive = $section->is_active;
        $this->resetErrorBag();
        $this->dispatch('open-dialog', name: 'section-form');
    }

    /**
     * Fill the title from the chosen category when it is still empty.
     */
    public function updatedCategoryId(string $value): void
    {
        if ($value !== '' && $this->title === '') {
            $this->title = (string) Category::find((int) $value)?->name;
        }
    }

    public function save(HomepageService $homepage): void
    {
        $section = $this->editingId ? HomepageSection::findOrFail($this->editingId) : null;
        $this->authorize($section ? 'update' : 'create', $section ?? HomepageSection::class);

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:100'],
            'categoryId' => ['required', 'integer', Rule::exists('categories', 'id')],
            'layout' => ['required', Rule::enum(SectionLayout::class)],
            'itemLimit' => ['required', 'integer', 'between:1,20'],
            'isActive' => ['boolean'],
        ], attributes: [
            'title' => 'judul',
            'categoryId' => 'kategori',
            'layout' => 'tata letak',
            'itemLimit' => 'jumlah artikel',
        ]);

        $data = HomepageSectionData::fromArray([
            'title' => $validated['title'],
            'category_id' => $validated['categoryId'],
            'layout' => $validated['layout'],
            'item_limit' => $validated['itemLimit'],
            'is_active' => $validated['isActive'],
        ]);

        $section ? $homepage->updateSection($section, $data) : $homepage->createSection($data);

        $this->dispatch('close-dialog', name: 'section-form');
        $this->dispatch('toast', message: 'Section tersimpan.', type: 'success');
    }

    public function move(int $id, int $direction, HomepageService $homepage): void
    {
        $section = HomepageSection::findOrFail($id);
        $this->authorize('update', $section);

        $homepage->moveSection($section, $direction);
    }

    public function delete(int $id, HomepageService $homepage): void
    {
        $section = HomepageSection::findOrFail($id);
        $this->authorize('delete', $section);

        $homepage->deleteSection($section);

        $this->dispatch('toast', message: 'Section dihapus.', type: 'success');
    }

    /**
     * @return Collection<int, HomepageSection>
     */
    #[Computed]
    public function sections(): Collection
    {
        return HomepageSection::query()->with('category:id,name')->orderBy('sort_order')->orderBy('id')->get();
    }

    /**
     * @return Collection<int, Category>
     */
    #[Computed]
    public function categories(): Collection
    {
        return Category::query()->orderBy('name')->get(['id', 'name']);
    }

    public function render(): View
    {
        return view('livewire.dashboard.homepage.index', ['layouts' => SectionLayout::cases()]);
    }
}

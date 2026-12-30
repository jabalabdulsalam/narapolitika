<?php

namespace App\Livewire\Dashboard\Menus;

use App\DTOs\MenuData;
use App\Enums\MenuLocation;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Page;
use App\Services\MenuService;
use App\Services\SettingService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.dashboard')]
#[Title('Menu')]
class Index extends Component
{
    #[Url]
    public string $location = 'main';

    #[Locked]
    public ?int $editingId = null;

    public string $label = '';

    public string $linkType = 'category';

    public string $url = '';

    public string $categoryId = '';

    public string $pageId = '';

    public string $parentId = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Menu::class);

        if (! MenuLocation::tryFrom($this->location)) {
            $this->location = MenuLocation::Main->value;
        }
    }

    public function create(): void
    {
        $this->authorize('create', Menu::class);

        $this->reset('editingId', 'label', 'linkType', 'url', 'categoryId', 'pageId', 'parentId');
        $this->resetErrorBag();
        $this->dispatch('open-dialog', name: 'menu-form');
    }

    public function edit(int $id): void
    {
        $menu = Menu::findOrFail($id);
        $this->authorize('update', $menu);

        $this->editingId = $menu->id;
        $this->label = $menu->label;
        $this->linkType = $menu->category_id ? 'category' : ($menu->page_id ? 'page' : 'url');
        $this->url = (string) $menu->url;
        $this->categoryId = (string) $menu->category_id;
        $this->pageId = (string) $menu->page_id;
        $this->parentId = (string) $menu->parent_id;
        $this->resetErrorBag();
        $this->dispatch('open-dialog', name: 'menu-form');
    }

    public function save(MenuService $menus): void
    {
        $menu = $this->editingId ? Menu::findOrFail($this->editingId) : null;
        $this->authorize($menu ? 'update' : 'create', $menu ?? Menu::class);

        $validated = $this->validate([
            'location' => ['required', Rule::enum(MenuLocation::class)],
            'label' => ['required', 'string', 'max:60'],
            'linkType' => ['required', Rule::in(['category', 'page', 'url'])],
            'categoryId' => ['exclude_unless:linkType,category', 'required', 'integer', Rule::exists('categories', 'id')],
            'pageId' => ['exclude_unless:linkType,page', 'required', 'integer', Rule::exists('pages', 'id')],
            'url' => ['exclude_unless:linkType,url', 'required', 'string', 'max:255', 'regex:#^(https?://|/)#'],
            'parentId' => ['nullable', 'integer', Rule::exists('menus', 'id')],
        ], [
            'url.regex' => 'Tautan harus diawali https://, http://, atau /.',
        ], [
            'label' => 'label',
            'categoryId' => 'kategori',
            'pageId' => 'halaman',
            'url' => 'tautan',
            'parentId' => 'induk',
        ]);

        $data = MenuData::fromArray([
            'location' => $validated['location'],
            'label' => $validated['label'],
            'parent_id' => $validated['parentId'],
            'category_id' => $validated['categoryId'] ?? null,
            'page_id' => $validated['pageId'] ?? null,
            'url' => $validated['url'] ?? null,
        ]);

        try {
            $menu ? $menus->update($menu, $data) : $menus->create($data);
        } catch (DomainException $exception) {
            $this->addError('parentId', $exception->getMessage());

            return;
        }

        $this->dispatch('close-dialog', name: 'menu-form');
        $this->dispatch('toast', message: 'Menu tersimpan.', type: 'success');
    }

    public function move(int $id, int $direction, MenuService $menus): void
    {
        $menu = Menu::findOrFail($id);
        $this->authorize('update', $menu);

        $menus->move($menu, $direction);
    }

    public function delete(int $id, MenuService $menus): void
    {
        $menu = Menu::findOrFail($id);
        $this->authorize('delete', $menu);

        $menus->delete($menu);

        $this->dispatch('toast', message: 'Menu dihapus.', type: 'success');
    }

    /**
     * @return Collection<int, Menu>
     */
    #[Computed]
    public function items(): Collection
    {
        return Menu::query()
            ->where('location', $this->location)
            ->whereNull('parent_id')
            ->with([
                'category:id,name',
                'page:id,title',
                'children' => fn ($query) => $query->with(['category:id,name', 'page:id,title'])->orderBy('sort_order')->orderBy('id'),
            ])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return Collection<int, Category>
     */
    #[Computed]
    public function categories(): Collection
    {
        return Category::query()->orderBy('name')->get(['id', 'name']);
    }

    /**
     * @return Collection<int, Page>
     */
    #[Computed]
    public function pages(): Collection
    {
        return Page::query()->orderBy('title')->get(['id', 'title']);
    }

    public function render(): View
    {
        return view('livewire.dashboard.menus.index', ['locations' => MenuLocation::cases(), 'footerTitles' => app(SettingService::class)->footerTitles()]);
    }
}

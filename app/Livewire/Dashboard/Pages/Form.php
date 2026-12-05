<?php

namespace App\Livewire\Dashboard\Pages;

use App\DTOs\PageData;
use App\Enums\PageTemplate;
use App\Models\Page;
use App\Services\PageService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.dashboard')]
class Form extends Component
{
    #[Locked]
    public ?Page $page = null;

    public string $title = '';

    public string $slug = '';

    public string $content = '';

    public string $template = 'default';

    public bool $isPublished = true;

    public string $metaTitle = '';

    public string $metaDescription = '';

    public function mount(?Page $page = null): void
    {
        if ($page?->exists) {
            $this->authorize('update', $page);
            $this->page = $page;
            $this->title = $page->title;
            $this->slug = $page->slug;
            $this->content = $page->content;
            $this->template = $page->template->value;
            $this->isPublished = $page->is_published;
            $this->metaTitle = (string) $page->meta_title;
            $this->metaDescription = (string) $page->meta_description;
        } else {
            $this->authorize('create', Page::class);
        }
    }

    public function save(PageService $pages): void
    {
        $this->page ? $this->authorize('update', $this->page) : $this->authorize('create', Page::class);

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:100', 'alpha_dash:ascii', Rule::notIn(PageService::RESERVED_SLUGS)],
            'content' => ['nullable', 'string', 'max:200000'],
            'template' => ['required', Rule::enum(PageTemplate::class)],
            'isPublished' => ['boolean'],
            'metaTitle' => ['nullable', 'string', 'max:70'],
            'metaDescription' => ['nullable', 'string', 'max:160'],
        ], attributes: [
            'title' => 'judul',
            'content' => 'konten',
            'metaTitle' => 'judul SEO',
            'metaDescription' => 'deskripsi SEO',
        ]);

        $data = PageData::fromArray([
            ...$validated,
            'is_published' => $validated['isPublished'],
            'meta_title' => $validated['metaTitle'],
            'meta_description' => $validated['metaDescription'],
        ]);

        try {
            $this->page = $this->page ? $pages->update($this->page, $data) : $pages->create($data);
        } catch (DomainException $exception) {
            $this->addError('slug', $exception->getMessage());

            return;
        }

        session()->flash('toast', ['message' => 'Halaman tersimpan.', 'type' => 'success']);
        $this->redirectRoute('dashboard.pages.index', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.dashboard.pages.form', ['templates' => PageTemplate::cases()])
            ->title($this->page ? 'Edit halaman' : 'Tambah halaman');
    }
}

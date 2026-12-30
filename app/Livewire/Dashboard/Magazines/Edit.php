<?php

namespace App\Livewire\Dashboard\Magazines;

use App\Enums\MagazineLayout;
use App\Models\Article;
use App\Models\MagazineIssue;
use App\Models\Media;
use App\Services\MagazineService;
use App\Services\PublicArticleService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Layout('layouts.dashboard')]
#[Title('Edit e-tabloid')]
class Edit extends Component
{
    public MagazineIssue $issue;

    #[Validate('required|string|max:255')]
    public string $title = '';

    public function mount(MagazineIssue $issue): void
    {
        Gate::authorize('manage-magazine');

        $this->issue = $issue;
        $this->title = $issue->title;
    }

    public function save(MagazineService $magazines): void
    {
        Gate::authorize('manage-magazine');
        $this->validate();

        $magazines->rename($this->issue, $this->title);

        $this->dispatch('toast', message: 'Judul disimpan.', type: 'success');
    }

    public function togglePublished(MagazineService $magazines): void
    {
        Gate::authorize('manage-magazine');

        $publish = $this->issue->published_at === null;

        if ($publish && $this->issue->articles()->doesntExist()) {
            $this->dispatch('toast', message: 'Edisi tanpa artikel tidak bisa diterbitkan.', type: 'error');

            return;
        }

        $magazines->setPublished($this->issue, $publish);

        $this->dispatch('toast', message: $publish ? 'Edisi diterbitkan.' : 'Edisi dikembalikan ke draf.', type: 'success');
    }

    #[On('article-selected')]
    public function addArticle(int $id, string $target, MagazineService $magazines, PublicArticleService $articles): void
    {
        if ($target !== 'magazine') {
            return;
        }

        Gate::authorize('manage-magazine');

        $added = $magazines->add($this->issue, $articles->query()->findOrFail($id));

        $this->dispatch('toast', message: $added ? 'Artikel ditambahkan ke edisi.' : 'Artikel sudah ada di edisi ini.', type: $added ? 'success' : 'error');
    }

    /**
     * An empty layout returns the article to the automatic template.
     */
    public function setLayout(int $id, string $layout, MagazineService $magazines): void
    {
        Gate::authorize('manage-magazine');

        $article = $this->issue->articles()->findOrFail($id);
        $magazines->setLayout($this->issue, $article, $layout === '' ? null : MagazineLayout::from($layout));

        $this->dispatch('toast', message: 'Tata letak disimpan.', type: 'success');
    }

    #[On('media-selected')]
    public function selectCover(int $id, string $target, MagazineService $magazines): void
    {
        if ($target !== 'magazine-cover') {
            return;
        }

        Gate::authorize('manage-magazine');
        $cover = Media::findOrFail($id);
        $this->authorize('view', $cover);

        $magazines->setCover($this->issue, $cover);
        $this->issue->load('coverMedia');

        $this->dispatch('toast', message: 'Sampul disimpan.', type: 'success');
    }

    public function removeCover(MagazineService $magazines): void
    {
        Gate::authorize('manage-magazine');

        $magazines->setCover($this->issue, null);
        $this->issue->load('coverMedia');
    }

    public function remove(int $id, MagazineService $magazines): void
    {
        Gate::authorize('manage-magazine');

        $magazines->remove($this->issue, Article::findOrFail($id));
    }

    public function move(int $id, int $position, MagazineService $magazines): void
    {
        Gate::authorize('manage-magazine');

        $magazines->move($this->issue, Article::findOrFail($id), $position);
    }

    /**
     * @return Collection<int, Article>
     */
    #[Computed]
    public function articles(): Collection
    {
        return $this->issue->articles()->with(['category:id,name', 'featuredMedia'])->get();
    }

    public function render(): View
    {
        return view('livewire.dashboard.magazines.edit');
    }
}

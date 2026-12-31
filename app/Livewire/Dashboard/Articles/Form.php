<?php

namespace App\Livewire\Dashboard\Articles;

use App\Enums\ArticleStatus;
use App\Exceptions\InvalidArticleTransition;
use App\Livewire\Forms\ArticleForm;
use App\Models\Article;
use App\Models\ArticleStatusLog;
use App\Models\Category;
use App\Models\Media;
use App\Models\Tag;
use App\Models\User;
use App\Services\ArticleService;
use App\Services\ArticleWorkflowService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Renderless;
use Livewire\Component;

#[Layout('layouts.dashboard')]
class Form extends Component
{
    public ArticleForm $form;

    #[Locked]
    public ?Article $article = null;

    public bool $slugEdited = false;

    #[Locked]
    public string $savedHash = '';

    public function mount(?Article $article = null): void
    {
        if ($article?->exists) {
            $this->authorize('update', $article);
            $this->article = $article;
            $this->form->fillFromArticle($article->load(['categories:id', 'tags:id,name']));
            $this->slugEdited = true;
        } else {
            $this->authorize('create', Article::class);
        }

        $this->savedHash = $this->formHash();
    }

    public function updatedForm(mixed $value, string $key): void
    {
        if ($key === 'slug') {
            $this->slugEdited = $value !== '';
        }

        if ($key === 'title' && ! $this->slugEdited && ! $this->slugLocked) {
            $this->form->slug = Str::slug($this->form->title);
        }
    }

    public function save(ArticleService $articles): void
    {
        $this->persist($articles);

        if ($this->article->wasRecentlyCreated) {
            session()->flash('toast', ['message' => 'Draf tersimpan.', 'type' => 'success']);
            $this->redirectRoute('dashboard.articles.edit', $this->article, navigate: true);

            return;
        }

        $this->dispatch('toast', message: 'Artikel tersimpan.', type: 'success');
    }

    public function submit(ArticleService $articles, ArticleWorkflowService $workflow): void
    {
        $this->persist($articles);
        $this->authorize('submit', $this->article);

        try {
            $workflow->submit($this->article, auth()->user());
        } catch (InvalidArticleTransition $exception) {
            $this->addError('form.content', $exception->getMessage());

            return;
        }

        session()->flash('toast', ['message' => 'Artikel diajukan untuk ditinjau.', 'type' => 'success']);
        $this->redirectRoute('dashboard.articles.index', navigate: true);
    }

    /**
     * Admin shortcut for their own drafts: submit and approve in one step, both logged.
     */
    public function publishNow(ArticleService $articles, ArticleWorkflowService $workflow): void
    {
        $this->authorize('review', Article::class);
        $this->persist($articles);

        try {
            $workflow->submit($this->article, auth()->user());
            $workflow->publish($this->article, auth()->user());
        } catch (InvalidArticleTransition $exception) {
            $this->addError('form.content', $exception->getMessage());

            return;
        }

        session()->flash('toast', ['message' => 'Artikel diterbitkan.', 'type' => 'success']);
        $this->redirectRoute('dashboard.articles.index', navigate: true);
    }

    /**
     * Silently save drafts on an interval; skipped when nothing changed or the form is not yet valid.
     */
    #[Renderless]
    public function autosave(ArticleService $articles): void
    {
        if (! $this->canAutosave || $this->formHash() === $this->savedHash) {
            return;
        }

        try {
            $isNew = $this->article === null;
            $this->persist($articles);
        } catch (ValidationException) {
            $this->resetErrorBag();

            return;
        }

        if ($isNew) {
            $this->js('history.replaceState(history.state, "", '.json_encode(route('dashboard.articles.edit', $this->article)).')');
        }

        $this->dispatch('autosaved', time: now()->format('H:i'));
    }

    #[On('media-selected')]
    public function selectMedia(int $id, string $target, string $url = '', string $alt = ''): void
    {
        if ($target !== 'featured') {
            return;
        }

        $this->authorize('view', Media::findOrFail($id));
        $this->form->featuredMediaId = $id;
    }

    public function removeFeaturedMedia(): void
    {
        $this->form->featuredMediaId = null;
    }

    #[Computed]
    public function slugLocked(): bool
    {
        return $this->article !== null && app(ArticleService::class)->isSlugLocked($this->article, auth()->user());
    }

    #[Computed]
    public function canAutosave(): bool
    {
        return $this->article === null
            || in_array($this->article->status, [ArticleStatus::Draft, ArticleStatus::Rejected], true);
    }

    #[Computed]
    public function rejection(): ?ArticleStatusLog
    {
        if ($this->article?->status !== ArticleStatus::Rejected) {
            return null;
        }

        return $this->article->statusLogs()
            ->where('to_status', ArticleStatus::Rejected)
            ->with('user:id,name')
            ->latest('id')
            ->first();
    }

    #[Computed]
    public function featuredMedia(): ?Media
    {
        return $this->form->featuredMediaId ? Media::find($this->form->featuredMediaId) : null;
    }

    #[Computed]
    public function writer(): User
    {
        return $this->article?->author ?? auth()->user();
    }

    /**
     * Categories ordered as a tree, with sub-categories indented below their parent.
     * Contributors get a flat list of the categories open to them.
     *
     * @return Collection<int, array{id: int, label: string}>
     */
    #[Computed]
    public function categoryOptions(): Collection
    {
        if ($this->writer->isContributor()) {
            return Category::query()->openToContributors()->orderBy('sort_order')->orderBy('name')->get(['id', 'name'])
                ->map(fn (Category $category): array => ['id' => $category->id, 'label' => $category->name]);
        }

        $categories = Category::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'parent_id', 'name']);
        $byParent = $categories->groupBy(fn (Category $category): string => (string) $category->parent_id);

        $flatten = function (string $parentId, int $depth) use (&$flatten, $byParent): Collection {
            return collect($byParent->get($parentId, []))->flatMap(fn (Category $category): array => [
                ['id' => $category->id, 'label' => str_repeat('— ', $depth).$category->name],
                ...$flatten((string) $category->id, $depth + 1),
            ]);
        };

        return $flatten('', 0);
    }

    /**
     * @return Collection<int, string>
     */
    #[Computed]
    public function tagSuggestions(): Collection
    {
        return Tag::query()->orderBy('name')->limit(500)->pluck('name');
    }

    public function render(): View
    {
        return view('livewire.dashboard.articles.form')
            ->title($this->article ? 'Edit artikel' : 'Tulis artikel');
    }

    /**
     * Autosave and a button click can leave a new form at the same time, both without an article;
     * the first creates it and the others reuse it instead of creating a duplicate.
     */
    private function persist(ArticleService $articles): void
    {
        if ($this->article) {
            $this->write($articles);

            return;
        }

        $key = 'article-form:'.$this->getId();

        Cache::lock($key.':lock', 10)->block(5, function () use ($articles, $key): void {
            $this->article = Article::find(Cache::get($key));

            // Already submitted by the other request; saving again would edit a locked article.
            if ($this->article && ! in_array($this->article->status, [ArticleStatus::Draft, ArticleStatus::Rejected], true)) {
                return;
            }

            $this->write($articles);
            Cache::put($key, $this->article->id, now()->addHour());
        });
    }

    private function write(ArticleService $articles): void
    {
        if ($this->article) {
            $this->authorize('update', $this->article);
        } else {
            $this->authorize('create', Article::class);
        }

        $this->form->forWriter($this->writer)->validate();
        $data = $this->form->toData();

        $this->article = $this->article
            ? $articles->update($this->article, $data, auth()->user())
            : $articles->create($data, auth()->user());

        $this->form->slug = $this->article->slug;
        $this->slugEdited = true;
        $this->savedHash = $this->formHash();
    }

    private function formHash(): string
    {
        return md5(serialize($this->form->all()));
    }
}

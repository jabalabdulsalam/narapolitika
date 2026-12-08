<?php

namespace App\Livewire\Dashboard\Articles;

use App\Enums\ArticleStatus;
use App\Exceptions\InvalidArticleTransition;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use App\Services\ArticleService;
use App\Services\ArticleWorkflowService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.dashboard')]
#[Title('Artikel')]
class Index extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(as: 'category', except: '')]
    public string $categoryId = '';

    #[Url(as: 'author', except: '')]
    public string $authorId = '';

    /** @var list<string> */
    public array $selected = [];

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status', 'categoryId', 'authorId'], true)) {
            $this->resetPage();
            $this->selected = [];
        }
    }

    public function delete(int $id, ArticleService $articles): void
    {
        $article = $this->query()->findOrFail($id);
        $this->authorize('delete', $article);

        $articles->delete($article);
        $this->selected = array_values(array_diff($this->selected, [(string) $id]));

        $this->dispatch('toast', message: 'Artikel dihapus.', type: 'success');
    }

    public function submit(int $id, ArticleWorkflowService $workflow): void
    {
        $article = $this->query()->findOrFail($id);
        $this->authorize('submit', $article);

        $this->runTransition(fn () => $workflow->submit($article, auth()->user()), 'Artikel diajukan untuk ditinjau.');
    }

    public function unpublish(int $id, ArticleWorkflowService $workflow): void
    {
        $this->authorize('review', Article::class);
        $article = $this->query()->findOrFail($id);

        $this->runTransition(fn () => $workflow->unpublish($article, auth()->user()), 'Artikel ditarik ke draf.');
    }

    public function archive(int $id, ArticleWorkflowService $workflow): void
    {
        $this->authorize('review', Article::class);
        $article = $this->query()->findOrFail($id);

        $this->runTransition(fn () => $workflow->archive($article, auth()->user()), 'Artikel diarsipkan.');
    }

    public function deleteSelected(ArticleService $articles): void
    {
        $deleted = 0;

        foreach ($this->query()->whereKey($this->selected)->get() as $article) {
            if (auth()->user()->can('delete', $article)) {
                $articles->delete($article);
                $deleted++;
            }
        }

        $skipped = count($this->selected) - $deleted;
        $this->selected = [];
        $this->dispatch('close-dialog', name: 'delete-selected');

        $this->dispatch('toast',
            message: $skipped > 0 ? "{$deleted} artikel dihapus, {$skipped} dilewati karena tidak dapat dihapus." : "{$deleted} artikel dihapus.",
            type: $skipped > 0 ? 'default' : 'success',
        );
    }

    /**
     * @return LengthAwarePaginator<int, Article>
     */
    #[Computed]
    public function articles(): LengthAwarePaginator
    {
        return $this->query()
            ->with(['author:id,name', 'category:id,name'])
            ->when($this->search !== '', fn (Builder $query) => $query->where('title', 'like', '%'.$this->search.'%'))
            ->when(ArticleStatus::tryFrom($this->status), fn (Builder $query, ArticleStatus $status) => $query->where('status', $status))
            ->when($this->categoryId !== '', fn (Builder $query) => $query->where('category_id', (int) $this->categoryId))
            ->when($this->authorId !== '' && auth()->user()->isEditorialStaff(), fn (Builder $query) => $query->where('author_id', (int) $this->authorId))
            ->latest('updated_at')
            ->paginate(15);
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
     * @return Collection<int, User>
     */
    #[Computed]
    public function authors(): Collection
    {
        return auth()->user()->isEditorialStaff() ? User::query()->orderBy('name')->get(['id', 'name']) : collect();
    }

    public function render(): View
    {
        return view('livewire.dashboard.articles.index', [
            'statuses' => ArticleStatus::cases(),
        ]);
    }

    private function runTransition(callable $transition, string $message): void
    {
        try {
            $transition();
        } catch (InvalidArticleTransition $exception) {
            $this->dispatch('toast', message: $exception->getMessage(), type: 'error');

            return;
        }

        $this->dispatch('toast', message: $message, type: 'success');
    }

    /**
     * Admins see every article; authors only their own.
     *
     * @return Builder<Article>
     */
    private function query(): Builder
    {
        $user = auth()->user();

        return Article::query()->unless($user->isEditorialStaff(), fn (Builder $query) => $query->where('author_id', $user->id));
    }
}

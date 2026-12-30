<?php

namespace App\Livewire\Dashboard\Articles;

use App\Models\Article;
use App\Services\PublicArticleService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Searches published articles for internal links and "Baca Juga" blocks in the editor, and for magazine issues.
 */
class ArticlePicker extends Component
{
    private const MAX_RESULTS = 10;

    /** 'link', 'read-also', or 'magazine' */
    public string $target = '';

    public string $search = '';

    #[On('open-article-picker')]
    public function open(string $target): void
    {
        $this->target = $target;
        $this->search = '';
        $this->dispatch('open-dialog', name: 'article-picker');
    }

    public function select(int $id, PublicArticleService $articles): void
    {
        $article = $this->publishedQuery($articles)->findOrFail($id);

        $this->dispatch(
            'article-selected',
            id: $article->id,
            title: $article->title,
            url: route('articles.show', $article->slug, absolute: false),
            target: $this->target,
        );
        $this->dispatch('close-dialog', name: 'article-picker');
    }

    /**
     * @return Collection<int, Article>
     */
    #[Computed]
    public function results(): Collection
    {
        return $this->publishedQuery(app(PublicArticleService::class))
            ->when(trim($this->search) !== '', fn (Builder $query) => $query->where('title', 'like', '%'.trim($this->search).'%'))
            ->latest('published_at')
            ->limit(self::MAX_RESULTS)
            ->get(['id', 'title', 'slug', 'published_at']);
    }

    public function render(): View
    {
        return view('livewire.dashboard.articles.article-picker');
    }

    /**
     * @return Builder<Article>
     */
    private function publishedQuery(PublicArticleService $articles): Builder
    {
        return $articles->query()->without(['category', 'featuredMedia']);
    }
}

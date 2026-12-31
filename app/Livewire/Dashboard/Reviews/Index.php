<?php

namespace App\Livewire\Dashboard\Reviews;

use App\Enums\ArticleStatus;
use App\Exceptions\InvalidArticleTransition;
use App\Models\Article;
use App\Services\ArticleWorkflowService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.dashboard')]
#[Title('Tinjauan')]
class Index extends Component
{
    #[Url(as: 'article')]
    public ?int $selectedId = null;

    public string $scheduledAt = '';

    public string $note = '';

    public function mount(): void
    {
        $this->authorize('review', Article::class);

        $this->selectedId ??= $this->pending->first()?->id;
    }

    public function select(int $id): void
    {
        $this->selectedId = $id;
        $this->reset('scheduledAt', 'note');
        $this->resetErrorBag();
    }

    public function publish(ArticleWorkflowService $workflow): void
    {
        $this->runTransition(fn (Article $article) => $workflow->publish($article, auth()->user()), 'Artikel diterbitkan.');
    }

    public function schedule(ArticleWorkflowService $workflow): void
    {
        $this->validate(
            ['scheduledAt' => ['required', 'date', 'after:now']],
            attributes: ['scheduledAt' => 'waktu terbit'],
        );

        $at = Carbon::parse($this->scheduledAt);

        $this->runTransition(
            fn (Article $article) => $workflow->publish($article, auth()->user(), $at),
            'Artikel dijadwalkan terbit '.$at->translatedFormat('d F Y, H:i').' WIB.',
        );
    }

    public function reject(ArticleWorkflowService $workflow): void
    {
        $this->validate(
            ['note' => ['required', 'string', 'max:2000']],
            attributes: ['note' => 'catatan'],
        );

        $this->runTransition(fn (Article $article) => $workflow->reject($article, auth()->user(), $this->note), 'Artikel dikembalikan ke penulis untuk direvisi.');
        $this->dispatch('close-dialog', name: 'reject-article');
    }

    /**
     * @return Collection<int, Article>
     */
    #[Computed]
    public function pending(): Collection
    {
        return Article::query()
            ->where('status', ArticleStatus::Pending)
            ->with(['author:id,name', 'category:id,name'])
            ->oldest('updated_at')
            ->get();
    }

    /**
     * @return Collection<int, Article>
     */
    #[Computed]
    public function scheduled(): Collection
    {
        return Article::query()
            ->where('status', ArticleStatus::Scheduled)
            ->with('author:id,name')
            ->orderBy('published_at')
            ->get();
    }

    #[Computed]
    public function selected(): ?Article
    {
        return $this->pending->firstWhere('id', $this->selectedId)?->load(['featuredMedia', 'tags:id,name']);
    }

    public function render(): View
    {
        return view('livewire.dashboard.reviews.index');
    }

    /**
     * @param  callable(Article): void  $transition
     */
    private function runTransition(callable $transition, string $message): void
    {
        $this->authorize('review', Article::class);
        $article = Article::query()->where('status', ArticleStatus::Pending)->findOrFail($this->selectedId);

        try {
            $transition($article);
        } catch (InvalidArticleTransition $exception) {
            $this->dispatch('toast', message: $exception->getMessage(), type: 'error');

            return;
        }

        unset($this->pending, $this->scheduled, $this->selected);
        $this->selectedId = $this->pending->first()?->id;
        $this->reset('scheduledAt', 'note');

        $this->dispatch('toast', message: $message, type: 'success');
    }
}

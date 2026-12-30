<?php

namespace App\Services;

use App\DTOs\Public\MagazineIssueCardData;
use App\DTOs\Public\MagazineIssueData;
use App\Models\Article;
use App\Models\MagazineIssue;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Weekly magazine issues compiled from the most-read articles published in a Monday–Sunday week.
 */
class MagazineService
{
    public const MAX_ARTICLES = 30;

    /**
     * Creates the draft issue for the week starting on the given Monday; returns null when it already exists or the week has no articles.
     */
    public function generate(CarbonInterface $weekStart): ?MagazineIssue
    {
        $weekStart = $weekStart->toImmutable()->startOfWeek();

        if (MagazineIssue::query()->whereDate('week_start', $weekStart)->exists()) {
            return null;
        }

        $articleIds = Article::query()
            ->published()
            ->whereBetween('published_at', [$weekStart, $weekStart->endOfWeek()])
            ->orderByDesc('views_count')
            ->latest('published_at')
            ->limit(self::MAX_ARTICLES)
            ->pluck('id');

        if ($articleIds->isEmpty()) {
            return null;
        }

        return DB::transaction(function () use ($weekStart, $articleIds): MagazineIssue {
            $issue = MagazineIssue::create([
                'title' => 'Majalah Mingguan '.$weekStart->translatedFormat('d M').' – '.$weekStart->endOfWeek()->translatedFormat('d M Y'),
                'slug' => $weekStart->format('o-\wW'),
                'week_start' => $weekStart,
            ]);

            $issue->articles()->attach($articleIds->values()->mapWithKeys(fn (int $id, int $index): array => [$id => ['position' => $index + 1]]));

            return $issue;
        });
    }

    public function rename(MagazineIssue $issue, string $title): void
    {
        $issue->update(['title' => $title]);
    }

    public function setPublished(MagazineIssue $issue, bool $published): void
    {
        $issue->update(['published_at' => $published ? ($issue->published_at ?? now()) : null]);
    }

    /**
     * Appends the article to the end of the issue; returns false when it is already in it.
     */
    public function add(MagazineIssue $issue, Article $article): bool
    {
        if ($issue->articles()->where('articles.id', $article->id)->exists()) {
            return false;
        }

        $issue->articles()->attach($article->id, ['position' => $issue->articles()->count() + 1]);

        return true;
    }

    public function remove(MagazineIssue $issue, Article $article): void
    {
        DB::transaction(function () use ($issue, $article): void {
            $issue->articles()->detach($article->id);
            $this->renumber($issue, $issue->articles()->pluck('articles.id')->all());
        });
    }

    /**
     * Moves the article to a zero-based position in the issue.
     */
    public function move(MagazineIssue $issue, Article $article, int $position): void
    {
        $ids = SortOrder::reposition($issue->articles()->pluck('articles.id')->all(), fn (int|string $id): bool => (int) $id === $article->id, $position);

        if ($ids !== null) {
            DB::transaction(fn () => $this->renumber($issue, $ids));
        }
    }

    /**
     * Published issues, newest week first.
     *
     * shortcut: no pagination (one issue per week); paginate once the archive grows past a few years.
     *
     * @return list<MagazineIssueCardData>
     */
    public function publishedIssues(): array
    {
        return MagazineIssue::query()
            ->published()
            ->withCount(['articles' => fn ($query) => $query->published()])
            ->with(['articles' => fn ($query) => $query->published()->with('featuredMedia')->limit(1)])
            ->orderByDesc('week_start')
            ->get()
            ->map(fn (MagazineIssue $issue): MagazineIssueCardData => MagazineIssueCardData::fromModel($issue))
            ->all();
    }

    public function publishedIssue(string $slug): MagazineIssueData
    {
        $issue = MagazineIssue::query()
            ->published()
            ->where('slug', $slug)
            ->with(['articles' => fn ($query) => $query->published()->with(['category', 'featuredMedia'])])
            ->firstOrFail();

        return MagazineIssueData::fromModel($issue);
    }

    /**
     * @param  list<int>  $orderedArticleIds
     */
    private function renumber(MagazineIssue $issue, array $orderedArticleIds): void
    {
        foreach ($orderedArticleIds as $index => $articleId) {
            $issue->articles()->updateExistingPivot($articleId, ['position' => $index + 1]);
        }
    }
}

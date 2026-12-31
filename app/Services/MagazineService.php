<?php

namespace App\Services;

use App\DTOs\Public\MagazineIssueCardData;
use App\DTOs\Public\MagazineIssueData;
use App\DTOs\Public\MagazineIssueDetailData;
use App\Enums\MagazineLayout;
use App\Models\Article;
use App\Models\MagazineIssue;
use App\Models\Media;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/**
 * Monthly magazine issues compiled from the most-read articles published in a calendar month.
 */
class MagazineService
{
    public const MAX_ARTICLES = 50;

    public function __construct(private ArticleContentRenderer $renderer) {}

    /**
     * First day of the latest calendar month that has fully ended by the given day.
     */
    public function lastCompletedPeriodStart(CarbonInterface $today): CarbonImmutable
    {
        return $today->toImmutable()->startOfMonth()->subMonthNoOverflow();
    }

    /**
     * Creates the draft issue for the month containing the given day; returns null when it already exists or the month has no articles.
     */
    public function generate(CarbonInterface $month): ?MagazineIssue
    {
        $periodStart = $month->toImmutable()->startOfMonth();
        $periodEnd = $periodStart->endOfMonth();

        if (MagazineIssue::query()->whereDate('week_start', $periodStart)->exists()) {
            return null;
        }

        $articleIds = Article::query()
            ->published()
            ->whereBetween('published_at', [$periodStart, $periodEnd])
            ->orderByDesc('views_count')
            ->latest('published_at')
            ->limit(self::MAX_ARTICLES)
            ->pluck('id');

        if ($articleIds->isEmpty()) {
            return null;
        }

        return DB::transaction(function () use ($periodStart, $periodEnd, $articleIds): MagazineIssue {
            $issue = MagazineIssue::create([
                'title' => 'E-Tabloid '.$periodStart->translatedFormat('F Y'),
                'slug' => $periodStart->format('Y-m'),
                'week_start' => $periodStart,
                'period_end' => $periodEnd->startOfDay(),
            ]);

            $issue->articles()->attach($articleIds->values()->mapWithKeys(fn (int $id, int $index): array => [$id => ['position' => $index + 1]]));

            return $issue;
        });
    }

    public function rename(MagazineIssue $issue, string $title): void
    {
        $issue->update(['title' => $title]);
    }

    /**
     * Null returns the article to the automatic template.
     */
    public function setLayout(MagazineIssue $issue, Article $article, ?MagazineLayout $layout): void
    {
        $issue->articles()->updateExistingPivot($article->id, ['layout' => $layout?->value]);
    }

    public function setCover(MagazineIssue $issue, ?Media $cover): void
    {
        $issue->update(['cover_media_id' => $cover?->id]);
    }

    public function delete(MagazineIssue $issue): void
    {
        $issue->delete();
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
     * Published issues, newest first, each numbered within its year ("Edisi 3 · 2027").
     *
     * shortcut: no pagination (one issue per month); paginate once the archive grows past a few years.
     * shortcut: numbers count published issues only, so publishing an older draft later renumbers that year; store the number if editors need it fixed.
     *
     * @return list<MagazineIssueCardData>
     */
    public function publishedIssues(): array
    {
        $issues = MagazineIssue::query()
            ->published()
            ->withCount(['articles' => fn ($query) => $query->published()])
            ->with(['coverMedia', 'articles' => fn ($query) => $query->published()->with('featuredMedia')->limit(1)])
            ->orderByDesc('week_start')
            ->get();

        $countPerYear = [];
        $editions = $issues->sortBy('week_start')->mapWithKeys(function (MagazineIssue $issue) use (&$countPerYear): array {
            $year = $issue->week_start->year;
            $countPerYear[$year] = ($countPerYear[$year] ?? 0) + 1;

            return [$issue->id => $countPerYear[$year]];
        });

        return $issues->map(fn (MagazineIssue $issue): MagazineIssueCardData => MagazineIssueCardData::fromModel($issue, $editions[$issue->id]))->all();
    }

    public const OTHER_ISSUES = 4;

    /**
     * Published issue for its landing page, with the newest other issues beside it.
     */
    public function issueDetail(string $slug): MagazineIssueDetailData
    {
        $cards = collect($this->publishedIssues());
        $url = route('magazines.show', $slug, absolute: false);
        $card = $cards->firstWhere('url', $url) ?? throw (new ModelNotFoundException)->setModel(MagazineIssue::class, [$slug]);

        $articles = MagazineIssue::query()->where('slug', $slug)->sole()
            ->articles()->published()->with('category')->get(['articles.id', 'articles.title', 'articles.category_id']);

        return new MagazineIssueDetailData(
            issue: $card,
            contents: $articles->map(fn (Article $article): array => ['id' => $article->id, 'title' => $article->title, 'category' => $article->category?->name])->all(),
            others: $cards->reject(fn (MagazineIssueCardData $other): bool => $other->url === $url)->take(self::OTHER_ISSUES)->values()->all(),
        );
    }

    public function publishedIssue(string $slug): MagazineIssueData
    {
        $issue = MagazineIssue::query()
            ->published()
            ->where('slug', $slug)
            ->with(['coverMedia', 'articles' => fn ($query) => $query->published()->with(['category', 'featuredMedia'])])
            ->firstOrFail();

        return MagazineIssueData::fromModel($issue, fn (Article $article): string => $this->renderer->render($article->content)->html);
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

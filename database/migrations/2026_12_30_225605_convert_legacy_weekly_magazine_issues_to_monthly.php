<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Weekly issues from before the monthly switch become the issue of the month holding most of their week (ISO Thursday rule).
 * They merge into that month's issue when it already exists; otherwise they keep their slug so shared links still resolve.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('magazine_issues')->orderBy('week_start')->get() as $issue) {
            $weekStart = CarbonImmutable::parse($issue->week_start);

            if ($weekStart->day === 1) {
                continue;
            }

            $month = $weekStart->addDays(3)->startOfMonth();
            $monthlyIssue = DB::table('magazine_issues')->whereDate('week_start', $month)->first();

            if ($monthlyIssue !== null) {
                $this->mergeInto($issue->id, $monthlyIssue->id);

                continue;
            }

            $isDefaultTitle = str_starts_with($issue->title, 'E-Tabloid ') || str_starts_with($issue->title, 'Majalah Mingguan');

            DB::table('magazine_issues')->where('id', $issue->id)->update([
                'week_start' => $month->toDateString(),
                'period_end' => $month->endOfMonth()->toDateString(),
                'title' => $isDefaultTitle ? 'E-Tabloid '.$month->translatedFormat('F Y') : $issue->title,
            ]);
        }
    }

    private function mergeInto(int $weeklyIssueId, int $monthlyIssueId): void
    {
        DB::transaction(function () use ($weeklyIssueId, $monthlyIssueId): void {
            $pivot = DB::table('article_magazine_issue');
            $existing = (clone $pivot)->where('magazine_issue_id', $monthlyIssueId)->pluck('article_id')->all();
            $position = (int) (clone $pivot)->where('magazine_issue_id', $monthlyIssueId)->max('position');

            $missing = (clone $pivot)->where('magazine_issue_id', $weeklyIssueId)->whereNotIn('article_id', $existing)->orderBy('position')->pluck('article_id');

            (clone $pivot)->insert($missing->map(fn (int $articleId): array => [
                'magazine_issue_id' => $monthlyIssueId,
                'article_id' => $articleId,
                'position' => ++$position,
            ])->all());

            DB::table('magazine_issues')->where('id', $weeklyIssueId)->delete();
        });
    }
};

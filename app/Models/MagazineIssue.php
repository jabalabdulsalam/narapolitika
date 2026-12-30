<?php

namespace App\Models;

use Database\Factories\MagazineIssueFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['title', 'slug', 'cover_media_id', 'week_start', 'period_end', 'published_at'])]
class MagazineIssue extends Model
{
    /** @use HasFactory<MagazineIssueFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'week_start' => 'immutable_date',
            'period_end' => 'immutable_date',
            'published_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsToMany<Article, $this>
     */
    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class)->withPivot('position', 'layout')->orderByPivot('position');
    }

    /**
     * Designed cover uploaded by an editor; without it the cover is built from the lead article.
     *
     * @return BelongsTo<Media, $this>
     */
    public function coverMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }

    /**
     * "Desember 2026" for a calendar-month issue; a date range for older weekly issues.
     */
    public function periodLabel(): string
    {
        if ($this->week_start->day === 1 && $this->period_end->isSameDay($this->week_start->endOfMonth())) {
            return $this->week_start->translatedFormat('F Y');
        }

        return $this->week_start->translatedFormat('d M').' – '.$this->period_end->translatedFormat('d M Y');
    }

    /**
     * @param  Builder<MagazineIssue>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->whereNotNull('published_at');
    }
}

<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\MagazineIssueFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['title', 'slug', 'week_start', 'published_at'])]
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
            'published_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsToMany<Article, $this>
     */
    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class)->withPivot('position')->orderByPivot('position');
    }

    public function weekEnd(): CarbonImmutable
    {
        return $this->week_start->addDays(6);
    }

    public function periodLabel(): string
    {
        return $this->week_start->translatedFormat('d M').' – '.$this->weekEnd()->translatedFormat('d M Y');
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

<?php

namespace App\Services;

use App\Enums\ArticleStatus;
use App\Models\Article;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class HeadlineService
{
    public const MAX_HEADLINES = 5;

    /**
     * @return Collection<int, Article>
     */
    public function current(): Collection
    {
        return Article::query()
            ->where('is_headline', true)
            ->orderBy('headline_order')
            ->orderBy('id')
            ->get();
    }

    public function add(Article $article): void
    {
        if ($article->status !== ArticleStatus::Published) {
            throw new DomainException('Hanya artikel terbit yang bisa dijadikan headline.');
        }

        if ($article->is_headline) {
            return;
        }

        $current = $this->current();

        if ($current->count() >= self::MAX_HEADLINES) {
            throw new DomainException('Headline sudah penuh ('.self::MAX_HEADLINES.' artikel). Lepas salah satu terlebih dahulu.');
        }

        $article->update(['is_headline' => true, 'headline_order' => $current->count() + 1]);
    }

    public function remove(Article $article): void
    {
        DB::transaction(function () use ($article): void {
            $article->update(['is_headline' => false, 'headline_order' => null]);
            $this->renumber($this->current());
        });
    }

    /**
     * Swap the headline with the previous (-1) or next (+1) one.
     */
    public function move(Article $article, int $direction): void
    {
        $headlines = $this->current()->values();
        $index = $headlines->search(fn (Article $headline): bool => $headline->is($article));
        $targetIndex = $index === false ? null : $index + ($direction < 0 ? -1 : 1);

        if ($targetIndex === null || ! $headlines->has($targetIndex)) {
            return;
        }

        $ordered = $headlines->all();
        [$ordered[$index], $ordered[$targetIndex]] = [$ordered[$targetIndex], $ordered[$index]];

        DB::transaction(fn () => $this->renumber(collect($ordered)));
    }

    /**
     * @param  Collection<int, Article>  $headlines
     */
    private function renumber(Collection $headlines): void
    {
        $headlines->values()->each(function (Article $headline, int $index): void {
            if ($headline->headline_order !== $index + 1) {
                $headline->update(['headline_order' => $index + 1]);
            }
        });
    }
}

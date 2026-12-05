<?php

namespace App\Services;

use App\DTOs\Public\ArticleListData;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class SearchService
{
    /**
     * InnoDB ignores full-text words shorter than this, so short queries fall back to LIKE.
     */
    private const FULLTEXT_MIN_WORD_LENGTH = 3;

    public function __construct(private PublicArticleService $articles) {}

    public function search(string $query, int $page): ArticleListData
    {
        $terms = $this->terms($query);

        if ($terms === []) {
            return new ArticleListData(items: [], currentPage: 1, lastPage: 1, total: 0, links: []);
        }

        $builder = $this->articles->query();

        if (collect($terms)->every(fn (string $term): bool => mb_strlen($term) >= self::FULLTEXT_MIN_WORD_LENGTH)) {
            $builder->whereFullText(['title', 'excerpt', 'content'], implode(' ', array_map(fn (string $term): string => '+'.$term.'*', $terms)), ['mode' => 'boolean']);
        } else {
            $builder->where(function (Builder $builder) use ($terms): void {
                foreach ($terms as $term) {
                    $builder->where(fn (Builder $builder) => $builder
                        ->where('title', 'like', '%'.$term.'%')
                        ->orWhere('excerpt', 'like', '%'.$term.'%'));
                }
            });
        }

        return $this->articles->paginate($builder, $page);
    }

    /**
     * Words of the query with boolean-mode operators removed.
     *
     * @return list<string>
     */
    private function terms(string $query): array
    {
        return collect(preg_split('/\s+/', Str::of($query)->replaceMatches('/[+\-<>()~*"@]+/', ' ')->squish()->limit(100, '')->toString()))
            ->filter(fn (string $term): bool => $term !== '')
            ->take(10)
            ->values()
            ->all();
    }
}

<?php

namespace App\Services;

use App\DTOs\ArticleData;
use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class ArticleService
{
    public function __construct(
        private ContentSanitizer $sanitizer,
        private SlugGenerator $slugs,
        private TagService $tags,
    ) {}

    public function create(ArticleData $data, User $author): Article
    {
        $this->ensureCategoriesAllowed($data, $author);

        return DB::transaction(function () use ($data, $author): Article {
            $article = Article::create([
                ...$this->attributes($data),
                'author_id' => $author->id,
                'slug' => $this->slugs->unique(Article::class, $data->slug ?? $data->title, fallback: 'artikel'),
                'status' => ArticleStatus::Draft,
            ]);

            $this->syncRelations($article, $data);

            return $article;
        });
    }

    /**
     * Once an article has been published, only admins may change its slug; the old slug is kept for redirects.
     */
    public function update(Article $article, ArticleData $data, User $actor): Article
    {
        $this->ensureCategoriesAllowed($data, $article->author);

        return DB::transaction(function () use ($article, $data, $actor): Article {
            $attributes = $this->attributes($data);

            if (! $this->isSlugLocked($article, $actor)) {
                $attributes['slug'] = $this->slugs->unique(Article::class, $data->slug ?? $data->title, $article->id, 'artikel');
            }

            $oldSlug = $article->slug;
            $article->update($attributes);

            if ($this->hasBeenPublished($article) && $article->slug !== $oldSlug) {
                $article->slugRedirects()->where('old_slug', $article->slug)->delete();
                $article->slugRedirects()->firstOrCreate(['old_slug' => $oldSlug]);
            }

            $this->syncRelations($article, $data);

            return $article;
        });
    }

    public function delete(Article $article): void
    {
        $article->delete();
    }

    public function isSlugLocked(Article $article, User $actor): bool
    {
        return $this->hasBeenPublished($article) && ! $actor->isEditorialStaff();
    }

    /**
     * The rule follows the article's writer, so an editor cannot move a contributor piece out of its rubric.
     */
    private function ensureCategoriesAllowed(ArticleData $data, User $writer): void
    {
        if (! $writer->isContributor()) {
            return;
        }

        $categoryIds = array_unique([$data->categoryId, ...$data->additionalCategoryIds]);

        if (Category::query()->whereKey($categoryIds)->openToContributors()->count() !== count($categoryIds)) {
            throw new DomainException('Kontributor hanya dapat menulis di rubrik yang dibuka untuk kontributor.');
        }
    }

    private function hasBeenPublished(Article $article): bool
    {
        return $article->published_at?->isPast() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(ArticleData $data): array
    {
        return [
            'title' => $data->title,
            'content' => $this->sanitizer->sanitize($data->content),
            'category_id' => $data->categoryId,
            'excerpt' => $data->excerpt,
            'featured_media_id' => $data->featuredMediaId,
            'image_caption' => $data->imageCaption,
            'image_credit' => $data->imageCredit,
            'meta_title' => $data->metaTitle,
            'meta_description' => $data->metaDescription,
        ];
    }

    private function syncRelations(Article $article, ArticleData $data): void
    {
        $article->categories()->sync(
            array_values(array_diff(array_unique($data->additionalCategoryIds), [$data->categoryId]))
        );

        $article->tags()->sync($this->tags->idsForNames($data->tags));
    }
}

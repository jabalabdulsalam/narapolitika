<?php

namespace App\DTOs\Public;

use App\Models\Article;

/**
 * Public summary of an article. Never carries author email or other internal fields.
 */
final readonly class ArticleCardData
{
    public function __construct(
        public int $id,
        public string $title,
        public string $url,
        public ?string $excerpt,
        public ?CategoryLinkData $category,
        public ?ImageData $image,
        public string $publishedAt,
        public string $publishedHuman,
        public string $publishedDate,
    ) {}

    /**
     * Expects `category` and `featuredMedia` to be eager loaded.
     */
    public static function fromModel(Article $article): self
    {
        $publishedAt = $article->published_at ?? $article->created_at;
        $dateLabel = $publishedAt->translatedFormat('H:i \W\I\B, d M Y');

        return new self(
            id: $article->id,
            title: $article->title,
            url: route('articles.show', $article->slug, absolute: false),
            excerpt: $article->excerpt,
            category: $article->category ? CategoryLinkData::fromModel($article->category) : null,
            image: ImageData::fromMedia($article->featuredMedia, $article->title),
            publishedAt: $publishedAt->toIso8601String(),
            publishedHuman: abs($publishedAt->diffInHours()) < 24 ? $publishedAt->diffForHumans() : $dateLabel,
            publishedDate: $dateLabel,
        );
    }
}

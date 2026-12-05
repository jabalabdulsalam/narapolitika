<?php

namespace App\DTOs\Public;

use App\Models\Article;
use App\Models\Category;
use App\Models\Tag;

final readonly class ArticleDetailData
{
    /**
     * @param  list<CategoryLinkData>  $breadcrumb  From the top-level category down to the article's category.
     * @param  list<TagLinkData>  $tags
     */
    public function __construct(
        public int $id,
        public string $title,
        public string $url,
        public ?string $excerpt,
        public string $content,
        public ?CategoryLinkData $category,
        public array $breadcrumb,
        public array $tags,
        public ?AuthorData $author,
        public ?ImageData $image,
        public ?string $imageCaption,
        public ?string $imageCredit,
        public string $publishedAt,
        public string $publishedLabel,
    ) {}

    /**
     * Expects `category.parent`, `tags`, `author.avatar`, and `featuredMedia` to be eager loaded.
     * The content is sanitized before it is stored.
     */
    public static function fromModel(Article $article): self
    {
        $category = $article->category;

        return new self(
            id: $article->id,
            title: $article->title,
            url: route('articles.show', $article->slug),
            excerpt: $article->excerpt,
            content: $article->content,
            category: $category ? CategoryLinkData::fromModel($category) : null,
            breadcrumb: $category
                ? array_map(fn (Category $item): CategoryLinkData => CategoryLinkData::fromModel($item), array_values(array_filter([$category->parent, $category])))
                : [],
            tags: $article->tags->map(fn (Tag $tag): TagLinkData => TagLinkData::fromModel($tag))->values()->all(),
            author: $article->author ? AuthorData::fromModel($article->author) : null,
            image: ImageData::fromMedia($article->featuredMedia, $article->title),
            imageCaption: $article->image_caption,
            imageCredit: $article->image_credit,
            publishedAt: $article->published_at->toIso8601String(),
            publishedLabel: $article->published_at->translatedFormat('d F Y, H:i').' WIB',
        );
    }
}

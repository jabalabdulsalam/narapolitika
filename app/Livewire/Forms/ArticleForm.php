<?php

namespace App\Livewire\Forms;

use App\DTOs\ArticleData;
use App\Models\Article;
use App\Models\User;
use Illuminate\Validation\Rule;
use Livewire\Form;

class ArticleForm extends Form
{
    /** Roughly what search results show before cutting a headline off; longer titles get a warning, not an error. */
    public const TITLE_IDEAL_LENGTH = 70;

    public const TITLE_MAX_LENGTH = 120;

    public string $title = '';

    public string $slug = '';

    public string $content = '';

    public string $categoryId = '';

    /** @var list<string> */
    public array $additionalCategoryIds = [];

    /** @var list<string> */
    public array $tags = [];

    public string $excerpt = '';

    public ?int $featuredMediaId = null;

    public string $imageCaption = '';

    public string $imageCredit = '';

    public string $metaTitle = '';

    public string $metaDescription = '';

    /**
     * The article's writer; contributors are limited to categories open to them.
     */
    protected ?User $writer = null;

    public function forWriter(User $writer): static
    {
        $this->writer = $writer;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        $user = auth()->user();
        $category = Rule::exists('categories', 'id')->when($this->writer?->isContributor(), fn ($rule) => $rule->where('is_open_to_contributors', true));

        return [
            'title' => ['required', 'string', 'max:'.self::TITLE_MAX_LENGTH],
            'slug' => ['nullable', 'string', 'max:200', 'alpha_dash:ascii'],
            'content' => ['nullable', 'string', 'max:500000'],
            'categoryId' => ['required', 'integer', $category],
            'additionalCategoryIds' => ['array'],
            'additionalCategoryIds.*' => ['integer', $category],
            'tags' => ['array', 'max:15'],
            'tags.*' => ['string', 'max:50'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'featuredMediaId' => [
                'nullable',
                'integer',
                Rule::exists('media', 'id')->when(! $user->isEditorialStaff(), fn ($rule) => $rule->where('user_id', $user->id)),
            ],
            'imageCaption' => ['nullable', 'string', 'max:255'],
            'imageCredit' => ['nullable', 'string', 'max:255'],
            'metaTitle' => ['nullable', 'string', 'max:70'],
            'metaDescription' => ['nullable', 'string', 'max:160'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'title' => 'judul',
            'slug' => 'slug',
            'content' => 'konten',
            'categoryId' => 'kategori utama',
            'additionalCategoryIds' => 'kategori tambahan',
            'additionalCategoryIds.*' => 'kategori tambahan',
            'tags' => 'tag',
            'tags.*' => 'tag',
            'excerpt' => 'ringkasan',
            'featuredMediaId' => 'gambar utama',
            'imageCaption' => 'keterangan gambar',
            'imageCredit' => 'kredit gambar',
            'metaTitle' => 'judul SEO',
            'metaDescription' => 'deskripsi SEO',
        ];
    }

    public function fillFromArticle(Article $article): void
    {
        $this->title = $article->title;
        $this->slug = $article->slug;
        $this->content = $article->content;
        $this->categoryId = (string) $article->category_id;
        $this->additionalCategoryIds = $article->categories->pluck('id')->map(fn (int $id): string => (string) $id)->all();
        $this->tags = $article->tags->pluck('name')->all();
        $this->excerpt = (string) $article->excerpt;
        $this->featuredMediaId = $article->featured_media_id;
        $this->imageCaption = (string) $article->image_caption;
        $this->imageCredit = (string) $article->image_credit;
        $this->metaTitle = (string) $article->meta_title;
        $this->metaDescription = (string) $article->meta_description;
    }

    public function toData(): ArticleData
    {
        return ArticleData::fromArray([
            'title' => $this->title,
            'slug' => $this->slug,
            'content' => $this->content,
            'category_id' => $this->categoryId,
            'additional_category_ids' => $this->additionalCategoryIds,
            'tags' => $this->tags,
            'excerpt' => $this->excerpt,
            'featured_media_id' => $this->featuredMediaId,
            'image_caption' => $this->imageCaption,
            'image_credit' => $this->imageCredit,
            'meta_title' => $this->metaTitle,
            'meta_description' => $this->metaDescription,
        ]);
    }
}

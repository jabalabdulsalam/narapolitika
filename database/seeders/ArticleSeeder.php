<?php

namespace Database\Seeders;

use App\Enums\ArticleStatus;
use App\Enums\UserRole;
use App\Jobs\GenerateMediaVariants;
use App\Models\Article;
use App\Models\ArticleStatusLog;
use App\Models\Category;
use App\Models\Media;
use App\Models\SlugRedirect;
use App\Models\Tag;
use App\Models\User;
use App\Services\ContentSanitizer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Imports the posts from the WordPress export, copying their images from data/uploads into the public disk.
 */
class ArticleSeeder extends Seeder
{
    private const HEADLINE_COUNT = 5;

    private const DISK = 'public';

    private const UPLOADS_SOURCE = __DIR__.'/data/uploads/';

    private const UPLOADS_URL_PATTERN = '#https?://narapolitika\.net/wp-content/uploads/[^"\'\s]+#';

    private const DOWNLOADABLE_URL_PATTERN = '#^https?://narapolitika\.net/wp-content/uploads/[^?\#]+$#';

    private const IMAGE_PATH_PATTERN = '#^[\w./-]+\.(jpe?g|png|gif|webp)$#i';

    public function __construct(private ContentSanitizer $sanitizer) {}

    public function run(): void
    {
        $export = new WordPressExport;
        $admin = User::where('role', UserRole::Admin)->firstOrFail();
        $authors = User::where('role', UserRole::Reporter)->get()->keyBy('username');
        $categories = Category::all()->keyBy('slug');
        $tags = Tag::all()->keyBy('slug');
        $attachments = $export->attachments();
        $existingSlugs = Article::withTrashed()->pluck('slug')
            ->merge(SlugRedirect::pluck('old_slug'))
            ->flip();
        $isFreshImport = $existingSlugs->isEmpty();

        foreach ($export->posts() as $post) {
            if ($existingSlugs->has($post['slug'])) {
                continue;
            }

            $author = $authors[Str::slug($post['author'])] ?? $admin;
            $categorySlugs = array_values(array_filter($post['categories'], fn (string $slug) => $categories->has($slug)));
            $primarySlug = collect($categorySlugs)->first(fn (string $slug) => $slug !== WordPressExport::FALLBACK_CATEGORY)
                ?? WordPressExport::FALLBACK_CATEGORY;
            $thumbnail = $attachments[$post['thumbnailId']] ?? null;
            $content = $this->sanitizer->sanitize($this->localizeImages($post['content']));

            $article = Article::create([
                'author_id' => $author->id,
                'category_id' => $categories[$primarySlug]->id,
                'title' => $post['title'],
                'slug' => $post['slug'],
                'excerpt' => $post['excerpt'] ?? Str::limit(trim(html_entity_decode(strip_tags($content))), 200),
                'content' => $content,
                'featured_media_id' => $thumbnail ? $this->importMedia($thumbnail['url'], $author, $post['title'])?->id : null,
                'status' => $post['published'] ? ArticleStatus::Published : ArticleStatus::Draft,
                'published_at' => $post['published'] ? Carbon::parse($post['date']) : null,
            ]);

            $article->forceFill(['views_count' => $post['views']])->save();
            $article->categories()->attach($categories->whereIn('slug', array_diff($categorySlugs, [$primarySlug]))->pluck('id'));
            $article->tags()->attach($tags->whereIn('slug', $post['tags'])->pluck('id'));

            if ($post['published']) {
                ArticleStatusLog::create([
                    'article_id' => $article->id,
                    'user_id' => $admin->id,
                    'from_status' => null,
                    'to_status' => ArticleStatus::Published,
                ]);
            }
        }

        // Headlines are only picked on a fresh import so editors' choices survive re-runs.
        if (! $isFreshImport) {
            return;
        }

        Article::where('status', ArticleStatus::Published)
            ->whereNotNull('featured_media_id')
            ->latest('published_at')
            ->take(self::HEADLINE_COUNT)
            ->get()
            ->each(fn (Article $article, int $index) => $article->update([
                'is_headline' => true,
                'headline_order' => $index + 1,
            ]));
    }

    private function importMedia(string $url, User $owner, string $alt): ?Media
    {
        $path = $this->copyUpload($url);

        if ($path === null) {
            return null;
        }

        $disk = Storage::disk(self::DISK);
        [$width, $height] = getimagesizefromstring($disk->get($path)) ?: [null, null];

        $media = Media::create([
            'user_id' => $owner->id,
            'disk' => self::DISK,
            'path' => $path,
            'mime' => $disk->mimeType($path),
            'size' => $disk->size($path),
            'width' => $width,
            'height' => $height,
            'alt' => $alt,
        ]);

        GenerateMediaVariants::dispatch($media);

        return $media;
    }

    /**
     * Point inline images at local copies; the sanitizer drops images from other hosts.
     */
    private function localizeImages(string $html): string
    {
        return (string) preg_replace_callback(self::UPLOADS_URL_PATTERN, function (array $match): string {
            $path = $this->copyUpload($match[0]);

            return $path ? '/storage/'.$path : $match[0];
        }, $html);
    }

    /**
     * Copy a WordPress upload into media/wp/, keeping its uploads path (e.g. 2026/11/photo.jpg).
     */
    private function copyUpload(string $url): ?string
    {
        $relativePath = Str::after((string) parse_url($url, PHP_URL_PATH), '/wp-content/uploads/');
        $source = self::UPLOADS_SOURCE.$relativePath;
        $path = 'media/wp/'.$relativePath;
        $disk = Storage::disk(self::DISK);

        if (str_contains($relativePath, '..') || ! preg_match(self::IMAGE_PATH_PATTERN, $relativePath)) {
            $this->command?->warn("Gambar ditolak: {$relativePath}");

            return null;
        }

        if ($disk->exists($path)) {
            return $path;
        }

        if (! is_file($source) && ! $this->downloadUpload($url, $source)) {
            $this->command?->warn("Gambar tidak ditemukan: {$relativePath}");

            return null;
        }

        $disk->put($path, (string) file_get_contents($source));

        return $path;
    }

    /**
     * Fetch a missing upload from narapolitika.net into data/uploads so it is bundled for later seeds.
     */
    private function downloadUpload(string $url, string $source): bool
    {
        if (! preg_match(self::DOWNLOADABLE_URL_PATTERN, $url)) {
            return false;
        }

        $response = Http::withoutRedirecting()->timeout(30)->get($url);

        if (! $response->successful() || ! str_starts_with((string) $response->header('Content-Type'), 'image/')) {
            return false;
        }

        File::ensureDirectoryExists(dirname($source));
        File::put($source, $response->body());
        $this->command?->info('Gambar diunduh: '.Str::after($source, self::UPLOADS_SOURCE));

        return true;
    }
}

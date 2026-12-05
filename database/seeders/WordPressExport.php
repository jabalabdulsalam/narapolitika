<?php

namespace Database\Seeders;

use Illuminate\Support\Str;
use SimpleXMLElement;

/**
 * Reads the narapolitika.net WordPress export (WXR) used to seed real content.
 */
final class WordPressExport
{
    private const PATH = __DIR__.'/data/wordpress.xml';

    private const WP_NAMESPACE = 'http://wordpress.org/export/1.2/';

    public const FALLBACK_CATEGORY = 'berita';

    private const IGNORED_CATEGORIES = ['uncategorized'];

    private static ?SimpleXMLElement $channel = null;

    /**
     * @return list<array{login: string, name: string}>
     */
    public function authors(): array
    {
        $authors = [];

        foreach ($this->channel()->children(self::WP_NAMESPACE)->author as $author) {
            $authors[] = [
                'login' => (string) $author->author_login,
                'name' => (string) $author->author_display_name,
            ];
        }

        return $authors;
    }

    /**
     * @return list<array{slug: string, name: string}>
     */
    public function categories(): array
    {
        $categories = [];

        foreach ($this->channel()->children(self::WP_NAMESPACE)->category as $category) {
            $slug = $this->slug((string) $category->category_nicename, (string) $category->cat_name);

            if (! in_array($slug, self::IGNORED_CATEGORIES, true)) {
                $categories[] = ['slug' => $slug, 'name' => html_entity_decode((string) $category->cat_name)];
            }
        }

        return $categories;
    }

    /**
     * @return array<string, string> Tag name keyed by slug.
     */
    public function tags(): array
    {
        $tags = [];

        foreach ($this->channel()->children(self::WP_NAMESPACE)->tag as $tag) {
            $name = html_entity_decode((string) $tag->tag_name);
            $tags[$this->slug((string) $tag->tag_slug, $name)] ??= $name;
        }

        return $tags;
    }

    /**
     * Published and draft posts that have a title.
     *
     * @return list<array{title: string, slug: string, author: string, content: string, excerpt: ?string, published: bool, date: string, categories: list<string>, tags: list<string>, views: int, thumbnailId: ?int}>
     */
    public function posts(): array
    {
        $posts = [];

        foreach ($this->items('post') as $item) {
            $wp = $item->children(self::WP_NAMESPACE);
            $title = trim(html_entity_decode((string) $item->title));
            $status = (string) $wp->status;

            if ($title === '' || ! in_array($status, ['publish', 'draft'], true)) {
                continue;
            }

            $meta = $this->meta($item);
            $excerpt = trim((string) $item->children('http://wordpress.org/export/1.2/excerpt/')->encoded);

            $posts[] = [
                'title' => $title,
                'slug' => $this->slug(urldecode((string) $wp->post_name), $title),
                'author' => (string) $item->children('http://purl.org/dc/elements/1.1/')->creator,
                'content' => $this->toHtml((string) $item->children('http://purl.org/rss/1.0/modules/content/')->encoded),
                'excerpt' => $excerpt === '' ? null : $excerpt,
                'published' => $status === 'publish',
                'date' => (string) $wp->post_date,
                'categories' => $this->terms($item, 'category'),
                'tags' => $this->terms($item, 'post_tag'),
                'views' => (int) ($meta['views'] ?? 0),
                'thumbnailId' => isset($meta['_thumbnail_id']) ? (int) $meta['_thumbnail_id'] : null,
            ];
        }

        return $posts;
    }

    /**
     * @return array<int, array{url: string, title: string}> Keyed by WordPress attachment ID.
     */
    public function attachments(): array
    {
        $attachments = [];

        foreach ($this->items('attachment') as $item) {
            $wp = $item->children(self::WP_NAMESPACE);
            $attachments[(int) $wp->post_id] = [
                'url' => (string) $wp->attachment_url,
                'title' => html_entity_decode((string) $item->title),
            ];
        }

        return $attachments;
    }

    private function channel(): SimpleXMLElement
    {
        return self::$channel ??= simplexml_load_file(self::PATH, options: LIBXML_NOCDATA)->channel;
    }

    /**
     * @return list<SimpleXMLElement>
     */
    private function items(string $type): array
    {
        $items = [];

        foreach ($this->channel()->item as $item) {
            if ((string) $item->children(self::WP_NAMESPACE)->post_type === $type) {
                $items[] = $item;
            }
        }

        return $items;
    }

    /**
     * @return array<string, string>
     */
    private function meta(SimpleXMLElement $item): array
    {
        $meta = [];

        foreach ($item->children(self::WP_NAMESPACE)->postmeta as $entry) {
            $meta[(string) $entry->meta_key] = (string) $entry->meta_value;
        }

        return $meta;
    }

    /**
     * @return list<string> Term slugs in export order.
     */
    private function terms(SimpleXMLElement $item, string $domain): array
    {
        $slugs = [];

        foreach ($item->category as $term) {
            if ((string) $term['domain'] === $domain) {
                $slugs[] = $this->slug((string) $term['nicename'], (string) $term);
            }
        }

        return array_values(array_unique($slugs));
    }

    private function slug(string $nicename, string $name): string
    {
        return Str::slug(urldecode($nicename)) ?: Str::slug(html_entity_decode($name));
    }

    /**
     * Drops Gutenberg block comments and wraps classic-editor text (blank-line separated) in paragraphs.
     */
    private function toHtml(string $raw): string
    {
        $html = trim((string) preg_replace('/<!--.*?-->/s', '', $raw));

        if (preg_match('/<(p|h[1-6]|ul|ol|blockquote|figure)[\s>]/i', $html)) {
            return $html;
        }

        return collect(preg_split('/\R{2,}/', $html))
            ->map(fn (string $paragraph) => trim($paragraph))
            ->filter()
            ->map(fn (string $paragraph) => '<p>'.nl2br($paragraph, false).'</p>')
            ->implode("\n");
    }
}

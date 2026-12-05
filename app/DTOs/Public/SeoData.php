<?php

namespace App\DTOs\Public;

/**
 * Head tags for one public page: title, description, canonical, Open Graph, Twitter Card, and JSON-LD.
 */
final readonly class SeoData
{
    /**
     * @param  'website'|'article'|'profile'  $type
     * @param  list<array<string, mixed>>  $jsonLd
     */
    public function __construct(
        public string $title,
        public string $description,
        public string $canonical,
        public string $siteName,
        public string $type = 'website',
        public ?string $image = null,
        public ?string $robots = null,
        public ?string $publishedTime = null,
        public ?string $modifiedTime = null,
        public array $jsonLd = [],
    ) {}

    /**
     * JSON-LD safe to print inside a script tag.
     */
    public function jsonLdScript(): string
    {
        $data = count($this->jsonLd) === 1 ? $this->jsonLd[0] : $this->jsonLd;

        return json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR);
    }
}

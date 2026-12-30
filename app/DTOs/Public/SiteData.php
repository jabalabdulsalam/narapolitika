<?php

namespace App\DTOs\Public;

final readonly class SiteData
{
    /**
     * @param  array<string, string|null>  $contact
     * @param  array<string, string|null>  $socials
     * @param  array<string, string|null>  $publisher
     * @param  array<string, string>  $footerTitles
     */
    public function __construct(
        public string $name,
        public ?string $tagline,
        public ?string $logoUrl,
        public array $contact,
        public array $socials,
        public array $publisher,
        public array $footerTitles,
        public string $today,
        public int $year,
        public string $homeUrl,
        public string $searchUrl,
        public string $magazineUrl,
        public string $feedUrl,
        public string $dashboardUrl,
    ) {}
}

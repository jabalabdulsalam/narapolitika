<?php

namespace App\DTOs;

final readonly class SettingsData
{
    /**
     * @param  array<string, string|null>  $contact
     * @param  array<string, string|null>  $socials
     * @param  array<string, string|null>  $publisher
     */
    public function __construct(
        public string $siteName,
        public ?string $siteTagline,
        public ?int $logoMediaId,
        public ?int $faviconMediaId,
        public string $primaryColor,
        public string $fontFamily,
        public array $contact,
        public array $socials,
        public array $publisher,
    ) {}

    /**
     * @param  array<string, mixed>  $d
     */
    public static function fromArray(array $d): self
    {
        return new self(
            siteName: $d['site_name'],
            siteTagline: filled($d['site_tagline'] ?? null) ? $d['site_tagline'] : null,
            logoMediaId: filled($d['logo_media_id'] ?? null) ? (int) $d['logo_media_id'] : null,
            faviconMediaId: filled($d['favicon_media_id'] ?? null) ? (int) $d['favicon_media_id'] : null,
            primaryColor: $d['primary_color'],
            fontFamily: $d['font_family'],
            contact: $d['contact'] ?? [],
            socials: $d['socials'] ?? [],
            publisher: $d['publisher'] ?? [],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toSettings(): array
    {
        return [
            'site_name' => $this->siteName,
            'site_tagline' => $this->siteTagline,
            'logo_media_id' => $this->logoMediaId,
            'favicon_media_id' => $this->faviconMediaId,
            'primary_color' => $this->primaryColor,
            'font_family' => $this->fontFamily,
            'contact' => $this->contact,
            'socials' => $this->socials,
            'publisher' => $this->publisher,
        ];
    }
}

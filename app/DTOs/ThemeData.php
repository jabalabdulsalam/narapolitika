<?php

namespace App\DTOs;

/**
 * A theme folder in resources/js/themes, described by its theme.json.
 */
final readonly class ThemeData
{
    /**
     * @param  list<ThemeOptionData>  $options
     */
    public function __construct(
        public string $slug,
        public string $name,
        public ?string $description,
        public ?string $version,
        public array $options,
    ) {}

    /**
     * @param  array{name?: string, description?: string, version?: string, options?: list<array{key: string, label: string, type: string, default: string|bool, css?: string, choices?: array<string, string>}>}  $manifest
     */
    public static function fromManifest(string $slug, array $manifest): self
    {
        return new self(
            slug: $slug,
            name: $manifest['name'] ?? $slug,
            description: $manifest['description'] ?? null,
            version: $manifest['version'] ?? null,
            options: array_map(ThemeOptionData::fromManifest(...), $manifest['options'] ?? []),
        );
    }

    public function option(string $key): ?ThemeOptionData
    {
        foreach ($this->options as $option) {
            if ($option->key === $key) {
                return $option;
            }
        }

        return null;
    }
}

<?php

namespace App\DTOs;

use App\Enums\ThemeOptionType;

/**
 * One customizable option declared in a theme's theme.json.
 */
final readonly class ThemeOptionData
{
    /**
     * @param  array<string, string>  $choices  Select values mapped to their labels.
     */
    public function __construct(
        public string $key,
        public string $label,
        public ThemeOptionType $type,
        public string|bool $default,
        public ?string $css = null,
        public array $choices = [],
    ) {}

    /**
     * @param  array{key: string, label: string, type: string, default: string|bool, css?: string, choices?: array<string, string>}  $option
     */
    public static function fromManifest(array $option): self
    {
        return new self(
            key: $option['key'],
            label: $option['label'],
            type: ThemeOptionType::from($option['type']),
            default: $option['default'],
            css: $option['css'] ?? null,
            choices: $option['choices'] ?? [],
        );
    }
}

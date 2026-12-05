<?php

namespace App\DTOs\Public;

/**
 * The active theme and its option values, shared with every public page.
 */
final readonly class ActiveThemeData
{
    /**
     * @param  array<string, string|bool>  $options
     */
    public function __construct(
        public string $slug,
        public array $options,
    ) {}
}

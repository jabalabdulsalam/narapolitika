<?php

namespace App\Enums;

/**
 * Template for an article's first page in the magazine: how wide its photo is in the four-column grid.
 */
enum MagazineLayout: string
{
    case PhotoOneColumn = 'photo_1';
    case PhotoTwoColumns = 'photo_2';
    case PhotoThreeColumns = 'photo_3';
    case PhotoTop = 'photo_top';
    case TextOnly = 'text';

    private const AUTOMATIC_ROTATION = [self::PhotoTwoColumns, self::PhotoOneColumn, self::PhotoThreeColumns, self::PhotoTop];

    public function label(): string
    {
        return match ($this) {
            self::PhotoOneColumn => 'Foto 1 kolom',
            self::PhotoTwoColumns => 'Foto 2 kolom',
            self::PhotoThreeColumns => 'Foto 3 kolom',
            self::PhotoTop => 'Foto lebar di atas',
            self::TextOnly => 'Tanpa foto',
        };
    }

    /**
     * The editor's choice, or a rotation by position so consecutive pages vary; articles without a photo are always text only.
     */
    public static function resolve(?self $chosen, int $position, bool $hasPhoto): self
    {
        if (! $hasPhoto) {
            return self::TextOnly;
        }

        return $chosen ?? self::AUTOMATIC_ROTATION[$position % count(self::AUTOMATIC_ROTATION)];
    }
}

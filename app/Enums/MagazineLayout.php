<?php

namespace App\Enums;

/**
 * Template for an article's first page in the magazine: how wide its photo is in the four-column grid and where it sits.
 */
enum MagazineLayout: string
{
    case PhotoOneColumn = 'photo_1';
    case PhotoOneColumnSecond = 'photo_1_col2';
    case PhotoOneColumnThird = 'photo_1_col3';
    case PhotoOneColumnFourth = 'photo_1_col4';
    case PhotoTwoColumnsLeft = 'photo_2_left';
    case PhotoTwoColumns = 'photo_2';
    case PhotoThreeColumnsLeft = 'photo_3_left';
    case PhotoThreeColumns = 'photo_3';
    case PhotoTop = 'photo_top';
    case TextOnly = 'text';

    private const AUTOMATIC_ROTATION = [self::PhotoTwoColumns, self::PhotoOneColumn, self::PhotoThreeColumns, self::PhotoTop];

    public function label(): string
    {
        return match ($this) {
            self::PhotoOneColumn => 'Foto 1 kolom · di kolom 1',
            self::PhotoOneColumnSecond => 'Foto 1 kolom · di kolom 2',
            self::PhotoOneColumnThird => 'Foto 1 kolom · di kolom 3',
            self::PhotoOneColumnFourth => 'Foto 1 kolom · di kolom 4',
            self::PhotoTwoColumnsLeft => 'Foto 2 kolom · kiri',
            self::PhotoTwoColumns => 'Foto 2 kolom · kanan',
            self::PhotoThreeColumnsLeft => 'Foto 3 kolom · kiri',
            self::PhotoThreeColumns => 'Foto 3 kolom · kanan',
            self::PhotoTop => 'Foto 4 kolom · lebar di atas',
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

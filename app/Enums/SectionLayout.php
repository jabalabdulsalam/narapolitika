<?php

namespace App\Enums;

enum SectionLayout: string
{
    case Triple = 'triple';
    case Feature = 'feature';
    case PortraitGrid = 'portrait_grid';

    public function label(): string
    {
        return match ($this) {
            self::Triple => 'Tiga Kartu',
            self::Feature => 'Fitur',
            self::PortraitGrid => 'Grid Potret',
        };
    }
}

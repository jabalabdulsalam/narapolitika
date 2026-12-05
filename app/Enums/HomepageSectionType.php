<?php

namespace App\Enums;

enum HomepageSectionType: string
{
    case Category = 'category';

    public function label(): string
    {
        return match ($this) {
            self::Category => 'Kategori',
        };
    }
}

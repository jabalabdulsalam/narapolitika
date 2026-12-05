<?php

namespace App\Enums;

enum PageTemplate: string
{
    case Default = 'default';
    case Redaksi = 'redaksi';
    case Contact = 'contact';

    public function label(): string
    {
        return match ($this) {
            self::Default => 'Standar',
            self::Redaksi => 'Redaksi',
            self::Contact => 'Kontak',
        };
    }
}

<?php

namespace App\Enums;

enum AdPosition: string
{
    case Header = 'header';
    case Sidebar = 'sidebar';

    public function label(): string
    {
        return match ($this) {
            self::Header => 'Header',
            self::Sidebar => 'Sidebar',
        };
    }
}

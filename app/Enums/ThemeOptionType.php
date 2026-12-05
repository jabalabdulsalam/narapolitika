<?php

namespace App\Enums;

enum ThemeOptionType: string
{
    case Color = 'color';
    case Font = 'font';
    case Boolean = 'boolean';
    case Select = 'select';
    case Text = 'text';
}

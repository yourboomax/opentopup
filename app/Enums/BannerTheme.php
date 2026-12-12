<?php

namespace App\Enums;

enum BannerTheme: string
{
    case Brand = 'brand';
    case Sunset = 'sunset';
    case Ocean = 'ocean';
    case Forest = 'forest';
    case Night = 'night';

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $theme) => ['value' => $theme->value, 'label' => ucfirst($theme->value)],
            self::cases(),
        );
    }
}

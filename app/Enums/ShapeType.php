<?php

declare(strict_types=1);

namespace App\Enums;

enum ShapeType: string
{
    case Rectangle = 'rectangle';
    case Square = 'square';
    case Rounded = 'rounded';
    case Circle = 'circle';
    case Oval = 'oval';
    case Custom = 'custom';

    public function label(): string
    {
        return match ($this) {
            self::Rectangle => __('Rectangle'),
            self::Square => __('Square'),
            self::Rounded => __('Rounded rectangle'),
            self::Circle => __('Circle'),
            self::Oval => __('Oval'),
            self::Custom => __('Custom die-cut'),
        };
    }
}

<?php

declare(strict_types=1);

namespace App\Enums;

enum AttributeType: string
{
    case Select = 'select';
    case Multi = 'multiselect'; // several options at once (e.g. interfaces: USB + Ethernet + Wi-Fi)
    case Number = 'number';
    case Text = 'text';
    case Shape = 'shape'; // value comes from the super admin's label shape library
    case Size = 'size';   // width × height in mm (value_number × value_number_2)

    public function label(): string
    {
        return match ($this) {
            self::Select => __('Select (options)'),
            self::Multi => __('Multiple choice (options)'),
            self::Number => __('Number'),
            self::Text => __('Text'),
            self::Shape => __('Label shape'),
            self::Size => __('Size (width × height)'),
        };
    }

    /** Types whose values are options the super admin defines. */
    public function hasOptions(): bool
    {
        return $this === self::Select || $this === self::Multi;
    }
}

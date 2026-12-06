<?php

namespace App\Enums;

enum BookingType: string
{
    case Quotation = 'quotation';
    case Package = 'package';

    public function label(): string
    {
        return match ($this) {
            self::Quotation => 'Charter Quotation',
            self::Package => 'Helicopter Package',
        };
    }
}

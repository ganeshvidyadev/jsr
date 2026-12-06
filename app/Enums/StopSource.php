<?php

namespace App\Enums;

enum StopSource: string
{
    case Airport = 'airport';
    case Helipad = 'helipad';
    case Google = 'google';
    case Custom = 'custom';

    public function isLandingSite(): bool
    {
        return $this === self::Airport || $this === self::Helipad;
    }
}

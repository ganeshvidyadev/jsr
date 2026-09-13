<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

class FlightMoney
{
    public static function minor(string|int $amount): int
    {
        $value = (string) $amount;
        if (! preg_match('/^([0-9]{1,10})(?:\\.([0-9]{1,2}))?$/D', $value, $parts)) {
            throw ValidationException::withMessages(['amount' => 'Enter a non-negative amount with at most two decimal places.']);
        }

        return ((int) $parts[1] * 100) + (int) str_pad($parts[2] ?? '', 2, '0');
    }

    public static function decimal(int $minor): string
    {
        return intdiv($minor, 100).'.'.str_pad((string) ($minor % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function multiply(string $amount, float $quantity): string
    {
        $units = (int) round($quantity * 10000);

        return self::decimal(intdiv(self::minor($amount) * $units + 5000, 10000));
    }
}

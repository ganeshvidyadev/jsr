<?php

namespace App\Enums;

enum OperatorUserRole: string
{
    case Admin = 'admin';
    case Manager = 'manager';
    case SalesPerson = 'sales-person';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Manager => 'Manager',
            self::SalesPerson => 'Sales Person',
        };
    }
}

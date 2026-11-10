<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super-admin';
    case Admin = 'admin';
    case Operations = 'operations';
    case Sales = 'sales';
    case Accounts = 'accounts';
    case Operator = 'operator';
    case Customer = 'customer';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Admin => 'Admin',
            self::Operations => 'Operations Coordinator',
            self::Sales => 'Sales Person',
            self::Accounts => 'Accounts Specialist',
            self::Operator => 'Helicopter Vendor',
            self::Customer => 'Customer',
        };
    }
}

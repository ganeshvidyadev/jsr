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
}

<?php

namespace App\Enums;

enum OperatorStatus: string
{
    case PendingVerification = 'pending-verification';
    case Verified = 'verified';
    case Suspended = 'suspended';
    case Inactive = 'inactive';
}

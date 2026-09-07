<?php

namespace App\Enums;

enum LocationType: string
{
    case Airport = 'airport';
    case Helipad = 'helipad';
    case PrivateLandingSite = 'private-landing-site';
    case TemporaryLandingSite = 'temporary-landing-site';
    case Other = 'other';
}

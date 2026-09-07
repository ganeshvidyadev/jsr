<?php

namespace App\Enums;

enum CustomerType: string
{
    case Individual = 'individual';
    case Corporate = 'corporate';
    case TravelAgent = 'travel-agent';
    case WeddingPlanner = 'wedding-planner';
    case Other = 'other';
}

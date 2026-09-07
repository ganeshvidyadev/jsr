<?php

namespace App\Enums;

enum CharterPurpose: string
{
    case Business = 'business';
    case Leisure = 'leisure';
    case Wedding = 'wedding';
    case Pilgrimage = 'pilgrimage';
    case Corporate = 'corporate';
    case FilmPhotography = 'film-photography';
    case IndustrialVisit = 'industrial-visit';
    case Medical = 'medical';
    case Other = 'other';
}

<?php

declare(strict_types=1);

namespace App\Enum;

enum StatisticsOrder: string
{
    case Count = 'count';
    case Distance = 'distance';
    case Duration = 'duration';
}

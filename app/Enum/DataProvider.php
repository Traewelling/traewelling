<?php

declare(strict_types=1);

namespace App\Enum;

enum DataProvider: string
{
    case DEFAULT = 'default';
    case TRANSITOUS = 'transitous';

    public function isMotis(): bool
    {
        return $this === self::TRANSITOUS;
    }
}

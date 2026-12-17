<?php

declare(strict_types=1);

namespace App\Http\Requests;

class StatisticsPersonalRequest extends StatisticsPeriodRequest
{
    protected ?int $maxDays = 731;
}

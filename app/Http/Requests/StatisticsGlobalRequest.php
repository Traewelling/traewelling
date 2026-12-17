<?php

declare(strict_types=1);

namespace App\Http\Requests;

class StatisticsGlobalRequest extends StatisticsPeriodRequest
{
    protected ?int $maxDays = 365;
}

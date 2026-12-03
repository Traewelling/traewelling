<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Validation\Validator;

class StatisticsGlobalRequest extends StatisticsPeriodRequest
{
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isEmpty() && $this->from()->startOfDay()->diffInDays($this->until()->startOfDay()) > 365) {
                    $validator->errors()->add('until', 'The date range must not be longer than 365 days.');
                }
            },
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enum\StatisticsOrder;
use Illuminate\Validation\Rule;

class StatisticsFavoritesRequest extends StatisticsPeriodRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'order' => ['nullable', Rule::enum(StatisticsOrder::class)],
        ];
    }

    public function order(): StatisticsOrder
    {
        return $this->enum('order', StatisticsOrder::class) ?? StatisticsOrder::Count;
    }
}

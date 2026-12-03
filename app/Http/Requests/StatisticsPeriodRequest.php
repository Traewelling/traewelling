<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;

class StatisticsPeriodRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date'],
            'until' => ['nullable', 'date', 'after_or_equal:from'],
        ];
    }

    public function from(): Carbon
    {
        return $this->filled('from') ? Carbon::parse($this->validated('from')) : Carbon::now()->subWeeks(4);
    }

    public function until(): Carbon
    {
        return $this->filled('until') ? Carbon::parse($this->validated('until'))->endOfDay() : Carbon::now();
    }
}

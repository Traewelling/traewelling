<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StatisticsPeriodRequest extends FormRequest
{
    protected ?int $maxDays = null;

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

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->maxDays !== null && $validator->errors()->isEmpty()
                    && $this->from()->startOfDay()->diffInDays($this->until()->startOfDay()) > $this->maxDays) {
                    $validator->errors()->add('until', sprintf('The date range must not be longer than %d days.', $this->maxDays));
                }
            },
        ];
    }
}

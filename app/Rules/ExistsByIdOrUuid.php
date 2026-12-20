<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

readonly class ExistsByIdOrUuid implements ValidationRule
{
    public function __construct(private string $table) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (Str::isUuid($value)) {
            $exists = DB::table($this->table)->where('uuid', $value)->exists();
        } elseif (filter_var($value, FILTER_VALIDATE_INT) !== false) {
            $exists = DB::table($this->table)->where('id', $value)->exists();
        } else {
            $exists = false;
        }

        if (!$exists) {
            $fail('validation.exists')->translate();
        }
    }
}

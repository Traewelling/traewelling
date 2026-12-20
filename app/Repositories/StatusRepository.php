<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Status;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;

class StatusRepository
{
    /**
     * @throws ModelNotFoundException
     */
    public function getByIdOrUuid(int|string $identifier): Status
    {
        $identifier = (string) $identifier;
        if (Str::isUuid($identifier)) {
            return Status::where('uuid', $identifier)->firstOrFail();
        }
        if (ctype_digit($identifier)) {
            return Status::findOrFail((int) $identifier);
        }

        throw new ModelNotFoundException()->setModel(Status::class, [$identifier]);
    }
}

<?php

declare(strict_types=1);

use App\Models\Checkin;
use App\Services\Checkin\CheckinService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Migrations\Migration;

return new class() extends Migration
{
    public function up(): void
    {
        $checkinService = app(CheckinService::class);

        Checkin::with(['originStopover', 'destinationStopover'])
            ->whereNull('duration')
            ->chunkById(1000, function (Collection $checkins) use ($checkinService): void {
                $checkins->each(fn (Checkin $checkin) => $checkinService->calculateCheckinDuration($checkin));
            });
    }
};

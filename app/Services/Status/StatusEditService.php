<?php

declare(strict_types=1);

namespace App\Services\Status;

use App\Enum\Business;
use App\Enum\StatusVisibility;
use App\Events\StatusUpdateEvent;
use App\Models\Event;
use App\Models\Status;
use App\Models\Stopover;
use App\Services\Checkin\CheckinService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

readonly class StatusEditService
{
    public function __construct(private CheckinService $checkinService) {}

    public function updateStatus(
        Status $status,
        ?string $body,
        Business $business,
        StatusVisibility $visibility,
        ?Event $event,
        Stopover $origin,
        Stopover $destination,
        ?Carbon $manualDeparture,
        ?Carbon $manualArrival,
    ): Status {
        DB::transaction(function () use ($status, $body, $business, $visibility, $event, $origin, $destination, $manualDeparture, $manualArrival): void {
            $checkin = $status->checkin;
            if (!$origin->is($checkin->originStopover) || !$destination->is($checkin->destinationStopover)) {
                $this->checkinService->changeStopovers($checkin, $origin, $destination);
            }

            $checkin->update([
                'manual_departure' => $manualDeparture,
                'manual_arrival' => $manualArrival,
            ]);

            $status->update([
                'body' => $body,
                'business' => $business,
                'visibility' => $status->lock_visibility ? $status->visibility : $visibility,
                'event_id' => $event === null || $status->user->cannot('disallow-events') ? $event?->id : $status->event_id,
            ]);
        });

        $status = $status->fresh(['mentions.mentioned', 'checkin.originStopover.station', 'checkin.destinationStopover.station']);
        StatusUpdateEvent::dispatch($status);

        return $status;
    }
}

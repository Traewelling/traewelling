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
    public function getByUuid(string $uuid, bool $withStationIdentifiers = false): Status
    {
        return Status::where('uuid', $uuid)
            ->with([
                'event.station',
                'mentions.mentioned.profileLinks',
                'client',
                'user.profileLinks',
                'createdByUser.profileLinks',
                'tags',
                'ticket',
                'checkin.originStopover.station',
                'checkin.originStopover.stationIdentifier',
                'checkin.destinationStopover.station',
                'checkin.destinationStopover.stationIdentifier',
                'checkin.trip.originStation',
                'checkin.trip.destinationStation',
                'checkin.trip.operator',
                'checkin.trip.motisSourceLicense',
            ])
            ->when($withStationIdentifiers, fn ($query) => $query->with([
                'checkin.originStopover.station.stationIdentifiers',
                'checkin.destinationStopover.station.stationIdentifiers',
            ]))
            ->withCount('likes')
            ->firstOrFail();
    }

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

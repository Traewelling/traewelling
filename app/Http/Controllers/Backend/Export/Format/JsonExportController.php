<?php

declare(strict_types=1);

namespace App\Http\Controllers\Backend\Export\Format;

use App\Exceptions\DataOverflowException;
use App\Http\Controllers\Backend\Export\ExportController;
use App\Http\Controllers\Controller;
use App\Http\Resources\Export\ExportStatusResource;
use App\Http\Resources\UserResource;
use App\Models\User;
use Carbon\Carbon;
use Closure;
use Illuminate\Database\Eloquent\Relations\HasMany;

abstract class JsonExportController extends Controller
{
    private const int CHUNK_SIZE = 100;

    /**
     * Returns a callback that writes the export as JSON to the output, loading the statuses in chunks.
     *
     * @throws DataOverflowException
     */
    public static function generateExport(User $user, Carbon $timestampFrom, Carbon $timestampTo): Closure
    {
        $query = ExportController::getExportableStatusesQuery($user, $timestampFrom, $timestampTo);
        if ($query->clone()->count() > ExportController::MAX_STATUSES) {
            throw new DataOverflowException();
        }

        $meta = [
            'user' => new UserResource($user),
            'from' => $timestampFrom->toIso8601String(),
            'to' => $timestampTo->toIso8601String(),
            'exportedAt' => Carbon::now()->toIso8601String(),
        ];

        $statuses = $query->with([
            'user',
            'createdByUser',
            'client',
            'event',
            'mentions.mentioned',
            'tags' => fn (HasMany $tags) => $tags->chaperone(),
            'checkin.statusTags',
            'checkin.originStopover.station.stationIdentifiers',
            'checkin.destinationStopover.station.stationIdentifiers',
            'checkin.trip.originStation.stationIdentifiers',
            'checkin.trip.destinationStation.stationIdentifiers',
            'checkin.trip.stopovers.station',
            'checkin.trip.operator',
            'checkin.trip.motisSourceLicense',
        ]);

        return static function () use ($meta, $statuses): void {
            echo '{"meta":' . json_encode($meta, JSON_THROW_ON_ERROR) . ',"data":[';
            $separator = '';
            foreach ($statuses->lazyById(self::CHUNK_SIZE, 'statuses.id', 'id') as $status) {
                echo $separator . json_encode(new ExportStatusResource($status), JSON_THROW_ON_ERROR);
                $separator = ',';
            }
            echo ']}';
        };
    }
}

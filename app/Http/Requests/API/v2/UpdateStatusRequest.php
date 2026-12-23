<?php

declare(strict_types=1);

namespace App\Http\Requests\API\v2;

use App\Enum\Business;
use App\Enum\StatusVisibility;
use App\Models\Event;
use App\Models\Status;
use App\Models\Stopover;
use App\Repositories\EventRepository;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Validator;
use OpenApi\Spec as OA;

#[OA\Schema(
    schema: 'StatusUpdateBodyV2',
    required: ['body', 'business', 'visibility', 'eventId', 'originStopoverId', 'destinationStopoverId', 'manualDeparture', 'manualArrival'],
    properties: [
        new OA\Property(property: 'body', schema: new OA\Schema(description: 'Status text', type: 'string', example: 'Wow. This train is extremely crowded!', nullable: true, maxLength: 280)),
        new OA\Property(property: 'business', schema: new OA\Schema(ref: Business::class)),
        new OA\Property(property: 'visibility', schema: new OA\Schema(ref: StatusVisibility::class)),
        new OA\Property(property: 'eventId', schema: new OA\Schema(description: 'UUID of the event, or null', type: 'string', format: 'uuid', example: '00000000-0000-0000-0000-000000000000', nullable: true)),
        new OA\Property(property: 'originStopoverId', schema: new OA\Schema(description: 'UUID of the origin stopover on the trip of the status', type: 'string', format: 'uuid', example: '00000000-0000-0000-0000-000000000000')),
        new OA\Property(property: 'destinationStopoverId', schema: new OA\Schema(description: 'UUID of the destination stopover on the trip of the status', type: 'string', format: 'uuid', example: '00000000-0000-0000-0000-000000000000')),
        new OA\Property(property: 'manualDeparture', schema: new OA\Schema(description: 'Manual departure time set by the user', type: 'string', format: 'date-time', example: '2020-01-01T11:00:00Z', nullable: true)),
        new OA\Property(property: 'manualArrival', schema: new OA\Schema(description: 'Manual arrival time set by the user', type: 'string', format: 'date-time', example: '2020-01-01T12:00:00Z', nullable: true)),
    ],
)]
class UpdateStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->status());
    }

    public function rules(): array
    {
        $visibility = new Enum(StatusVisibility::class);
        if ($this->user()->can('disallow-status-visibility-change')) {
            $visibility->only([StatusVisibility::PRIVATE, $this->status()->visibility]);
        }

        return [
            'body' => ['present', 'nullable', 'string', 'max:280'],
            'business' => ['required', new Enum(Business::class)],
            'visibility' => ['required', $visibility],
            'eventId' => ['present', 'nullable', 'uuid', 'exists:events,uuid'],
            'originStopoverId' => ['required', 'uuid'],
            'destinationStopoverId' => ['required', 'uuid'],
            'manualDeparture' => ['present', 'nullable', 'date'],
            'manualArrival' => ['present', 'nullable', 'date'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $originIndex = $this->stopovers()->search(fn (Stopover $stopover) => $stopover->uuid === $this->input('originStopoverId'));
                $destinationIndex = $this->stopovers()->search(fn (Stopover $stopover) => $stopover->uuid === $this->input('destinationStopoverId'));
                if ($originIndex === false) {
                    $validator->errors()->add('originStopoverId', 'The given stopover is not part of this trip.');
                }
                if ($destinationIndex === false) {
                    $validator->errors()->add('destinationStopoverId', 'The given stopover is not part of this trip.');
                }
                if ($originIndex === false || $destinationIndex === false) {
                    return;
                }
                if ($destinationIndex <= $originIndex) {
                    $validator->errors()->add('destinationStopoverId', 'The destination must be after the origin.');

                    return;
                }

                $origin = $this->origin();
                $destination = $this->destination();
                if ($this->isDelayTooHigh($this->manualDeparture(), $origin->departure_planned ?? $origin->arrival_planned)) {
                    $validator->errors()->add('manualDeparture', 'The delay of the manual time is too high.');
                }
                if ($this->isDelayTooHigh($this->manualArrival(), $destination->arrival_planned ?? $destination->departure_planned)) {
                    $validator->errors()->add('manualArrival', 'The delay of the manual time is too high.');
                }
            },
        ];
    }

    public function status(): Status
    {
        /** @var Status $status */
        $status = $this->route('status');

        return $status;
    }

    public function body(): ?string
    {
        return $this->validated('body');
    }

    public function business(): Business
    {
        return $this->enum('business', Business::class);
    }

    public function visibility(): StatusVisibility
    {
        return $this->enum('visibility', StatusVisibility::class);
    }

    public function event(): ?Event
    {
        $eventId = $this->validated('eventId');

        return $eventId === null ? null : resolve(EventRepository::class)->getByIdOrUuid($eventId);
    }

    public function origin(): Stopover
    {
        return $this->stopovers()->firstWhere('uuid', $this->input('originStopoverId'));
    }

    public function destination(): Stopover
    {
        return $this->stopovers()->firstWhere('uuid', $this->input('destinationStopoverId'));
    }

    public function manualDeparture(): ?Carbon
    {
        return $this->manualTime('manualDeparture');
    }

    public function manualArrival(): ?Carbon
    {
        return $this->manualTime('manualArrival');
    }

    /**
     * @return Collection<int, Stopover>
     */
    private function stopovers(): Collection
    {
        return $this->status()->checkin->trip->stopovers;
    }

    private function manualTime(string $key): ?Carbon
    {
        $value = $this->input($key);

        return $value === null ? null : Carbon::parse($value, $this->status()->user->timezone)->setSecond(0)->setMillisecond(0);
    }

    private function isDelayTooHigh(?Carbon $time, ?CarbonInterface $planned): bool
    {
        return $time !== null && $planned !== null && abs($time->diffInHours($planned)) > config('trwl.max_delay_hours');
    }
}

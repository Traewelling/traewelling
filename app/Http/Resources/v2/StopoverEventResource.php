<?php

declare(strict_types=1);

namespace App\Http\Resources\v2;

use App\Models\Stopover;
use Carbon\CarbonInterface;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Spec as OA;

#[OA\Schema(
    schema: 'StopoverEventV2',
    required: ['time', 'platform'],
    properties: [
        new OA\Property(
            property: 'time',
            schema: new OA\Schema(required: ['planned', 'real'], properties: [
                new OA\Property(property: 'planned', schema: new OA\Schema(description: 'according to timetable records', type: 'string', format: 'date-time', example: '2022-07-17T11:37:00Z', nullable: true)),
                new OA\Property(property: 'real', schema: new OA\Schema(description: 'according to live data', type: 'string', format: 'date-time', example: '2022-07-17T11:39:00Z', nullable: true)),
            ], type: 'object'),
        ),
        new OA\Property(
            property: 'platform',
            schema: new OA\Schema(required: ['planned', 'real'], properties: [
                new OA\Property(property: 'planned', schema: new OA\Schema(description: 'according to timetable records', type: 'string', example: '5', nullable: true)),
                new OA\Property(property: 'real', schema: new OA\Schema(description: 'according to live data', type: 'string', example: '5 A-F', nullable: true)),
            ], type: 'object'),
        ),
    ],
)]
class StopoverEventResource extends JsonResource
{
    public function __construct(
        Stopover $stopover,
        private readonly ?CarbonInterface $plannedTime,
        private readonly ?CarbonInterface $realTime,
        private readonly ?string $plannedPlatform,
        private readonly ?string $realPlatform,
    ) {
        parent::__construct($stopover);
    }

    public static function arrival(Stopover $stopover): self
    {
        return new self($stopover, $stopover->arrival_planned, $stopover->arrival_real, $stopover->arrival_platform_planned, $stopover->arrival_platform_real);
    }

    public static function departure(Stopover $stopover): self
    {
        return new self($stopover, $stopover->departure_planned, $stopover->departure_real, $stopover->departure_platform_planned, $stopover->departure_platform_real);
    }

    public function toArray($request): array
    {
        return [
            'time' => [
                'planned' => $this->plannedTime?->toIso8601ZuluString(),
                'real' => $this->realTime?->toIso8601ZuluString(),
            ],
            'platform' => [
                'planned' => $this->plannedPlatform,
                'real' => $this->realPlatform,
            ],
        ];
    }
}

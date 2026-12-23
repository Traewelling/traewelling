<?php

namespace App\Dto\GeoJson;

use Illuminate\Support\Collection;
use OpenApi\Spec as OA;

#[OA\Schema(
    title: 'FeatureCollection',
    description: 'featurecollection of multiple GeoJson points',
    required: ['type', 'features'],
    xml: new OA\Xml(name: 'FeatureCollection'),
)]
class FeatureCollection implements \JsonSerializable
{
    #[OA\Property(schema: new OA\Schema(title: 'type', example: 'FeatureCollection'))]
    private string $type;

    /**
     * @var Collection<Feature>
     */
    #[OA\Property(property: 'features', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: '#/components/schemas/Coordinate')))]
    public Collection $features;

    public function __construct(Collection $features, string $type = 'FeatureCollection')
    {
        $this->features = $features;
        $this->type = $type;
    }

    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'features' => $this->features->toArray(),
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}

<?php

declare(strict_types=1);

namespace TanzaniaDevKit\TanzaniaGeo;

/**
 * A district (wilaya), belonging to one region.
 */
final readonly class District extends Location
{
    /**
     * @internal records are created by the library; get them from {@see TanzaniaGeo}
     */
    public function __construct(
        string $id,
        string $name,
        /** Identifier of the region this district belongs to. Same as {@see $parentId}. */
        public string $regionId,
    ) {
        parent::__construct($id, $name, 'district', 'TZ', $regionId);
    }

    /**
     * @return array{id: string, name: string, level: 'district', country_code: string, parent_id: string, region_id: string}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'level' => 'district',
            'country_code' => $this->countryCode,
            'parent_id' => $this->regionId,
            'region_id' => $this->regionId,
        ];
    }
}

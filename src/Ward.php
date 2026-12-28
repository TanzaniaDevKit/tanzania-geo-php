<?php

declare(strict_types=1);

namespace TanzaniaDevKit\TanzaniaGeo;

/**
 * A ward (kata), belonging to one district.
 *
 * Many ward names are shared between districts, so a ward is identified by its
 * {@see $id}, never by its name alone.
 */
final readonly class Ward extends Location
{
    /**
     * @internal records are created by the library; get them from {@see TanzaniaGeo}
     */
    public function __construct(
        string $id,
        string $name,
        /** Identifier of the district this ward belongs to. Same as {@see $parentId}. */
        public string $districtId,
        /** Identifier of the region that district belongs to. */
        public string $regionId,
    ) {
        parent::__construct($id, $name, 'ward', 'TZ', $districtId);
    }

    /**
     * @return array{id: string, name: string, level: 'ward', country_code: string, parent_id: string, district_id: string, region_id: string}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'level' => 'ward',
            'country_code' => $this->countryCode,
            'parent_id' => $this->districtId,
            'district_id' => $this->districtId,
            'region_id' => $this->regionId,
        ];
    }
}

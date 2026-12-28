<?php

declare(strict_types=1);

namespace TanzaniaDevKit\TanzaniaGeo;

/**
 * A region (mkoa). The top level: {@see $parentId} is always null.
 */
final readonly class Region extends Location
{
    /**
     * @internal records are created by the library; get them from {@see TanzaniaGeo}
     */
    public function __construct(string $id, string $name)
    {
        parent::__construct($id, $name, 'region', 'TZ', null);
    }

    /**
     * @return array{id: string, name: string, level: 'region', country_code: string, parent_id: null}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'level' => 'region',
            'country_code' => $this->countryCode,
            'parent_id' => null,
        ];
    }
}

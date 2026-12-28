<?php

declare(strict_types=1);

namespace TanzaniaDevKit\TanzaniaGeo;

/**
 * A region, district or ward. Immutable.
 *
 * Use `instanceof Region`, `District` or `Ward` (or read {@see $level}) to tell
 * them apart.
 */
abstract readonly class Location implements \JsonSerializable
{
    /**
     * @param 'region'|'district'|'ward' $level
     */
    protected function __construct(
        /**
         * Stable identifier, for example `TZ-REG-ARUSHA`. Store this, not the
         * name. It is opaque: do not parse it, and it is not a government code.
         */
        public string $id,
        /** Display name, for example `Dar es Salaam`. May be corrected in a later dataset release. */
        public string $name,
        /** @var 'region'|'district'|'ward' */
        public string $level,
        /** ISO 3166-1 alpha-2 country code. Always `TZ`. */
        public string $countryCode,
        /** Identifier of the record one level up; null for a region. */
        public ?string $parentId,
    ) {}

    /**
     * The record as an array with the field names of the canonical dataset
     * (`country_code`, `parent_id`, ...), in the canonical order.
     *
     * @return array<string, string|null>
     */
    abstract public function toArray(): array;

    /**
     * @return array<string, string|null>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}

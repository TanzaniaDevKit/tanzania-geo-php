<?php

declare(strict_types=1);

namespace TanzaniaDevKit\TanzaniaGeo;

/**
 * Which dataset this version of the library embeds.
 */
final readonly class DatasetInfo implements \JsonSerializable
{
    /**
     * @internal
     *
     * @param array{regions: int, districts: int, wards: int} $recordCounts
     */
    public function __construct(
        /** Version of the embedded dataset. Versioned independently of this package. */
        public string $datasetVersion,
        /** Version of the record schema. */
        public string $schemaVersion,
        /** Version of the cross-SDK API contract this package implements. */
        public string $contractVersion,
        /** Always `TZ`. */
        public string $countryCode,
        /** @var array{regions: int, districts: int, wards: int} */
        public array $recordCounts,
    ) {}

    /**
     * @return array{dataset_version: string, schema_version: string, contract_version: string, country_code: string, record_counts: array{regions: int, districts: int, wards: int}}
     */
    public function toArray(): array
    {
        return [
            'dataset_version' => $this->datasetVersion,
            'schema_version' => $this->schemaVersion,
            'contract_version' => $this->contractVersion,
            'country_code' => $this->countryCode,
            'record_counts' => $this->recordCounts,
        ];
    }

    /**
     * @return array{dataset_version: string, schema_version: string, contract_version: string, country_code: string, record_counts: array{regions: int, districts: int, wards: int}}
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}

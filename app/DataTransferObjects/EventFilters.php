<?php

namespace App\DataTransferObjects;

use Carbon\CarbonImmutable;

final readonly class EventFilters
{
    public function __construct(
        public ?string $city = null,
        public ?string $category = null,
        public ?CarbonImmutable $startsAfter = null,
        public ?CarbonImmutable $startsBefore = null,
        public int $perPage = 15,
    ) {}

    public static function fromArray(array $filter, int $perPage = 15): self
    {
        return new self(
            city: $filter['city'] ?? null,
            category: $filter['category'] ?? null,
            startsAfter: isset($filter['starts_after']) ? CarbonImmutable::parse($filter['starts_after'])->startOfDay() : null,
            startsBefore: isset($filter['starts_before']) ? CarbonImmutable::parse($filter['starts_before'])->endOfDay() : null,
            perPage: $perPage,
        );
    }
}

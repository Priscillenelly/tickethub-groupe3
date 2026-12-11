<?php

namespace App\DataTransferObjects;

use App\Enums\EventCategory;
use Carbon\CarbonImmutable;

final readonly class EventFilters
{
    public function __construct(
        public ?string $city = null,
        public ?EventCategory $category = null,
        public ?CarbonImmutable $startsAfter = null,
        public ?CarbonImmutable $startsBefore = null,
        public int $perPage = 15,
    ) {}

    /**
     * @param  array<string, mixed>  $filter
     */
    public static function fromArray(array $filter, int $perPage = 15): self
    {
        return new self(
            city: $filter['city'] ?? null,
            category: isset($filter['category']) ? EventCategory::from($filter['category']) : null,
            startsAfter: isset($filter['starts_after'])
                ? CarbonImmutable::parse($filter['starts_after'])->startOfDay()
                : null,
            startsBefore: isset($filter['starts_before'])
                ? CarbonImmutable::parse($filter['starts_before'])->endOfDay()
                : null,
            perPage: $perPage,
        );
    }
}

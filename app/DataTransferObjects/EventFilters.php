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
        public ?int $priceMax = null,
        public bool $available = false,
        public string $sortField = 'starts_at',
        public string $sortDirection = 'asc',
        public ?string $search = null,
        public int $perPage = 15,
    ) {}

    /**
     * @param  array<string, mixed>  $filter
     */
    public static function fromArray(array $filter, int $perPage = 15, ?string $sort = null, ?string $search = null): self
    {
        $sort ??= 'starts_at';

        return new self(
            city: $filter['city'] ?? null,
            category: isset($filter['category']) ? EventCategory::from($filter['category']) : null,
            startsAfter: isset($filter['starts_after'])
                ? CarbonImmutable::parse($filter['starts_after'])->startOfDay()
                : null,
            startsBefore: isset($filter['starts_before'])
                ? CarbonImmutable::parse($filter['starts_before'])->endOfDay()
                : null,
            priceMax: isset($filter['price_max']) ? (int) $filter['price_max'] : null,
            available: isset($filter['available'])
                ? filter_var($filter['available'], FILTER_VALIDATE_BOOLEAN)
                : false,
            sortField: ltrim($sort, '-'),
            sortDirection: str_starts_with($sort, '-') ? 'desc' : 'asc',
            search: $search,
            perPage: $perPage,
        );
    }
}

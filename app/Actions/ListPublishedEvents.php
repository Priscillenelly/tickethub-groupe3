<?php

namespace App\Actions;

use App\DataTransferObjects\EventFilters;
use App\Models\Event;
use Illuminate\Pagination\LengthAwarePaginator;

class ListPublishedEvents
{
    public function handle(EventFilters $filters): LengthAwarePaginator
    {
        return Event::query()
            ->published()
            ->upcoming()
            ->when($filters->city, fn ($q, $city) => $q->inCity($city))
            ->when($filters->category, fn ($q, $category) => $q->inCategory($category->value))
            ->when($filters->startsAfter, fn ($q, $date) => $q->startsAfter($date))
            ->when($filters->startsBefore, fn ($q, $date) => $q->startsBefore($date))
            ->with('venue')
            ->orderBy('starts_at')
            ->paginate($filters->perPage);
    }
}

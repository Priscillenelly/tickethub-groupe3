<?php

namespace App\Actions;

use App\DataTransferObjects\EventFilters;
use App\Models\Event;
use Illuminate\Pagination\LengthAwarePaginator;

class ListPublishedEvents
{
    public function handle(EventFilters $filters): LengthAwarePaginator
    {
        $column = match ($filters->sortField) {
            'price' => 'ticket_categories_min_price',
            'title' => 'title',
            default => 'starts_at',
        };

        return Event::query()
            ->published()
            ->upcoming()
            ->when($filters->city, fn ($q, $city) => $q->inCity($city))
            ->when($filters->category, fn ($q, $category) => $q->inCategory($category->value))
            ->when($filters->startsAfter, fn ($q, $date) => $q->startsAfter($date))
            ->when($filters->startsBefore, fn ($q, $date) => $q->startsBefore($date))
            ->withTicketCategory($filters->priceMax, $filters->available)
            ->when($filters->search, fn ($q, $search) => $q->whereFullText(['title', 'description'], $search))
            ->with('venue')
            ->withMin('ticketCategories', 'price')
            ->orderBy($column, $filters->sortDirection)
            ->orderBy('id')
            ->paginate($filters->perPage);
    }
}

<?php

namespace App\Actions;

use App\Models\Event;
use Illuminate\Pagination\LengthAwarePaginator;

class ListPublishedEvents
{
    public function handle(int $perPage = 15): LengthAwarePaginator
    {
        return Event::query()
            ->with('venue:id,name,city')
            ->where('status', 'published')
            ->where('starts_at', '>', now())
            ->orderBy('starts_at')
            ->paginate($perPage);
    }
}

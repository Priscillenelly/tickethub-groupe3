<?php

namespace App\Actions;

use App\Models\Event;

class ShowPublishedEvent
{
    public function handle(int $id): Event
    {
        return Event::query()
            ->where('status', 'published')
            ->with([
                'venue:id,name,city',
                'ticketCategories' => fn ($query) => $query->withCount('tickets'),
            ])
            ->findOrFail($id);
    }
}

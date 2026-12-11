<?php

namespace App\Actions;

use App\Enums\EventStatus;
use App\Models\Event;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class PublishEvent
{
    public function handle(Event $event): Event
    {
        if (! $event->ticketCategories()->exists()) {
            throw ValidationException::withMessages([
                'event' => 'Ajoutez au moins une catégorie de billets avant de publier.',
            ]);
        }

        if (Carbon::parse($event->starts_at)->isPast()) {
            throw ValidationException::withMessages([
                'starts_at' => 'La date de l\'événement doit être dans le futur.',
            ]);
        }

        $event->update(['status' => EventStatus::Published]);

        return $event;
    }
}

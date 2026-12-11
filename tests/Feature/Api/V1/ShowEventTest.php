<?php

use App\Models\Event;
use App\Models\Ticket;
use App\Models\TicketCategory;

use function Pest\Laravel\getJson;

it('affiche le détail d\'un événement publié avec ses catégories', function () {
    $event = Event::factory()->published()->upcoming()->create();
    $category = TicketCategory::factory()->for($event)->create(['quota' => 10]);
    Ticket::factory()->count(3)->for($category, 'ticketCategory')->create();

    getJson("/api/v1/events/{$event->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $event->id)
        ->assertJsonPath('data.ticket_categories.0.name', $category->name)
        ->assertJsonPath('data.ticket_categories.0.remaining', 7)
        ->assertJsonMissingPath('data.price_from');
});

it('renvoie une 404 pour un événement en brouillon', function () {
    $event = Event::factory()->draft()->create();

    getJson("/api/v1/events/{$event->id}")->assertNotFound();
});

it('renvoie une 404 pour un événement inexistant', function () {
    getJson('/api/v1/events/999999')->assertNotFound();
});

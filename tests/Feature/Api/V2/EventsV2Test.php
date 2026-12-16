
<?php

use App\Models\Event;
use App\Models\TicketCategory;

use function Pest\Laravel\getJson;

it('expose price_from en amount et currency dans la liste', function () {
    $event = Event::factory()->published()->upcoming()->create();

    TicketCategory::factory()->for($event)->create(['price' => 5000]);
    TicketCategory::factory()->for($event)->create(['price' => 2500]);

    getJson('/api/v2/events')
        ->assertOk()
        ->assertJsonPath('data.0.price_from', [
            'amount' => 2500,
            'currency' => 'XOF',
        ]);
});

it('expose les prix des catégories au format Money dans le détail', function () {
    $event = Event::factory()->published()->upcoming()->create();

    TicketCategory::factory()->for($event)->create([
        'name' => 'VIP',
        'price' => 30000,
        'quota' => 10,
    ]);

    getJson("/api/v2/events/{$event->id}")
        ->assertOk()
        ->assertJsonPath('data.ticket_categories.0.price', [
            'amount' => 30000,
            'currency' => 'XOF',
        ]);
});

it('renvoie une 404 pour un événement en brouillon', function () {
    $draft = Event::factory()->draft()->create();

    getJson("/api/v2/events/{$draft->id}")
        ->assertNotFound()
        ->assertHeader('Content-Type', 'application/problem+json');
});

it('réutilise la validation de la v1', function () {
    getJson('/api/v2/events?sort=password')
        ->assertUnprocessable();
});

it('ne porte pas les en-têtes de dépréciation', function () {
    getJson('/api/v2/events')
        ->assertHeaderMissing('Deprecation')
        ->assertHeaderMissing('Sunset');
});

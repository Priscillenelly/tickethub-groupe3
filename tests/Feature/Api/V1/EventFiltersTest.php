<?php

use App\Models\Event;
use App\Models\Venue;

use function Pest\Laravel\getJson;

it('filtre par ville', function () {
    $abidjan = Venue::factory()->create(['city' => 'Abidjan']);
    $bouake = Venue::factory()->create(['city' => 'Bouaké']);
    Event::factory()->published()->upcoming()->for($abidjan)->count(2)->create();
    Event::factory()->published()->upcoming()->for($bouake)->create();

    getJson('/api/v1/events?filter[city]=Abidjan')
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

it('filtre par catégorie', function () {
    Event::factory()->published()->upcoming()->count(2)->create(['category' => 'concert']);
    Event::factory()->published()->upcoming()->create(['category' => 'sport']);

    getJson('/api/v1/events?filter[category]=concert')
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

it('filtre par plage de dates', function () {
    Event::factory()->published()->create(['starts_at' => now()->addDays(5)]);
    Event::factory()->published()->create(['starts_at' => now()->addDays(40)]);

    $after = now()->addDays(1)->toDateString();
    $before = now()->addDays(10)->toDateString();

    getJson("/api/v1/events?filter[starts_after]=$after&filter[starts_before]=$before")
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

it('combine plusieurs filtres', function () {
    $abidjan = Venue::factory()->create(['city' => 'Abidjan']);
    Event::factory()->published()->for($abidjan)->create([
        'category' => 'concert',
        'starts_at' => now()->addDays(5),
    ]);
    Event::factory()->published()->for($abidjan)->create([
        'category' => 'sport',
        'starts_at' => now()->addDays(5),
    ]);

    getJson('/api/v1/events?filter[city]=Abidjan&filter[category]=concert')
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

it('expose price_from à null sans catégorie de billet', function () {
    $event = Event::factory()->published()->upcoming()->create();

    $listedEvent = collect(getJson('/api/v1/events')->json('data'))
        ->firstWhere('id', $event->id);

    expect($listedEvent)
        ->toHaveKey('price_from')
        ->and($listedEvent['price_from'])
        ->toBeNull();
});

it('refuse les filtres invalides', function (string $query, string $field) {
    getJson("/api/v1/events?$query")
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'clé inconnue' => ['filter[organizer_id]=1', 'filter'],
    'catégorie hors enum' => ['filter[category]=cinema', 'filter.category'],
    'date invalide' => ['filter[starts_after]=pas-une-date', 'filter.starts_after'],
    'recherche trop courte' => ['q=ja', 'q'],
    'recherche trop longue' => ['q='.str_repeat('a', 101), 'q'],
]);

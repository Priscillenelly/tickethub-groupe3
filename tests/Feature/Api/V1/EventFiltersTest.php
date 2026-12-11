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

it('refuse les filtres invalides', function (string $query, string $field) {
    getJson("/api/v1/events?$query")
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'clé inconnue' => ['filter[organizer_id]=1', 'filter'],
    'catégorie hors enum' => ['filter[category]=cinema', 'filter.category'],
    'date invalide' => ['filter[starts_after]=pas-une-date', 'filter.starts_after'],
]);

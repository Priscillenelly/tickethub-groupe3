<?php

use App\Models\Event;
use App\Models\Venue;

use function Pest\Laravel\getJson;

it('recherche par mots-clés dans le titre', function () {
    Event::factory()->published()->upcoming()->create([
        'title' => 'Soirée jazz au bord de la lagune',
        'description' => 'Concert en plein air',
    ]);
    Event::factory()->published()->upcoming()->create([
        'title' => 'Match de football',
        'description' => 'Finale du championnat',
    ]);

    getJson('/api/v1/events?q=jazz')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.title', 'Soirée jazz au bord de la lagune');
});

it('recherche aussi dans la description', function () {
    Event::factory()->published()->upcoming()->create([
        'title' => 'Grand festival',
        'description' => 'Une scène dédiée au jazz manouche',
    ]);
    Event::factory()->published()->upcoming()->create([
        'title' => 'Conférence tech',
        'description' => 'Intelligence artificielle',
    ]);

    getJson('/api/v1/events?q=jazz')
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

it('combine la recherche avec un filtre', function () {
    $abidjan = Venue::factory()->create(['city' => 'Abidjan']);
    $bouake = Venue::factory()->create(['city' => 'Bouaké']);
    Event::factory()->published()->upcoming()->for($abidjan)->create(['title' => 'Festival jazz']);
    Event::factory()->published()->upcoming()->for($bouake)->create(['title' => 'Nuit jazz']);

    getJson('/api/v1/events?q=jazz&filter[city]=Abidjan')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.title', 'Festival jazz');
});

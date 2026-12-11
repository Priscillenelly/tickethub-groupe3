<?php

use App\Models\Event;
use App\Models\TicketCategory;

use function Pest\Laravel\getJson;

it('refuse les tris interdits', function (string $sort) {
    getJson('/api/v1/events?sort='.urlencode($sort))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('sort');
})->with([
    'colonne sensible' => 'password',
    'injection SQL' => 'id;DROP TABLE users',
    'colonne inexistante' => 'price_from',
    'inverse interdit' => '-id',
]);

it('trie dans l\'ordre demandé', function (string $sort, array $expected) {
    $a = Event::factory()->published()->create(['title' => 'Alpha', 'starts_at' => now()->addDays(3)]);
    $b = Event::factory()->published()->create(['title' => 'Bravo', 'starts_at' => now()->addDays(1)]);
    $c = Event::factory()->published()->create(['title' => 'Charlie', 'starts_at' => now()->addDays(2)]);

    TicketCategory::factory()->for($a)->create(['price' => 3000]);
    TicketCategory::factory()->for($b)->create(['price' => 1000]);
    TicketCategory::factory()->for($c)->create(['price' => 2000]);

    $titles = collect(getJson('/api/v1/events?sort='.$sort)->assertOk()->json('data'))->pluck('title')->all();

    expect($titles)->toBe($expected);
})->with([
    'starts_at' => ['starts_at', ['Bravo', 'Charlie', 'Alpha']],
    '-starts_at' => ['-starts_at', ['Alpha', 'Charlie', 'Bravo']],
    'title' => ['title', ['Alpha', 'Bravo', 'Charlie']],
    '-title' => ['-title', ['Charlie', 'Bravo', 'Alpha']],
    'price' => ['price', ['Bravo', 'Charlie', 'Alpha']],
    '-price' => ['-price', ['Alpha', 'Charlie', 'Bravo']],
]);

it('trie par défaut sur starts_at', function () {
    Event::factory()->published()->create(['title' => 'Plus tard', 'starts_at' => now()->addDays(9)]);
    Event::factory()->published()->create(['title' => 'Plus tôt', 'starts_at' => now()->addDays(2)]);

    $titles = collect(getJson('/api/v1/events')->json('data'))->pluck('title')->all();

    expect($titles)->toBe(['Plus tôt', 'Plus tard']);
});

it('départage les dates égales par id', function () {
    $date = now()->addDays(5);
    $first = Event::factory()->published()->create(['starts_at' => $date]);
    $second = Event::factory()->published()->create(['starts_at' => $date]);

    $ids = collect(getJson('/api/v1/events?sort=-starts_at')->json('data'))->pluck('id')->all();

    expect($ids)->toBe([$first->id, $second->id]);
});

it('expose le prix minimal dans price_from', function () {
    $event = Event::factory()->published()->create();
    TicketCategory::factory()->for($event)->create(['price' => 5000]);
    TicketCategory::factory()->for($event)->create(['price' => 2500]);

    getJson('/api/v1/events')
        ->assertOk()
        ->assertJsonPath('data.0.price_from', '2500.00');
});

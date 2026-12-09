<?php

use App\Models\Event;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\getJson;

it('liste uniquement les événements publiés et à venir', function () {
    Event::factory()->published()->upcoming()->count(3)->create();
    Event::factory()->draft()->create();

    getJson('/api/v1/events')
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonStructure([
            'data' => [['id', 'title', 'category', 'starts_at', 'venue' => ['id', 'name', 'city']]],
            'links',
            'meta',
        ]);
});

it('trie les événements par date de début croissante', function () {
    Event::factory()->published()->upcoming()->count(5)->create();

    $dates = collect(getJson('/api/v1/events')->json('data'))->pluck('starts_at');

    expect($dates->all())->toBe($dates->sort()->values()->all());
});

it('refuse un per_page hors bornes', function (int $perPage) {
    getJson("/api/v1/events?per_page={$perPage}")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('per_page');
})->with([0, 101]);

it('ne dépend pas du nombre d\'événements pour le nombre de requêtes SQL', function () {
    Event::factory()->published()->upcoming()->count(3)->create();
    DB::enableQueryLog();
    getJson('/api/v1/events')->assertOk();
    $avecTrois = count(DB::getQueryLog());

    Event::factory()->published()->upcoming()->count(10)->create();
    DB::flushQueryLog();
    getJson('/api/v1/events')->assertOk();

    expect(count(DB::getQueryLog()))->toBe($avecTrois);
});

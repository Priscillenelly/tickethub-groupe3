<?php

use App\Models\Event;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\Venue;

use function Pest\Laravel\getJson;

function contractEvent(string $title, string $city, string $category, int $price, int $quota, int $sold = 0): Event
{
    $venue = Venue::factory()->create(['city' => $city]);
    $event = Event::factory()->published()->upcoming()->for($venue)->create([
        'title' => $title,
        'category' => $category,
    ]);
    $ticketCategory = TicketCategory::factory()->for($event)->create(['price' => $price, 'quota' => $quota]);

    if ($sold > 0) {
        Ticket::factory()->count($sold)->create(['ticket_category_id' => $ticketCategory->id]);
    }

    return $event;
}

it('refuse les paramètres invalides en 422 au format du contrat', function (string $query, string $field) {
    getJson('/api/v1/events?'.$query)
        ->assertUnprocessable()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('status', 422)
        ->assertJsonValidationErrors($field);
})->with([
    'tri interdit' => ['sort=password', 'sort'],
    'injection dans le tri' => ['sort='.rawurlencode('id;DROP TABLE users'), 'sort'],
    'catégorie inconnue' => ['filter[category]=cinema', 'filter.category'],
    'filtre inconnu' => ['filter[organizer_id]=1', 'filter'],
    'date invalide' => ['filter[starts_after]=pas-une-date', 'filter.starts_after'],
    'fin avant début' => ['filter[starts_after]=2027-06-01&filter[starts_before]=2027-01-01', 'filter.starts_before'],
    'prix négatif' => ['filter[price_max]=-5', 'filter.price_max'],
    'disponibilité non booléenne' => ['filter[available]=peut-etre', 'filter.available'],
    'recherche trop courte' => ['q=ja', 'q'],
    'per_page trop grand' => ['per_page=101', 'per_page'],
    'per_page nul' => ['per_page=0', 'per_page'],
]);

it('combine quatre filtres', function () {
    $match = contractEvent('Concert valide', 'Abidjan', 'concert', 5000, 10);
    contractEvent('Complet', 'Abidjan', 'concert', 5000, 1, sold: 1);
    contractEvent('Mauvaise catégorie', 'Abidjan', 'sport', 5000, 10);
    contractEvent('Autre ville', 'Bouaké', 'concert', 5000, 10);
    contractEvent('Trop cher', 'Abidjan', 'concert', 50000, 10);

    getJson('/api/v1/events?filter[city]=Abidjan&filter[category]=concert&filter[price_max]=10000&filter[available]=1')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $match->id);
});

it('borne la taille de page', function () {
    Event::factory()->published()->upcoming()->count(5)->create();

    getJson('/api/v1/events?per_page=2')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonStructure(['data', 'links', 'meta']);
});

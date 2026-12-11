<?php

use App\Models\Event;
use App\Models\Order;
use App\Models\Ticket;
use App\Models\TicketCategory;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\getJson;

function eventWithCategory(string $title, int $price, int $quota, int $sold = 0): Event
{
    $event = Event::factory()->published()->upcoming()->create(['title' => $title]);
    $category = TicketCategory::factory()->for($event)->create(['price' => $price, 'quota' => $quota]);

    if ($sold > 0) {
        $order = Order::factory()->paid()->for($event)->create();
        Ticket::factory()->count($sold)->create([
            'order_id' => $order->id,
            'ticket_category_id' => $category->id,
        ]);
    }

    return $event;
}

it('filtre par prix maximum', function () {
    eventWithCategory('Pas cher', 5000, 10);
    eventWithCategory('Trop cher', 50000, 10);

    getJson('/api/v1/events?filter[price_max]=10000')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.title', 'Pas cher');
});

it('filtre par disponibilité', function () {
    eventWithCategory('Disponible', 5000, 10, sold: 3);
    eventWithCategory('Complet', 5000, 2, sold: 2);

    getJson('/api/v1/events?filter[available]=1')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.title', 'Disponible');
});

it('applique prix et disponibilité à la même catégorie', function () {
    $event = Event::factory()->published()->upcoming()->create(['title' => 'Piège']);
    TicketCategory::factory()->for($event)->create(['price' => 50000, 'quota' => 10]);
    $standard = TicketCategory::factory()->for($event)->create(['price' => 5000, 'quota' => 1]);
    $order = Order::factory()->paid()->for($event)->create();
    Ticket::factory()->create([
        'order_id' => $order->id,
        'ticket_category_id' => $standard->id,
    ]);

    eventWithCategory('Valide', 5000, 10);

    getJson('/api/v1/events?filter[price_max]=10000&filter[available]=1')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.title', 'Valide');
});

it('ignore available=0', function () {
    eventWithCategory('Complet', 5000, 1, sold: 1);

    getJson('/api/v1/events?filter[available]=0')
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

it('refuse un prix négatif ou une disponibilité non booléenne', function (string $query, string $field) {
    getJson("/api/v1/events?$query")
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'prix négatif' => ['filter[price_max]=-1', 'filter.price_max'],
    'prix texte' => ['filter[price_max]=abc', 'filter.price_max'],
    'available texte' => ['filter[available]=peut-etre', 'filter.available'],
]);

it('ne multiplie pas les requêtes SQL avec le nombre d\'événements', function () {
    foreach (range(1, 2) as $i) {
        eventWithCategory("Event $i", 5000, 10);
    }

    DB::enableQueryLog();
    getJson('/api/v1/events?filter[price_max]=10000&filter[available]=1')->assertOk();
    $twoEventsQueries = count(DB::getQueryLog());

    foreach (range(3, 10) as $i) {
        eventWithCategory("Event $i", 5000, 10);
    }

    DB::flushQueryLog();
    getJson('/api/v1/events?filter[price_max]=10000&filter[available]=1')->assertOk();
    $tenEventsQueries = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($tenEventsQueries)->toBe($twoEventsQueries);
});

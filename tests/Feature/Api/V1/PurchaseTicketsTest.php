<?php

use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\Order;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\User;

use function Pest\Laravel\postJson;

it('crée une commande avec les billets, le prix exact et la devise de la catégorie', function () {
    $user = User::factory()->create();
    $category = TicketCategory::factory()->create([
        'price' => '12.34',
        'currency' => 'EUR',
        'quota' => 2,
    ]);
    $token = $user->createToken('test')->plainTextToken;

    $response = postJson('/api/v1/orders', [
        'ticket_category_id' => $category->id,
        'quantity' => 2,
        'holders' => ['Ada Lovelace', 'Grace Hopper'],
    ], ['Authorization' => "Bearer {$token}"]);

    $response->assertCreated()
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.total', '24.68')
        ->assertJsonPath('data.currency', 'EUR')
        ->assertJsonCount(2, 'data.tickets')
        ->assertJsonPath('data.tickets.0.holder_name', 'Ada Lovelace');

    expect(Order::count())->toBe(1)
        ->and(Ticket::count())->toBe(2)
        ->and($response->json('data.tickets.0.code'))->toBeString();
});

it('refuse une commande non authentifiée', function () {
    $category = TicketCategory::factory()->create();

    postJson('/api/v1/orders', [
        'ticket_category_id' => $category->id,
        'quantity' => 1,
        'holders' => ['Client'],
    ])->assertUnauthorized();
});

it('réserve les achats aux clients', function () {
    $category = TicketCategory::factory()->create();
    $organizer = User::factory()->organizer()->create();
    $organizerToken = $organizer->createToken('test')->plainTextToken;

    postJson('/api/v1/orders', [
        'ticket_category_id' => $category->id,
        'quantity' => 1,
        'holders' => ['Client'],
    ], ['Authorization' => "Bearer {$organizerToken}"])->assertForbidden();
});

it('limite la quantité à six billets', function () {
    $category = TicketCategory::factory()->create();
    $customer = User::factory()->create(['role' => UserRole::Customer]);
    $customerToken = $customer->createToken('test')->plainTextToken;

    postJson('/api/v1/orders', [
        'ticket_category_id' => $category->id,
        'quantity' => 7,
        'holders' => ['Un', 'Deux', 'Trois', 'Quatre', 'Cinq', 'Six', 'Sept'],
    ], ['Authorization' => "Bearer {$customerToken}"])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('quantity');
});

it('refuse la survente sans créer une commande partielle', function () {
    $user = User::factory()->create();
    $category = TicketCategory::factory()->quota(1)->create();
    $token = $user->createToken('test')->plainTextToken;
    $payload = [
        'ticket_category_id' => $category->id,
        'quantity' => 1,
        'holders' => ['Client'],
    ];

    postJson('/api/v1/orders', $payload, ['Authorization' => "Bearer {$token}"])
        ->assertCreated();

    postJson('/api/v1/orders', $payload, ['Authorization' => "Bearer {$token}"])
        ->assertStatus(409)
        ->assertJsonPath('remaining', 0);

    expect(Order::count())->toBe(1)
        ->and(Ticket::count())->toBe(1);
});

it('refuse les achats pour un événement fermé et une quantité incohérente', function () {
    $user = User::factory()->create();
    $event = Event::factory()->create(['status' => EventStatus::Draft]);
    $category = TicketCategory::factory()->for($event)->create();
    $token = $user->createToken('test')->plainTextToken;
    $headers = ['Authorization' => "Bearer {$token}"];

    postJson('/api/v1/orders', [
        'ticket_category_id' => $category->id,
        'quantity' => 1,
        'holders' => ['Client'],
    ], $headers)->assertUnprocessable();

    $event->update(['status' => EventStatus::Published]);

    postJson('/api/v1/orders', [
        'ticket_category_id' => $category->id,
        'quantity' => 2,
        'holders' => ['Client'],
    ], $headers)->assertUnprocessable();

    expect(Order::count())->toBe(0)
        ->and(Ticket::count())->toBe(0);
});

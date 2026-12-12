<?php

use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\TicketCategory;
use App\Models\User;
use App\Models\Venue;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\patchJson;
use function Pest\Laravel\postJson;

function organizer(): User
{
    return User::factory()->create(['role' => UserRole::Organizer]);
}

function validPayload(): array
{
    return [
        'title' => 'Concert test',
        'description' => 'Une belle soirée',
        'category' => 'concert',
        'venue_id' => Venue::factory()->create()->id,
        'starts_at' => now()->addDays(10)->toIso8601String(),
    ];
}

it('crée un événement en brouillon pour l\'organisateur', function () {
    $user = organizer();
    Sanctum::actingAs($user, ['events:write']);

    postJson('/api/v1/events', validPayload() + ['organizer_id' => 999, 'status' => 'published'])
        ->assertCreated();

    $event = Event::latest('id')->first();
    expect($event->status)->toBe(EventStatus::Draft)
        ->and($event->organizer_id)->toBe($user->id);
});

it('refuse la création sans jeton', function () {
    postJson('/api/v1/events', validPayload())->assertUnauthorized();
});

it('refuse la création avec un jeton sans events:write', function () {
    Sanctum::actingAs(User::factory()->create(['role' => UserRole::Customer]), []);

    postJson('/api/v1/events', validPayload())->assertForbidden();
});

it('refuse une création invalide', function () {
    Sanctum::actingAs(organizer(), ['events:write']);

    postJson('/api/v1/events', ['title' => ''])->assertUnprocessable();
});

it('refuse la modification par un autre organisateur avant validation', function () {
    $event = Event::factory()->for(organizer(), 'organizer')->create();
    Sanctum::actingAs(organizer(), ['events:write']);

    patchJson("/api/v1/events/{$event->id}", ['title' => ''])->assertForbidden();
});

it('autorise le propriétaire à modifier', function () {
    $owner = organizer();
    $event = Event::factory()->for($owner, 'organizer')->create();
    Sanctum::actingAs($owner, ['events:write']);

    patchJson("/api/v1/events/{$event->id}", ['title' => 'Nouveau titre'])
        ->assertOk()
        ->assertJsonPath('data.title', 'Nouveau titre');
});

it('autorise un admin à modifier l\'événement d\'un autre', function () {
    $event = Event::factory()->for(organizer(), 'organizer')->create();
    Sanctum::actingAs(User::factory()->create(['role' => UserRole::Admin]), ['events:write']);

    patchJson("/api/v1/events/{$event->id}", ['title' => 'Par admin'])->assertOk();
});

it('refuse la publication par un autre organisateur', function () {
    $event = Event::factory()->draft()->for(organizer(), 'organizer')->create();
    TicketCategory::factory()->for($event)->create();
    Sanctum::actingAs(organizer(), ['events:write']);

    postJson("/api/v1/events/{$event->id}/publish")->assertForbidden();
});

it('refuse de publier sans catégorie de billets', function () {
    $owner = organizer();
    $event = Event::factory()->draft()->for($owner, 'organizer')->create(['starts_at' => now()->addDays(5)]);
    Sanctum::actingAs($owner, ['events:write']);

    postJson("/api/v1/events/{$event->id}/publish")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('event');
});

it('refuse de publier un événement dont la date est passée', function () {
    $owner = organizer();
    $event = Event::factory()->draft()->for($owner, 'organizer')->create(['starts_at' => now()->subDay()]);
    TicketCategory::factory()->for($event)->create();
    Sanctum::actingAs($owner, ['events:write']);

    postJson("/api/v1/events/{$event->id}/publish")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('starts_at');
});

it('publie un événement valide', function () {
    $owner = organizer();
    $event = Event::factory()->draft()->for($owner, 'organizer')->create(['starts_at' => now()->addDays(5)]);
    TicketCategory::factory()->for($event)->create();
    Sanctum::actingAs($owner, ['events:write']);

    postJson("/api/v1/events/{$event->id}/publish")->assertOk();

    expect($event->fresh()->status)->toBe(EventStatus::Published);
});

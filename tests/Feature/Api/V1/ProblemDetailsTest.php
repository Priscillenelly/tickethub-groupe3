<?php

use App\Models\Event;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

function expectProblem($response, int $status): void
{
    $response
        ->assertStatus($status)
        ->assertJsonStructure(['type', 'title', 'status', 'detail'])
        ->assertJsonPath('status', $status);

    expect($response->headers->get('Content-Type'))
        ->toContain('application/problem+json');
}

it('renvoie une 404 au format problem+json pour un événement inexistant', function () {
    expectProblem(getJson('/api/v1/events/999999'), 404);
});

it('renvoie une 404 au format problem+json pour un événement en brouillon', function () {
    $draft = Event::factory()->draft()->create();

    expectProblem(getJson("/api/v1/events/{$draft->id}"), 404);
});

it('renvoie une 404 au format problem+json pour une route inconnue', function () {
    expectProblem(getJson('/api/v1/nimporte-quoi'), 404);
});

it('renvoie une 405 au format problem+json pour une méthode non autorisée', function () {
    $response = postJson('/api/v1/events/1');

    expectProblem($response, 405);
    $response->assertHeader('Allow');
});

it('renvoie une 422 avec le détail des champs fautifs', function () {
    $response = getJson('/api/v1/events?per_page=500');

    expectProblem($response, 422);
    $response->assertJsonStructure(['errors' => ['per_page']]);
});

it('renvoie une 401 problem+json quand aucun jeton valide n\'est fourni', function () {
    expectProblem(deleteJson('/api/v1/auth/tokens/current'), 401);
});

it('renvoie une 403 problem+json quand l\'autorisation échoue', function () {
    Route::get('api/test-forbidden', function () {
        throw new AuthorizationException;
    });

    expectProblem(getJson('/api/test-forbidden'), 403);
});

it('garde les accents lisibles dans le corps JSON', function () {
    $response = getJson('/api/v1/events?sort=password');

    expect($response->getContent())
        ->toContain('Données invalides')
        ->not->toContain('\u00e9');
});

it('renvoie une 500 sans trace ni message interne quand APP_DEBUG est false', function () {
    config(['app.debug' => false]);

    Route::get('api/test-boom', function () {
        throw new RuntimeException('secret interne');
    });

    $response = getJson('/api/test-boom');

    expectProblem($response, 500);
    $response
        ->assertJsonMissingPath('trace')
        ->assertJsonMissingPath('exception')
        ->assertJsonMissingPath('file')
        ->assertJsonMissingPath('line');

    expect($response->getContent())->not->toContain('secret interne');
});

it('renvoie du JSON même sans en-tête Accept', function () {
    $response = $this->get('/api/v1/events?per_page=500');

    expectProblem($response, 422);
});

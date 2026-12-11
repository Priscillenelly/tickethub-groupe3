<?php

use App\Enums\UserRole;
use App\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\postJson;

it('émet un jeton organisateur avec events:write', function () {
    $user = User::factory()->create(['password' => 'secret123', 'role' => UserRole::Organizer]);

    $token = postJson('/api/v1/auth/tokens', [
        'email' => $user->email,
        'password' => 'secret123',
        'device_name' => 'test',
    ])->assertCreated()->json('token');

    expect(PersonalAccessToken::findToken($token)->abilities)->toBe(['events:write']);
});

it('émet un jeton client sans ability', function () {
    $user = User::factory()->create(['password' => 'secret123', 'role' => UserRole::Customer]);

    $token = postJson('/api/v1/auth/tokens', [
        'email' => $user->email,
        'password' => 'secret123',
        'device_name' => 'test',
    ])->assertCreated()->json('token');

    expect(PersonalAccessToken::findToken($token)->abilities)->toBe([]);
});

it('refuse des identifiants faux sans préciser lequel', function (array $payload) {
    postJson('/api/v1/auth/tokens', $payload + ['device_name' => 'test'])
        ->assertUnauthorized()
        ->assertJsonPath('detail', 'Identifiants invalides.');
})->with([
    'mauvais mot de passe' => [['email' => 'a@a.com', 'password' => 'faux']],
    'e-mail inconnu' => [['email' => 'x@x.com', 'password' => 'faux']],
]);

it('révoque le jeton courant', function () {
    $user = User::factory()->create();
    $plain = $user->createToken('t')->plainTextToken;

    deleteJson('/api/v1/auth/tokens/current', [], ['Authorization' => "Bearer $plain"])->assertNoContent();

    expect($user->tokens()->count())->toBe(0);
});

it('limite la connexion à 5 tentatives par minute', function () {
    $email = 'rate-limit-'.fake()->uuid().'@example.test';

    foreach (range(1, 5) as $i) {
        postJson('/api/v1/auth/tokens', ['email' => $email, 'password' => 'x', 'device_name' => 't'])->assertUnauthorized();
    }

    postJson('/api/v1/auth/tokens', ['email' => $email, 'password' => 'x', 'device_name' => 't'])->assertTooManyRequests();
});

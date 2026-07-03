<?php

use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;

uses(RefreshDatabase::class);

function account(string $pseudo = 'U'): array
{
    $token = postJson('/api/v1/auth/register', ['pseudonym' => $pseudo])->json('token');

    return ['Authorization' => "Bearer {$token}"];
}

// --- Préférences ---

it('returns opt-in-strict defaults (all notifications off) — G9', function () {
    getJson('/api/v1/preferences', account())->assertOk()->assertJson([
        'preferences' => [
            'binauralEnabled' => false,
            'binauralVolume' => 5,
            'notifProgramme' => false,
            'notifResume' => false,
            'notifMessages' => false,
        ],
    ]);
});

it('partially updates preferences and leaves the rest at their defaults', function () {
    $auth = account();

    putJson('/api/v1/preferences', ['binauralVolume' => 8, 'notifMessages' => true], $auth)
        ->assertOk()
        ->assertJsonPath('preferences.binauralVolume', 8)
        ->assertJsonPath('preferences.notifMessages', true)
        ->assertJsonPath('preferences.notifProgramme', false)   // resté opt-out
        ->assertJsonPath('preferences.binauralEnabled', false);

    // persisté
    getJson('/api/v1/preferences', $auth)->assertJsonPath('preferences.binauralVolume', 8);
});

it('rejects an out-of-range binaural volume', function () {
    putJson('/api/v1/preferences', ['binauralVolume' => 42], account())->assertStatus(422);
});

it('requires auth for preferences', function () {
    getJson('/api/v1/preferences')->assertUnauthorized();
});

// --- Favoris ---

it('adds a favorite idempotently and lists it', function () {
    test()->seed(CatalogSeeder::class);
    $auth = account();

    putJson('/api/v1/favorites/court-decrocher-stress', [], $auth)->assertNoContent();
    putJson('/api/v1/favorites/court-decrocher-stress', [], $auth)->assertNoContent(); // rejeu → toujours 1

    expect(getJson('/api/v1/favorites', $auth)->assertOk()->json('favorites'))
        ->toBe(['court-decrocher-stress']);

    deleteJson('/api/v1/favorites/court-decrocher-stress', [], $auth)->assertNoContent();
    expect(getJson('/api/v1/favorites', $auth)->json('favorites'))->toBe([]);
});

it('404s adding an unknown track as a favorite', function () {
    test()->seed(CatalogSeeder::class);
    putJson('/api/v1/favorites/nope', [], account())->assertNotFound();
});

it('keeps favorites private and isolated across accounts (G12)', function () {
    test()->seed(CatalogSeeder::class);
    $a = account('A');
    $b = account('B');
    // Le guard Sanctum mémoïse le user résolu entre requêtes d'un même test → on le réinitialise
    // avant chaque bascule de compte pour forcer la ré-résolution depuis le Bearer (artefact de harness).
    $forget = fn () => $this->app['auth']->forgetGuards();

    $forget();
    putJson('/api/v1/favorites/court-decrocher-stress', [], $a)->assertNoContent();

    $forget();
    expect(getJson('/api/v1/favorites', $b)->json('favorites'))->toBe([]); // B ne voit rien

    $forget();
    deleteJson('/api/v1/favorites/court-decrocher-stress', [], $b)->assertNoContent(); // B ne peut pas toucher A

    $forget();
    expect(getJson('/api/v1/favorites', $a)->json('favorites'))->toBe(['court-decrocher-stress']);
});

it('requires auth for favorites', function () {
    getJson('/api/v1/favorites')->assertUnauthorized();
});

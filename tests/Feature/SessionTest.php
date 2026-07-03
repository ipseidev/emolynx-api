<?php

use App\Models\Session;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

uses(RefreshDatabase::class);

function sessionAuth(): array
{
    test()->seed(CatalogSeeder::class);
    $token = postJson('/api/v1/auth/register', ['pseudonym' => 'S'])->json('token');

    return ['Authorization' => "Bearer {$token}"];
}

function fullRitual(): array
{
    return [
        'states' => [
            ['id' => 'stresse', 'before' => 7, 'after' => 3],
            ['id' => 'fatigue', 'before' => 5, 'after' => 4],
        ],
        'answers' => [
            ['phase' => 'before', 'step' => 'breath', 'options' => ['rapide', 'superficielle']],
            ['phase' => 'before', 'step' => 'resource', 'options' => ['calme', 'lacher-prise']],
            ['phase' => 'before', 'step' => 'deposit', 'options' => ['charge-mentale', 'fatigue', 'autre']],
            ['phase' => 'before', 'step' => 'state', 'options' => ['autre']],
            ['phase' => 'after', 'step' => 'breath', 'options' => ['plus-lente']],
            ['phase' => 'after', 'step' => 'seen', 'options' => ['paysage', 'couleur']],
            ['phase' => 'after', 'step' => 'resource-felt', 'options' => ['serenite', 'legerete']],
        ],
    ];
}

function ingest(array $auth, array $overrides = [], ?string $key = null)
{
    $payload = array_merge([
        'trackId' => 'court-decrocher-stress',
        'occurredOn' => '2025-06-15', // jour LOCAL fourni par le client (pas d'instant absolu)
        'timeBucket' => 'soir',
        'ritual' => fullRitual(),
    ], $overrides);

    return postJson('/api/v1/sessions', $payload, $auth + ['Idempotency-Key' => $key ?? (string) Str::uuid()]);
}

it('ingests a full ritual session (R first-class + generic answers, day-truncated)', function () {
    $auth = sessionAuth();

    $id = ingest($auth)->assertCreated()->json('id');

    $s = Session::find($id);
    expect($s->audio_type)->toBe('hypnose')
        ->and($s->time_bucket)->toBe('soir')
        ->and($s->occurred_on->toDateString())->toBe('2025-06-15') // jour local verbatim, sans dérive de fuseau
        ->and($s->states()->count())->toBe(2)
        ->and($s->answers()->count())->toBe(13);
});

it('is idempotent on replay (same key → same id, no duplicate)', function () {
    $auth = sessionAuth();
    $key = (string) Str::uuid();

    $first = ingest($auth, [], $key)->assertCreated()->json('id');
    $second = ingest($auth, [], $key)->assertOk()->json('id');

    expect($second)->toBe($first)
        ->and(Session::count())->toBe(1);
});

it('rejects free text smuggled into a ritual option (G3) and persists nothing', function () {
    $auth = sessionAuth();
    $ritual = fullRitual();
    $ritual['answers'][] = ['phase' => 'before', 'step' => 'deposit', 'options' => ['je vais très mal']];

    ingest($auth, ['ritual' => $ritual])->assertStatus(422);
    expect(Session::count())->toBe(0);
});

it('rejects an unknown ritual step (G3)', function () {
    $auth = sessionAuth();
    $ritual = fullRitual();
    $ritual['answers'][] = ['phase' => 'before', 'step' => 'note', 'options' => ['secret']];

    ingest($auth, ['ritual' => $ritual])->assertStatus(422);
});

it('rejects a non-selectable emotion (5 only; autre/serein are not states)', function () {
    $auth = sessionAuth();
    $ritual = fullRitual();
    $ritual['states'][] = ['id' => 'serein', 'before' => 2];

    ingest($auth, ['ritual' => $ritual])->assertStatus(422);
});

it('records a son listen without ritual, and rejects a ritual on a son', function () {
    $auth = sessionAuth();

    postJson('/api/v1/sessions', ['trackId' => 'son-pluie', 'occurredOn' => '2025-06-15', 'timeBucket' => 'nuit'],
        $auth + ['Idempotency-Key' => (string) Str::uuid()])->assertCreated();

    ingest($auth, ['trackId' => 'son-pluie', 'timeBucket' => 'nuit'])->assertStatus(422);
});

it('requires an opaque UUID Idempotency-Key', function () {
    $auth = sessionAuth();
    $payload = ['trackId' => 'court-decrocher-stress', 'occurredOn' => '2025-06-15', 'timeBucket' => 'soir'];

    postJson('/api/v1/sessions', $payload, $auth)->assertStatus(422);
    postJson('/api/v1/sessions', $payload, $auth + ['Idempotency-Key' => 'not-a-uuid'])->assertStatus(422);
});

it('rejects a future or malformed occurredOn', function () {
    $auth = sessionAuth();

    ingest($auth, ['occurredOn' => now()->addDays(5)->toDateString()])->assertStatus(422); // futur
    ingest($auth, ['occurredOn' => '15/06/2025'])->assertStatus(422);                        // mauvais format
});

it('rejects duplicate emotions and single-select breath split across entries', function () {
    $auth = sessionAuth();

    $dup = fullRitual();
    $dup['states'][] = ['id' => 'stresse', 'before' => 1]; // doublon d'émotion
    ingest($auth, ['ritual' => $dup])->assertStatus(422);

    $split = fullRitual();
    // deux `after.breath` en objets séparés → doit être rejeté (agrégation single-select)
    $split['answers'][] = ['phase' => 'after', 'step' => 'breath', 'options' => ['inchangee']];
    ingest($auth, ['ritual' => $split])->assertStatus(422);
});

it('lists only the caller\'s own sessions and requires auth (G4/G12)', function () {
    getJson('/api/v1/sessions')->assertUnauthorized();

    $auth = sessionAuth();
    ingest($auth)->assertCreated();

    expect(getJson('/api/v1/sessions', $auth)->assertOk()->json('sessions'))->toHaveCount(1);
});

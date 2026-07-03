<?php

use App\Models\AccompanimentPhrase;
use App\Support\RedList;
use Database\Seeders\PhraseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;

uses(RefreshDatabase::class);

function accompAccount(string $pseudo = 'U'): array
{
    $token = postJson('/api/v1/auth/register', ['pseudonym' => $pseudo])->json('token');

    return ['Authorization' => "Bearer {$token}"];
}

it('rejects a phrase containing red-list vocabulary at write time (G8)', function () {
    expect(fn () => AccompanimentPhrase::create(['register' => 'validation', 'text' => 'Améliore ta performance.']))
        ->toThrow(InvalidArgumentException::class);

    expect(AccompanimentPhrase::count())->toBe(0);
});

it('keeps every seeded phrase red-list clean', function () {
    test()->seed(PhraseSeeder::class);

    AccompanimentPhrase::all()->each(
        fn (AccompanimentPhrase $p) => expect(RedList::violations($p->text))->toBe([])
    );
    expect(AccompanimentPhrase::count())->toBeGreaterThan(0);
});

it('serves nothing until the user opts in to messages (G9)', function () {
    test()->seed(PhraseSeeder::class);
    $auth = accompAccount();

    // opt-out par défaut → aucune phrase, même si le catalogue en contient
    expect(getJson('/api/v1/accompaniment-phrases', $auth)->assertOk()->json('phrases'))->toBe([]);

    putJson('/api/v1/preferences', ['notifMessages' => true], $auth)->assertOk();

    expect(getJson('/api/v1/accompaniment-phrases', $auth)->assertOk()->json('phrases'))
        ->not->toBeEmpty();
});

it('filters phrases by register', function () {
    test()->seed(PhraseSeeder::class);
    $auth = accompAccount();
    putJson('/api/v1/preferences', ['notifMessages' => true], $auth)->assertOk();

    $phrases = getJson('/api/v1/accompaniment-phrases?register=apaisement', $auth)->assertOk()->json('phrases');

    expect($phrases)->not->toBeEmpty()
        ->and(collect($phrases)->pluck('register')->unique()->values()->all())->toBe(['apaisement']);
});

it('rejects an unknown register', function () {
    $auth = accompAccount();
    putJson('/api/v1/preferences', ['notifMessages' => true], $auth)->assertOk();

    getJson('/api/v1/accompaniment-phrases?register=nope', $auth)->assertStatus(422);
});

it('requires auth for accompaniment phrases', function () {
    getJson('/api/v1/accompaniment-phrases')->assertUnauthorized();
});

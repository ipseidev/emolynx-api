<?php

use App\Models\Account;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

uses(RefreshDatabase::class);

it('registers and issues a token that resolves back to the same account (round-trip)', function () {
    $res = postJson('/api/v1/auth/register', ['pseudonym' => 'Marie'])->assertCreated();

    $token = $res->json('token');
    $id = $res->json('account.id');
    expect($token)->toBeString()
        ->and($res->json('recoveryCode'))->toBeString();

    getJson('/api/v1/me', ['Authorization' => "Bearer {$token}"])
        ->assertOk()
        ->assertJsonPath('account.id', $id);
});

it('allows two accounts with the same pseudonym (display-only, non unique)', function () {
    postJson('/api/v1/auth/register', ['pseudonym' => 'Marie'])->assertCreated();
    postJson('/api/v1/auth/register', ['pseudonym' => 'Marie'])->assertCreated();

    expect(Account::count())->toBe(2);
});

it('recovers on a new device via the backup code, without duplicating the account', function () {
    $reg = postJson('/api/v1/auth/register', ['pseudonym' => 'Ana'])->assertCreated();
    $code = $reg->json('recoveryCode');
    $id = $reg->json('account.id');

    $rec = postJson('/api/v1/auth/recovery/code', ['recoveryCode' => $code])->assertOk();

    expect($rec->json('account.id'))->toBe($id)
        ->and(Account::count())->toBe(1);

    getJson('/api/v1/me', ['Authorization' => 'Bearer '.$rec->json('token')])->assertOk();
});

it('rejects an unknown backup code', function () {
    postJson('/api/v1/auth/recovery/code', ['recoveryCode' => 'AAAAA-BBBBB-CCCCC-DDDDD'])
        ->assertStatus(422);
});

it('hard-deletes the account and revokes its tokens', function () {
    $reg = postJson('/api/v1/auth/register', ['pseudonym' => 'Ana'])->assertCreated();
    $token = $reg->json('token');

    deleteJson('/api/v1/account', [], ['Authorization' => "Bearer {$token}"])->assertNoContent();

    // Vérification par l'état DB : compte purgé + jetons révoqués (le re-check HTTP dans le même
    // test heurterait la mémoïsation du guard entre requêtes — artefact de harness, pas la prod).
    expect(Account::count())->toBe(0)
        ->and(\Laravel\Sanctum\PersonalAccessToken::count())->toBe(0);

    // Nouvelle requête, guards réinitialisés : le token supprimé n'authentifie plus.
    $this->app['auth']->forgetGuards();
    getJson('/api/v1/me', ['Authorization' => "Bearer {$token}"])->assertUnauthorized();
});

it('holds no identity PII columns on the accounts table (G1)', function () {
    $cols = Schema::getColumnListing('accounts');

    expect($cols)->not->toContain('password')
        ->and($cols)->not->toContain('phone')
        ->and($cols)->not->toContain('name')
        ->and($cols)->not->toContain('dob')
        ->and($cols)->toContain('pseudonym');
});

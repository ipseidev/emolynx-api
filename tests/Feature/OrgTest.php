<?php

use App\Models\Account;
use App\Models\JoinCode;
use App\Models\Org;
use App\Models\OrgAdmin;
use App\Models\OrgSeatUsage;
use App\Models\Structure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

uses(RefreshDatabase::class);

function makeJoinCode(array $overrides = []): JoinCode
{
    $org = Org::create(['legal_name' => 'O', 'licensed_seats' => 10]);
    $structure = Structure::create(['org_id' => $org->id, 'display_name' => 'Site A']);

    return JoinCode::create(array_merge(
        ['org_id' => $org->id, 'structure_id' => $structure->id, 'code' => 'ABC234', 'status' => 'active'],
        $overrides,
    ));
}

it('provisions an org via the Ops command (org + structure + invited admin + code + seat row)', function () {
    $this->artisan('emolynx:provision-org', [
        'legalName' => 'EHPAD Les Tilleuls', 'adminEmail' => 'dir@tilleuls.fr', '--seats' => 30,
    ])->assertSuccessful();

    expect(Org::count())->toBe(1)
        ->and(Structure::count())->toBe(1)
        ->and(OrgAdmin::where('status', 'invited')->count())->toBe(1)
        ->and(JoinCode::where('status', 'active')->count())->toBe(1);

    $seat = OrgSeatUsage::first();
    expect($seat->licensed_seats)->toBe(30)->and($seat->seats_used)->toBe(0);
});

it('attaches a new account to its org/structure via a valid join code', function () {
    $jc = makeJoinCode();

    $res = postJson('/api/v1/auth/register', ['pseudonym' => 'Soignant', 'joinCode' => $jc->code])
        ->assertCreated()
        ->assertJsonPath('joinResolved', true);

    $account = Account::find($res->json('account.id'));
    expect($account->org_id)->toBe($jc->org_id)
        ->and($account->structure_id)->toBe($jc->structure_id);

    getJson('/api/v1/me', ['Authorization' => 'Bearer '.$res->json('token')])
        ->assertJsonPath('account.structure.name', 'Site A');
});

it('creates an UNATTACHED account for an unknown / revoked / expired code (soft, non-blocking)', function () {
    makeJoinCode(['code' => 'REV234', 'status' => 'revoked']);
    makeJoinCode(['code' => 'EXP234', 'status' => 'active', 'expires_at' => now()->subDay()->toDateString()]);

    foreach (['ZZZ999', 'REV234', 'EXP234'] as $code) {
        $res = postJson('/api/v1/auth/register', ['pseudonym' => 'U', 'joinCode' => $code])
            ->assertCreated()
            ->assertJsonPath('joinResolved', false);
        expect(Account::find($res->json('account.id'))->org_id)->toBeNull();
    }
});

it('attaches after the fact via POST /me/join', function () {
    $jc = makeJoinCode();
    $res = postJson('/api/v1/auth/register', ['pseudonym' => 'U'])->assertCreated();
    $auth = ['Authorization' => 'Bearer '.$res->json('token')];

    postJson('/api/v1/me/join', ['code' => $jc->code], $auth)
        ->assertOk()
        ->assertJsonPath('joined', true)
        ->assertJsonPath('account.structure.name', 'Site A');
});

it('counts only active in-window accounts as seats (honest counter)', function () {
    $jc = makeJoinCode();
    $org = Org::find($jc->org_id);

    Account::forceCreate(['pseudonym' => 'A', 'org_id' => $org->id, 'structure_id' => $jc->structure_id, 'status' => 'active', 'last_active_on' => now()->toDateString()]);
    Account::forceCreate(['pseudonym' => 'B', 'org_id' => $org->id, 'status' => 'active', 'last_active_on' => now()->subDays(90)->toDateString()]); // hors fenêtre

    $this->artisan('emolynx:recount-seats')->assertSuccessful();

    expect(OrgSeatUsage::where('org_id', $org->id)->first()->seats_used)->toBe(1);
});

it('generates unique 6-char join codes from an unambiguous alphabet', function () {
    $code = JoinCode::generateUniqueCode();
    expect($code)->toMatch('/^[A-HJ-NP-Z2-9]{6}$/'); // ni O/0 ni I/1
});

// Régression : la connexion Filament (SESSION_DRIVER=database) écrit l'id de l'admin dans
// sessions.user_id. Nos authenticatables ont des PK UUID → la colonne DOIT être string, pas bigint
// (sinon 22P02). Les tests HTTP utilisent le driver de session `array` et ne l'attrapent pas → on
// reproduit ici l'écriture exacte. Casse si un migrate:fresh régresse vers foreignId (bigint).
it('stores a UUID user_id in the framework sessions table (Filament DB session compat)', function () {
    \Illuminate\Support\Facades\DB::table('sessions')->insert([
        'id' => 'test-'.Str::uuid(),
        'user_id' => (string) Str::uuid(),
        'payload' => 'x',
        'last_activity' => 1,
    ]);

    expect(\Illuminate\Support\Facades\DB::table('sessions')->count())->toBe(1);
});

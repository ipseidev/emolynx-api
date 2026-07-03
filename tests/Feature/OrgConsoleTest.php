<?php

use App\Models\JoinCode;
use App\Models\Org;
use App\Models\OrgAdmin;
use App\Models\Structure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

uses(RefreshDatabase::class);

function makeAdmin(string $status = 'active'): OrgAdmin
{
    $org = Org::create(['legal_name' => 'EHPAD X', 'licensed_seats' => 10]);

    return OrgAdmin::forceCreate([
        'org_id' => $org->id,
        'email' => 'a'.uniqid().'@x.fr',
        'name' => 'Dir',
        'role' => 'owner',
        'status' => $status,
        'password' => Hash::make('password123'),
    ]);
}

it('serves the Filament org login page', function () {
    get('/org/login')->assertOk();
});

it('activates an invited admin through the invitation link', function () {
    $org = Org::create(['legal_name' => 'EHPAD X', 'licensed_seats' => 10]);
    $token = 'invite-token-abc';
    $admin = OrgAdmin::forceCreate([
        'org_id' => $org->id, 'email' => 'dir@x.fr', 'role' => 'owner', 'status' => 'invited',
        'invite_token_hash' => hash('sha256', $token), 'invite_expires_at' => now()->addDays(7),
    ]);

    get("/invite/{$token}")->assertOk()->assertSee('dir@x.fr');
    post("/invite/{$token}", ['name' => 'Directrice', 'password' => 'password123', 'password_confirmation' => 'password123'])
        ->assertRedirect('/org/login');

    $admin->refresh();
    expect($admin->status)->toBe('active')->and($admin->password)->not->toBeNull();
});

it('rejects an unknown invitation token', function () {
    get('/invite/nope')->assertNotFound();
});

it('lets an active admin reach the console but denies an invited one (canAccessPanel)', function () {
    actingAs(makeAdmin('active'), 'org_admin')->get('/org')->assertOk();
    actingAs(makeAdmin('invited'), 'org_admin')->get('/org')->assertForbidden();
});

it('scopes the poster to the admin\'s own org', function () {
    $admin = makeAdmin('active');
    $structure = Structure::create(['org_id' => $admin->org_id, 'display_name' => 'Site']);
    $jc = JoinCode::create(['org_id' => $admin->org_id, 'structure_id' => $structure->id, 'code' => 'ABC234']);

    get("/poster/{$jc->id}")->assertRedirect(); // invité → login
    actingAs($admin, 'org_admin')->get("/poster/{$jc->id}")->assertOk()->assertSee('ABC234');

    actingAs(makeAdmin('active'), 'org_admin')->get("/poster/{$jc->id}")->assertForbidden(); // autre org
});

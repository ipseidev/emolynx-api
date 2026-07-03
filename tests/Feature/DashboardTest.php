<?php

use App\Models\Account;
use App\Models\Org;
use App\Models\OrgAdmin;
use App\Models\Session;
use App\Models\SessionState;
use App\Models\Structure;
use App\Services\Aggregation\AggregationService;
use App\Services\Dashboard\DashboardQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

uses(RefreshDatabase::class);

beforeEach(fn () => config([
    'emolynx.min_n' => 3, 'emolynx.population_floor' => 3,
    'emolynx.n_eff' => 3, 'emolynx.min_pairs' => 3, 'emolynx.dominance_max_share' => 0.4,
]));

function dashOrgWithData(): Org
{
    $org = Org::create(['legal_name' => 'EHPAD Demo', 'licensed_seats' => 20]);
    $st = Structure::create(['org_id' => $org->id, 'display_name' => 'Site A']);

    for ($i = 0; $i < 4; $i++) {
        $acc = Account::forceCreate(['pseudonym' => 'U', 'org_id' => $org->id, 'structure_id' => $st->id, 'status' => 'active', 'last_active_on' => '2025-06-15']);
        $s = Session::forceCreate(['account_id' => $acc->id, 'audio_type' => 'hypnose', 'questionnaire_version' => 1, 'occurred_on' => '2025-06-15', 'time_bucket' => 'soir']);
        SessionState::create(['session_id' => $s->id, 'emotion_id' => 'stresse', 'intensity_before' => 7, 'intensity_after' => 3]);
    }

    (new AggregationService)->recompute('month', Carbon::parse('2025-06-01'));

    return $org;
}

function dashAdmin(Org $org): OrgAdmin
{
    return OrgAdmin::forceCreate([
        'org_id' => $org->id, 'email' => 'd@x.fr', 'name' => 'Dir',
        'role' => 'owner', 'status' => 'active', 'password' => Hash::make('password123'),
    ]);
}

it('reads aggregates through the restricted dashboard query layer', function () {
    $org = dashOrgWithData();
    $q = new DashboardQuery;
    $period = $q->latestPeriod();

    expect($period)->not->toBeNull();
    expect($q->adoptionOrg($org->id, $period->id)->value_rounded)->toBe(5); // 4 arrondi base-5
    $eff = $q->effectivenessOverall($org->id, $period->id);
    expect((bool) $eff->suppressed)->toBeFalse()
        ->and((float) $eff->delta)->toBe(4.0)         // requête brute → decimal renvoyé en '4.00'
        ->and((int) $eff->pct_better)->toBe(100);
    expect($q->states($org->id, $period->id)->pluck('bucket')->all())->toContain('stresse');
});

it('renders the anonymous org report', function () {
    $org = dashOrgWithData();

    actingAs(dashAdmin($org), 'org_admin')->get('/report')
        ->assertOk()
        ->assertSee('agrégé et anonyme')
        ->assertSee('Site A')
        ->assertSee('7'); // intensité moyenne avant
});

it('exports the report as CSV', function () {
    $org = dashOrgWithData();

    $res = actingAs(dashAdmin($org), 'org_admin')->get('/report.csv')->assertOk();
    expect($res->headers->get('content-type'))->toContain('text/csv');
});

it('renders the console dashboard (widgets) for an active admin', function () {
    $org = dashOrgWithData();

    actingAs(dashAdmin($org), 'org_admin')->get('/org')->assertOk();
});

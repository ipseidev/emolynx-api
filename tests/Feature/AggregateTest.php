<?php

use App\Models\Account;
use App\Models\EffectivenessFact;
use App\Models\Org;
use App\Models\Session;
use App\Models\SessionState;
use App\Models\Structure;
use App\Models\UsageFact;
use App\Services\Aggregation\AggregationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

const PERIOD_START = '2025-06-01';
const OCCURRED = '2025-06-15';

beforeEach(function () {
    // Seuils abaissés pour des fixtures tractables (la logique R1–R5 est identique).
    config([
        'emolynx.min_n' => 3, 'emolynx.population_floor' => 3,
        'emolynx.n_eff' => 3, 'emolynx.min_pairs' => 3, 'emolynx.dominance_max_share' => 0.4,
    ]);
});

function recompute(): void
{
    (new AggregationService)->recompute('month', Carbon::parse(PERIOD_START));
}

function seedSession(Account $acc, string $bucket = 'soir', ?array $state = null): void
{
    $s = Session::forceCreate([
        'account_id' => $acc->id, 'audio_type' => 'hypnose', 'questionnaire_version' => 1,
        'occurred_on' => OCCURRED, 'time_bucket' => $bucket,
    ]);
    if ($state) {
        SessionState::create([
            'session_id' => $s->id, 'emotion_id' => $state['id'],
            'intensity_before' => $state['b'], 'intensity_after' => $state['af'] ?? null,
        ]);
    }
}

function seedAccount(Org $org, ?Structure $structure, string $bucket = 'soir', ?array $state = null): Account
{
    $acc = Account::forceCreate(['pseudonym' => 'U', 'org_id' => $org->id, 'structure_id' => $structure?->id, 'status' => 'active']);
    seedSession($acc, $bucket, $state);

    return $acc;
}

it('suppresses active_accounts below min-N and publishes (rounded) above (R1)', function () {
    $small = Org::create(['legal_name' => 'Small', 'licensed_seats' => 10]);
    seedAccount($small, null);
    seedAccount($small, null); // 2 < 3

    $big = Org::create(['legal_name' => 'Big', 'licensed_seats' => 10]);
    for ($i = 0; $i < 4; $i++) {
        seedAccount($big, null);
    } // 4 >= 3

    recompute();

    $smallFact = UsageFact::where('scope_id', $small->id)->where('metric', 'active_accounts')->first();
    $bigFact = UsageFact::where('scope_id', $big->id)->where('metric', 'active_accounts')->first();

    expect($smallFact->suppressed)->toBeTrue()
        ->and($smallFact->distinct_accounts)->toBeNull()          // sous-seuil jamais stocké
        ->and($bigFact->suppressed)->toBeFalse()
        ->and($bigFact->distinct_accounts)->toBe(5)               // ARRONDI base-5 (4→5), jamais l'exact
        ->and($bigFact->value_rounded)->toBe(5);
});

it('computes the effectiveness bundle when eligible (R5)', function () {
    $org = Org::create(['legal_name' => 'O', 'licensed_seats' => 10]);
    for ($i = 0; $i < 4; $i++) {
        seedAccount($org, null, 'soir', ['id' => 'stresse', 'b' => 7, 'af' => 3]);
    }

    recompute();

    $eff = EffectivenessFact::where('scope_id', $org->id)->where('by_key', 'overall')->first();
    expect($eff->suppressed)->toBeFalse()
        ->and($eff->mean_before)->toBe(7.0)
        ->and($eff->mean_after)->toBe(3.0)
        ->and($eff->delta)->toBe(4.0)
        ->and($eff->pct_better)->toBe(100)
        ->and($eff->n_accounts)->toBe(4);
});

it('suppresses effectiveness when one account dominates (R5 dominance)', function () {
    $org = Org::create(['legal_name' => 'O', 'licensed_seats' => 10]);
    $dom = seedAccount($org, null, 'soir', ['id' => 'stresse', 'b' => 8, 'af' => 2]);
    for ($i = 0; $i < 2; $i++) {
        seedSession($dom, 'soir', ['id' => 'stresse', 'b' => 8, 'af' => 2]); // dominant : 3 paires
    }
    seedAccount($org, null, 'soir', ['id' => 'stresse', 'b' => 6, 'af' => 5]);
    seedAccount($org, null, 'soir', ['id' => 'triste', 'b' => 4, 'af' => 3]);
    // 3 comptes, 5 paires, part max 3/5 = 0.6 > 0.4

    recompute();

    $eff = EffectivenessFact::where('scope_id', $org->id)->where('by_key', 'overall')->first();
    expect($eff->suppressed)->toBeTrue()->and($eff->mean_before)->toBeNull();
});

it('merges the night bucket at structure scope (R3)', function () {
    $org = Org::create(['legal_name' => 'O', 'licensed_seats' => 10]);
    $st = Structure::create(['org_id' => $org->id, 'display_name' => 'Site']);
    for ($i = 0; $i < 3; $i++) {
        seedAccount($org, $st, 'nuit');
    }
    seedAccount($org, $st, 'soir'); // pop 4 >= floor 3

    recompute();

    $buckets = UsageFact::where('scope_level', 'structure')->where('scope_id', $st->id)
        ->where('metric', 'moment')->pluck('bucket')->all();

    expect($buckets)->toContain('soir_nuit')
        ->and($buckets)->not->toContain('nuit')
        ->and($buckets)->not->toContain('soir');
});

it('gives no fine cells to a structure below the population floor (R2)', function () {
    $org = Org::create(['legal_name' => 'O', 'licensed_seats' => 10]);
    $tiny = Structure::create(['org_id' => $org->id, 'display_name' => 'Tiny']);
    seedAccount($org, $tiny, 'soir', ['id' => 'stresse', 'b' => 5, 'af' => 4]); // 1 < floor

    recompute();

    expect(UsageFact::where('scope_id', $tiny->id)->where('metric', 'state')->count())->toBe(0)
        ->and(UsageFact::where('scope_id', $tiny->id)->where('metric', 'moment')->count())->toBe(0);
});

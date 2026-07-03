<?php

namespace App\Services\Aggregation;

use App\Models\DashboardPeriod;
use App\Models\EffectivenessFact;
use App\Models\UsageFact;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Calcul des agrégats anonymes (§7, modèle R1–R5). S'exécute avec le rôle APP (accès légitime au brut) ;
 * écrit uniquement des faits agrégés, lus ensuite via le rôle dashboard restreint.
 * R1 min-N sur individus distincts · R2 plancher de population de scope · R3 « nuit » protégée ·
 * R5 efficacité honnête (contributeurs, paires, dominance). Un compte sous-seuil n'est JAMAIS stocké.
 */
class AggregationService
{
    private int $minN;

    private int $popFloor;

    private int $nEff;

    private int $minPairs;

    private float $dominanceMax;

    public function __construct()
    {
        $this->minN = (int) config('emolynx.min_n', 5);
        $this->popFloor = (int) config('emolynx.population_floor', 10);
        $this->nEff = (int) config('emolynx.n_eff', 10);
        $this->minPairs = (int) config('emolynx.min_pairs', 30);
        $this->dominanceMax = (float) config('emolynx.dominance_max_share', 0.4);
    }

    public function recompute(string $cadence, Carbon $start): DashboardPeriod
    {
        $start = $start->copy()->startOfDay();
        $end = $cadence === 'quarter'
            ? $start->copy()->addMonthsNoOverflow(3)->subDay()
            : $start->copy()->endOfMonth();

        $period = DashboardPeriod::updateOrCreate(
            ['cadence' => $cadence, 'period_start' => $start->toDateString()],
            ['period_end' => $end->toDateString(), 'computed_at' => now()],
        );

        UsageFact::where('period_id', $period->id)->delete();
        EffectivenessFact::where('period_id', $period->id)->delete();

        [$s, $e] = [$start->toDateString(), $end->toDateString()];
        $structurePop = $this->activeCounts('structure_id', $s, $e); // R2 : population par structure

        $this->computeUsage($period, $s, $e, $structurePop);
        $this->computeEffectiveness($period, $s, $e, $structurePop);

        return $period;
    }

    /** Comptes actifs distincts groupés par org_id | structure_id. */
    private function activeCounts(string $col, string $start, string $end): array
    {
        return DB::table('sessions_journal as s')
            ->join('accounts as a', 'a.id', '=', 's.account_id')
            ->whereBetween('s.occurred_on', [$start, $end])
            ->whereNotNull("a.{$col}")
            ->groupBy("a.{$col}")
            ->selectRaw("a.{$col} as scope, COUNT(DISTINCT s.account_id) as n")
            ->pluck('n', 'scope')
            ->map(fn ($v) => (int) $v)
            ->all();
    }

    private function computeUsage(DashboardPeriod $period, string $s, string $e, array $structurePop): void
    {
        $orgPop = $this->activeCounts('org_id', $s, $e);

        foreach ($orgPop as $org => $n) {
            $this->writeUsage($period, 'org', $org, 'active_accounts', '', $n);
        }
        foreach ($structurePop as $st => $n) {
            $this->writeUsage($period, 'structure', $st, 'active_accounts', '', $n);
        }

        // Cellules FINES (état / moment) : plancher de population R2 à TOUS les scopes, org compris
        // (un petit org ne doit pas non plus exposer de cellules fines).
        $this->writeDistribution($period, 'state', $this->emotionCounts('org_id', $s, $e), 'org', $orgPop);
        $this->writeDistribution($period, 'state', $this->emotionCounts('structure_id', $s, $e), 'structure', $structurePop);

        // Répartition par moment ; au scope structure, soir+nuit fusionnés (R3).
        $this->writeDistribution($period, 'moment', $this->momentCounts('org_id', $s, $e, merge: false), 'org', $orgPop);
        $this->writeDistribution($period, 'moment', $this->momentCounts('structure_id', $s, $e, merge: true), 'structure', $structurePop);
    }

    private function emotionCounts(string $col, string $s, string $e): Collection
    {
        return DB::table('session_states as st')
            ->join('sessions_journal as sj', 'sj.id', '=', 'st.session_id')
            ->join('accounts as a', 'a.id', '=', 'sj.account_id')
            ->whereBetween('sj.occurred_on', [$s, $e])
            ->whereNotNull("a.{$col}")
            ->groupBy("a.{$col}", 'st.emotion_id')
            ->selectRaw("a.{$col} as scope, st.emotion_id as bucket, COUNT(DISTINCT sj.account_id) as n")
            ->get();
    }

    private function momentCounts(string $col, string $s, string $e, bool $merge): Collection
    {
        $bucketExpr = $merge
            ? "CASE WHEN sj.time_bucket IN ('soir','nuit') THEN 'soir_nuit' ELSE sj.time_bucket END"
            : 'sj.time_bucket';

        return DB::table('sessions_journal as sj')
            ->join('accounts as a', 'a.id', '=', 'sj.account_id')
            ->whereBetween('sj.occurred_on', [$s, $e])
            ->whereNotNull("a.{$col}")
            ->groupByRaw("a.{$col}, {$bucketExpr}")
            ->selectRaw("a.{$col} as scope, {$bucketExpr} as bucket, COUNT(DISTINCT sj.account_id) as n")
            ->get();
    }

    /** @param  bool  $aboveFloor  au scope structure : ne publier que si la structure franchit le plancher R2. */
    private function writeDistribution(DashboardPeriod $period, string $metric, Collection $rows, string $level, array $popMap): void
    {
        foreach ($rows as $r) {
            if (($popMap[$r->scope] ?? 0) < $this->popFloor) {
                continue; // R2 : scope sous le plancher de population → aucune cellule fine
            }
            $this->writeUsage($period, $level, $r->scope, $metric, (string) $r->bucket, (int) $r->n);
        }
    }

    private function writeUsage(DashboardPeriod $period, string $level, string $scopeId, string $metric, string $bucket, int $distinct): void
    {
        $suppressed = $distinct < $this->minN; // R1
        $rounded = (int) (round($distinct / 5) * 5); // base-5 : aucun compte EXACT n'est stocké/lisible
        UsageFact::create([
            'period_id' => $period->id,
            'scope_level' => $level,
            'scope_id' => $scopeId,
            'metric' => $metric,
            'bucket' => $bucket,
            'distinct_accounts' => $suppressed ? null : $rounded, // arrondi (pas l'exact) → pas de differencing exact
            'value_rounded' => $suppressed ? null : $rounded,
            'suppressed' => $suppressed,
        ]);
    }

    private function computeEffectiveness(DashboardPeriod $period, string $s, string $e, array $structurePop): void
    {
        foreach (['org_id' => 'org', 'structure_id' => 'structure'] as $col => $level) {
            $paired = DB::table('session_states as st')
                ->join('sessions_journal as sj', 'sj.id', '=', 'st.session_id')
                ->join('accounts as a', 'a.id', '=', 'sj.account_id')
                ->whereBetween('sj.occurred_on', [$s, $e])
                ->whereNotNull('st.intensity_after')
                ->whereNotNull("a.{$col}")
                ->selectRaw("a.{$col} as scope, sj.account_id as acc, st.emotion_id as emotion, st.intensity_before as b, st.intensity_after as af")
                ->get();

            $totalObs = DB::table('session_states as st')
                ->join('sessions_journal as sj', 'sj.id', '=', 'st.session_id')
                ->join('accounts as a', 'a.id', '=', 'sj.account_id')
                ->whereBetween('sj.occurred_on', [$s, $e])
                ->whereNotNull("a.{$col}")
                ->groupBy("a.{$col}")
                ->selectRaw("a.{$col} as scope, COUNT(*) as n")
                ->pluck('n', 'scope');

            foreach ($paired->groupBy('scope') as $scope => $rows) {
                $this->writeEffectiveness($period, $level, (string) $scope, 'overall', '', $rows, (int) ($totalObs[$scope] ?? 0));
            }

            // Par émotion : seulement au niveau org (trop fin ailleurs en V1).
            if ($level === 'org') {
                foreach ($paired->groupBy('scope') as $scope => $rows) {
                    foreach ($rows->groupBy('emotion') as $emotion => $emoRows) {
                        // coverage = null : un dénominateur scope-large n'a pas de sens par émotion (évite un chiffre faux).
                        $this->writeEffectiveness($period, 'org', (string) $scope, 'emotion', (string) $emotion, $emoRows, null);
                    }
                }
            }
        }
    }

    private function writeEffectiveness(DashboardPeriod $period, string $level, string $scopeId, string $byKey, string $bucket, Collection $rows, ?int $totalObs): void
    {
        $nObs = $rows->count();
        $nAccounts = $rows->pluck('acc')->unique()->count();
        $maxShare = $nObs > 0 ? $rows->groupBy('acc')->map->count()->max() / $nObs : 1.0;

        // R5 : assez de contributeurs distincts, assez de paires, pas de compte dominant.
        $eligible = $nAccounts >= $this->nEff && $nObs >= $this->minPairs && $maxShare <= $this->dominanceMax;

        if (! $eligible) {
            EffectivenessFact::create([
                'period_id' => $period->id, 'scope_level' => $level, 'scope_id' => $scopeId,
                'by_key' => $byKey, 'bucket' => $bucket, 'suppressed' => true,
            ]); // stats + compteurs restent NULL → aucun compte sous-seuil lisible
            return;
        }

        $meanBefore = round($rows->avg('b'), 2);
        $meanAfter = round($rows->avg('af'), 2);
        $better = $rows->filter(fn ($r) => $r->b > $r->af)->count();
        $same = $rows->filter(fn ($r) => $r->b == $r->af)->count();

        // 3 classes exhaustives (avant NOT NULL, après filtré NOT NULL) → la 3e est dérivée pour totaliser 100.
        $pctBetter = (int) round($better / $nObs * 100);
        $pctSame = (int) round($same / $nObs * 100);

        EffectivenessFact::create([
            'period_id' => $period->id, 'scope_level' => $level, 'scope_id' => $scopeId,
            'by_key' => $byKey, 'bucket' => $bucket,
            'mean_before' => $meanBefore,
            'mean_after' => $meanAfter,
            'delta' => round($meanBefore - $meanAfter, 2),
            'pct_better' => $pctBetter,
            'pct_same' => $pctSame,
            'pct_worse' => 100 - $pctBetter - $pctSame,
            'n_obs' => $nObs,
            'n_accounts' => $nAccounts,
            'coverage' => ($totalObs !== null && $totalObs > 0) ? (int) round($nObs / $totalObs * 100) : null,
            'max_account_share' => round($maxShare, 3),
            'suppressed' => false,
        ]);
    }
}

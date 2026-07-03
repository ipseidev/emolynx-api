<?php

namespace App\Services\Dashboard;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Couche de lecture du dashboard. TOUT passe par la connexion `pgsql_dashboard` (rôle restreint) :
 * le code du dashboard est PHYSIQUEMENT incapable de lire accounts/sessions (G4 au niveau DB).
 * Ne lit que des tables de faits déjà anonymisées (R1–R5) + les tables de référence org.
 */
class DashboardQuery
{
    private function conn(): string
    {
        return (string) config('emolynx.dashboard_connection', 'pgsql_dashboard');
    }

    public function latestPeriod(string $cadence = 'month'): ?object
    {
        return DB::connection($this->conn())->table('dashboard_periods')
            ->where('cadence', $cadence)
            ->orderByDesc('period_start')
            ->first();
    }

    public function seatUsage(string $orgId): ?object
    {
        return DB::connection($this->conn())->table('org_seat_usage')->where('org_id', $orgId)->first();
    }

    public function adoptionOrg(string $orgId, string $periodId): ?object
    {
        return DB::connection($this->conn())->table('usage_facts')
            ->where('period_id', $periodId)->where('scope_level', 'org')->where('scope_id', $orgId)
            ->where('metric', 'active_accounts')->first();
    }

    public function adoptionBySite(string $orgId, string $periodId): Collection
    {
        return DB::connection($this->conn())->table('usage_facts as u')
            ->join('structures as s', 's.id', '=', 'u.scope_id')
            ->where('u.period_id', $periodId)->where('u.scope_level', 'structure')->where('u.metric', 'active_accounts')
            ->where('s.org_id', $orgId)
            ->orderBy('s.display_name')
            ->get(['s.display_name as site', 'u.value_rounded', 'u.suppressed']);
    }

    public function effectivenessOverall(string $orgId, string $periodId): ?object
    {
        return DB::connection($this->conn())->table('effectiveness_facts')
            ->where('period_id', $periodId)->where('scope_level', 'org')->where('scope_id', $orgId)
            ->where('by_key', 'overall')->where('bucket', '')->first();
    }

    /** Distribution des états déclarés (cellules publiées uniquement). */
    public function states(string $orgId, string $periodId): Collection
    {
        return DB::connection($this->conn())->table('usage_facts')
            ->where('period_id', $periodId)->where('scope_level', 'org')->where('scope_id', $orgId)
            ->where('metric', 'state')->where('suppressed', false)
            ->orderByDesc('value_rounded')
            ->get(['bucket', 'value_rounded']);
    }

    public function moments(string $orgId, string $periodId): Collection
    {
        return DB::connection($this->conn())->table('usage_facts')
            ->where('period_id', $periodId)->where('scope_level', 'org')->where('scope_id', $orgId)
            ->where('metric', 'moment')->where('suppressed', false)
            ->get(['bucket', 'value_rounded']);
    }
}

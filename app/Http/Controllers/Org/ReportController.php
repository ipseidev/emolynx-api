<?php

namespace App\Http\Controllers\Org;

use App\Http\Controllers\Controller;
use App\Services\Dashboard\DashboardQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Rapport org agrégé & anonyme (RPS / QVCT / DUERP), lu via la couche restreinte (DashboardQuery).
 * HTML imprimable + export CSV — le levier de vente/CSE, jamais une donnée individuelle.
 */
class ReportController extends Controller
{
    public function __construct(private DashboardQuery $q) {}

    public function html(Request $request): View
    {
        [$orgId, $period] = $this->context();

        return view('org.report', [
            'orgName' => Auth::guard('org_admin')->user()->org?->legal_name,
            'period' => $period,
            'adoption' => $period ? $this->q->adoptionOrg($orgId, $period->id) : null,
            'sites' => $period ? $this->q->adoptionBySite($orgId, $period->id) : collect(),
            'effectiveness' => $period ? $this->q->effectivenessOverall($orgId, $period->id) : null,
            'states' => $period ? $this->q->states($orgId, $period->id) : collect(),
        ]);
    }

    public function csv(Request $request): StreamedResponse
    {
        [$orgId, $period] = $this->context();

        $rows = [['metrique', 'dimension', 'valeur']];
        if ($period) {
            $a = $this->q->adoptionOrg($orgId, $period->id);
            $rows[] = ['personnes_actives', '', ($a && ! $a->suppressed) ? $a->value_rounded : 'insuffisant'];

            $eff = $this->q->effectivenessOverall($orgId, $period->id);
            if ($eff && ! $eff->suppressed) {
                $rows[] = ['efficacite_intensite_avant', '', $eff->mean_before];
                $rows[] = ['efficacite_intensite_apres', '', $eff->mean_after];
                $rows[] = ['efficacite_delta', '', $eff->delta];
                $rows[] = ['pct_mieux', '', $eff->pct_better];
            }
            foreach ($this->q->states($orgId, $period->id) as $s) {
                $rows[] = ['etat_declare', $s->bucket, $s->value_rounded];
            }
        }

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            foreach ($rows as $r) {
                fputcsv($out, $r);
            }
            fclose($out);
        }, 'emolynx-rapport.csv', ['Content-Type' => 'text/csv']);
    }

    private function context(): array
    {
        return [Auth::guard('org_admin')->user()->org_id, $this->q->latestPeriod()];
    }
}

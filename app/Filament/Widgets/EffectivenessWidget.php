<?php

namespace App\Filament\Widgets;

use App\Services\Dashboard\DashboardQuery;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

/**
 * Le constat d'efficacité (§14) — cadre sobre, jamais un score : « signal ressenti, pas un critère clinique ».
 */
class EffectivenessWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    protected function getStats(): array
    {
        $q = app(DashboardQuery::class);
        $orgId = Auth::guard('org_admin')->user()->org_id;
        $period = $q->latestPeriod();
        $eff = $period ? $q->effectivenessOverall($orgId, $period->id) : null;

        if (! $eff || $eff->suppressed) {
            return [Stat::make('Efficacité ressentie', 'Trop peu de données')
                ->description('Publié seulement agrégé sur assez de personnes')];
        }

        return [
            Stat::make('Intensité ressentie', "de {$eff->mean_before} à {$eff->mean_after}")
                ->description("−{$eff->delta} en moyenne après une séance")
                ->color('primary'),
            Stat::make('Se sentent mieux', "{$eff->pct_better}%")
                ->description("{$eff->pct_same}% pareil · {$eff->pct_worse}% moins bien"),
            Stat::make('Base', "{$eff->n_accounts} personnes")
                ->description('signal ressenti immédiat, pas un critère clinique'),
        ];
    }
}

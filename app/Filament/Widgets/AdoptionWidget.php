<?php

namespace App\Filament\Widgets;

use App\Services\Dashboard\DashboardQuery;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class AdoptionWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $q = app(DashboardQuery::class);
        $orgId = Auth::guard('org_admin')->user()->org_id;
        $period = $q->latestPeriod();

        if (! $period) {
            return [Stat::make('Adoption', '—')->description('Aucune période calculée pour le moment')];
        }

        $adoption = $q->adoptionOrg($orgId, $period->id);
        $active = ($adoption && ! $adoption->suppressed) ? $adoption->value_rounded : null;
        $seat = $q->seatUsage($orgId);
        $month = Carbon::parse($period->period_start)->translatedFormat('F Y');

        return [
            Stat::make('Personnes actives', $active === null ? 'Trop peu de données' : "~{$active}")
                ->description($month)
                ->color('primary'),
            Stat::make('Forfait', (string) ($seat?->licensed_seats ?? '—'))
                ->description('plafond souple — l\'accès n\'est jamais bloqué'),
        ];
    }
}

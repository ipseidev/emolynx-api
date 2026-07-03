<?php

namespace App\Filament\Widgets;

use App\Services\Dashboard\DashboardQuery;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Distribution des états déclarés (besoins collectifs, §14) — cellules publiées uniquement (≥ N).
 * Cadré « signal des utilisateurs de l'outil », jamais « l'état de vos équipes ».
 */
class StatesChartWidget extends ChartWidget
{
    protected static ?int $sort = 3;

    public function getHeading(): ?string
    {
        return 'Ce que le collectif exprime';
    }

    protected function getData(): array
    {
        $q = app(DashboardQuery::class);
        $orgId = Auth::guard('org_admin')->user()->org_id;
        $period = $q->latestPeriod();
        $rows = $period ? $q->states($orgId, $period->id) : collect();

        return [
            'datasets' => [[
                'label' => 'Personnes (arrondi)',
                'data' => $rows->pluck('value_rounded')->all(),
                'backgroundColor' => '#5e7049',
            ]],
            'labels' => $rows->pluck('bucket')->map(fn ($b) => Str::ucfirst((string) $b))->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}

<?php

namespace App\Console\Commands;

use App\Services\Aggregation\AggregationService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class RecomputeAggregates extends Command
{
    protected $signature = 'emolynx:recompute-aggregates {--cadence=month} {--period=}';

    protected $description = 'Recalcule les agrégats anonymes (R1–R5, §7) pour une période';

    public function handle(AggregationService $service): int
    {
        $cadence = $this->option('cadence') === 'quarter' ? 'quarter' : 'month';

        $start = $this->option('period')
            ? Carbon::parse($this->option('period'))
            : ($cadence === 'quarter' ? Carbon::now()->firstOfQuarter() : Carbon::now()->startOfMonth());

        $period = $service->recompute($cadence, $start);

        $this->info("Agrégats recalculés — {$cadence} {$period->period_start->toDateString()} → {$period->period_end->toDateString()}.");

        return self::SUCCESS;
    }
}

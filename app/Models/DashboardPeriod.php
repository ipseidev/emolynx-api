<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class DashboardPeriod extends Model
{
    use HasUuids;

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['cadence', 'period_start', 'period_end', 'computed_at'];

    protected function casts(): array
    {
        return ['period_start' => 'date', 'period_end' => 'date', 'computed_at' => 'datetime'];
    }
}

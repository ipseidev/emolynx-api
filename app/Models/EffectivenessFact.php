<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EffectivenessFact extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'period_id', 'scope_level', 'scope_id', 'by_key', 'bucket',
        'mean_before', 'mean_after', 'delta', 'pct_better', 'pct_same', 'pct_worse',
        'n_obs', 'n_accounts', 'coverage', 'max_account_share', 'suppressed',
    ];

    protected function casts(): array
    {
        return [
            'mean_before' => 'float', 'mean_after' => 'float', 'delta' => 'float',
            'pct_better' => 'integer', 'pct_same' => 'integer', 'pct_worse' => 'integer',
            'n_obs' => 'integer', 'n_accounts' => 'integer', 'coverage' => 'integer',
            'max_account_share' => 'float', 'suppressed' => 'boolean',
        ];
    }
}

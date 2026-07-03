<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Org extends Model
{
    use HasUuids;

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'legal_name', 'billing_email', 'licensed_seats', 'plan',
        'active_window_days', 'declared_headcount', 'term_start', 'term_end',
    ];

    protected function casts(): array
    {
        return [
            'licensed_seats' => 'integer',
            'active_window_days' => 'integer',
            'declared_headcount' => 'integer',
            'term_start' => 'date',
            'term_end' => 'date',
        ];
    }

    public function structures(): HasMany
    {
        return $this->hasMany(Structure::class);
    }

    public function cohorts(): HasMany
    {
        return $this->hasMany(Cohort::class);
    }

    public function joinCodes(): HasMany
    {
        return $this->hasMany(JoinCode::class);
    }

    public function admins(): HasMany
    {
        return $this->hasMany(OrgAdmin::class);
    }

    public function seatUsage(): HasOne
    {
        return $this->hasOne(OrgSeatUsage::class);
    }
}

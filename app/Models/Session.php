<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Session extends Model
{
    use HasUuids;

    protected $table = 'sessions_journal'; // 'sessions' est réservé au driver de session DB de Laravel

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false; // write-once ; pas d'horodatage fin (G13) — cf. migration

    protected $fillable = [
        'account_id', 'track_id', 'audio_type', 'questionnaire_version',
        'occurred_on', 'time_bucket', 'client_idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'occurred_on' => 'date',
            'questionnaire_version' => 'integer',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function states(): HasMany
    {
        return $this->hasMany(SessionState::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(SessionAnswer::class);
    }
}

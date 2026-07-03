<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Compte utilisateur final — pseudonyme, sans PII d'identité (BACKEND_PLAN §3.1).
 * L'identité est le token (device) ; récupération via email optionnel OU code de secours.
 */
class Account extends Authenticatable
{
    use HasApiTokens, HasUuids;

    protected $keyType = 'string';

    public $incrementing = false;

    // Seul le pseudo est assignable en masse. recovery_email / org_id / structure_id / cohort_id
    // ne sont écrits que par du code contrôlé (forceFill après vérif, rattachement M5) — jamais depuis une requête.
    protected $fillable = [
        'pseudonym',
    ];

    protected $hidden = [
        'recovery_code_hash',
    ];

    protected function casts(): array
    {
        return [
            'recovery_email_verified_at' => 'datetime',
            'last_active_on' => 'date',
        ];
    }

    public function recoveryChallenges(): HasMany
    {
        return $this->hasMany(RecoveryChallenge::class);
    }

    public function org(): BelongsTo
    {
        return $this->belongsTo(Org::class);
    }

    public function structure(): BelongsTo
    {
        return $this->belongsTo(Structure::class);
    }

    public function cohort(): BelongsTo
    {
        return $this->belongsTo(Cohort::class);
    }

    /**
     * Rattache le compte à l'org/structure/cohorte d'un code de join RÉSOLVABLE (§3.8).
     * Code vide/inconnu/expiré/révoqué → aucun rattachement, retourne false (soft, jamais bloquant).
     */
    public function attachByCode(?string $code): bool
    {
        if (blank($code)) {
            return false;
        }

        $jc = JoinCode::resolvable()->where('code', strtoupper($code))->first();
        if (! $jc) {
            return false;
        }

        $this->forceFill([
            'org_id' => $jc->org_id,
            'structure_id' => $jc->structure_id,
            'cohort_id' => $jc->cohort_id,
        ]);

        return true;
    }

    /** Marque une activité du jour (comptabilité des sièges, §3.8) — jour seulement, jamais d'horodatage fin (G13). */
    public function touchActivity(): void
    {
        $today = now()->toDateString();
        if ($this->last_active_on?->toDateString() !== $today) {
            $this->forceFill(['last_active_on' => $today])->saveQuietly();
        }
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JoinCode extends Model
{
    use HasUuids;

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['org_id', 'structure_id', 'cohort_id', 'code', 'label', 'status', 'expires_at'];

    protected function casts(): array
    {
        return ['expires_at' => 'date'];
    }

    /** Alphabet sans caractères ambigus (pas de O/0/I/1) — 6 car., cohérent PROJECT_SPEC A3. */
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public static function generateUniqueCode(): string
    {
        do {
            $code = '';
            for ($i = 0; $i < 6; $i++) {
                $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
        } while (self::where('code', $code)->exists());

        return $code;
    }

    /** Résolvable = actif ET (pas d'expiration OU pas encore expiré). Le rattachement est refusé sinon. */
    public function scopeResolvable(Builder $q): Builder
    {
        return $q->where('status', 'active')
            ->where(fn (Builder $w) => $w->whereNull('expires_at')->orWhere('expires_at', '>=', now()->toDateString()));
    }

    public function org(): BelongsTo
    {
        return $this->belongsTo(Org::class);
    }
}

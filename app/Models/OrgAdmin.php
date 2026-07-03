<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * L'acheteur B2B identifiable — auth email + mot de passe (session Filament, panel séparé).
 * Distinct des Account (utilisateurs anonymes). N'accède JAMAIS aux tables individuelles (rôle DB dédié).
 */
class OrgAdmin extends Authenticatable implements FilamentUser
{
    use HasUuids, Notifiable;

    /** Seuls les admins ACTIFS (invitation acceptée) entrent dans la console. */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->status === 'active';
    }

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['org_id', 'email', 'name', 'role', 'status'];

    protected $hidden = ['password', 'remember_token', 'invite_token_hash'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'invite_expires_at' => 'datetime',
        ];
    }

    public function org(): BelongsTo
    {
        return $this->belongsTo(Org::class);
    }
}

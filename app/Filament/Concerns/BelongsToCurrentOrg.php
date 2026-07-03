<?php

namespace App\Filament\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Scoping org : une ressource de la console ne voit QUE les lignes de l'org de l'admin connecté.
 * Combiné à l'absence totale de ressource sur accounts/sessions, ça tient l'invariant « jamais l'individu » (G4).
 */
trait BelongsToCurrentOrg
{
    public static function currentOrgId(): string
    {
        return Auth::guard('org_admin')->user()->org_id;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('org_id', static::currentOrgId());
    }
}

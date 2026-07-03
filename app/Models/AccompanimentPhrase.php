<?php

namespace App\Models;

use App\Support\RedList;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class AccompanimentPhrase extends Model
{
    use HasUuids;

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['register', 'text', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    protected static function booted(): void
    {
        // Red-list à l'écriture (§10, G8) : aucune phrase servie ne contient de vocabulaire proscrit
        // ni d'impératif culpabilisant.
        static::saving(function (AccompanimentPhrase $phrase) {
            RedList::assertClean($phrase->text);
        });
    }
}

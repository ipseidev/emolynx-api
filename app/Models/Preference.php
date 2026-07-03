<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Preference extends Model
{
    protected $primaryKey = 'account_id';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'account_id',
        'binaural_enabled',
        'binaural_volume',
        'notif_programme',
        'notif_resume',
        'notif_messages',
    ];

    protected function casts(): array
    {
        return [
            'binaural_enabled' => 'boolean',
            'binaural_volume' => 'integer',
            'notif_programme' => 'boolean',
            'notif_resume' => 'boolean',
            'notif_messages' => 'boolean',
        ];
    }
}

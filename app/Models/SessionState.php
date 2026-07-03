<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SessionState extends Model
{
    public $timestamps = false;

    protected $fillable = ['session_id', 'emotion_id', 'intensity_before', 'intensity_after'];

    protected function casts(): array
    {
        return [
            'intensity_before' => 'integer',
            'intensity_after' => 'integer',
        ];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SessionAnswer extends Model
{
    public $timestamps = false;

    protected $fillable = ['session_id', 'phase', 'step_key', 'option_key'];
}

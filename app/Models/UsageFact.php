<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UsageFact extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'period_id', 'scope_level', 'scope_id', 'metric', 'bucket',
        'distinct_accounts', 'value_rounded', 'suppressed',
    ];

    protected function casts(): array
    {
        return ['distinct_accounts' => 'integer', 'value_rounded' => 'integer', 'suppressed' => 'boolean'];
    }
}

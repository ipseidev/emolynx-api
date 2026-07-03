<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrgSeatUsage extends Model
{
    protected $table = 'org_seat_usage';

    protected $primaryKey = 'org_id';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['org_id', 'as_of', 'seats_used', 'licensed_seats'];

    protected function casts(): array
    {
        return [
            'as_of' => 'date',
            'seats_used' => 'integer',
            'licensed_seats' => 'integer',
        ];
    }

    public function org(): BelongsTo
    {
        return $this->belongsTo(Org::class);
    }
}

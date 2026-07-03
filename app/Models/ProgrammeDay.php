<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgrammeDay extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['day_index' => 'integer'];
    }

    public function track(): BelongsTo
    {
        return $this->belongsTo(AudioTrack::class, 'track_id');
    }
}

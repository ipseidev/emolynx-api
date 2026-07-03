<?php

namespace App\Models;

use App\Support\RedList;
use Illuminate\Database\Eloquent\Model;

class AudioTrack extends Model
{
    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'theme' => 'array',
            'resource' => 'array',
            'moments' => 'array',
            'voice_source' => 'array',
            'binaural_source' => 'array',
            'downloadable' => 'boolean',
            'active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Red-list appliquée À L'ÉCRITURE sur les copys visibles (§10 ; G8).
        static::saving(function (AudioTrack $track) {
            foreach (['title', 'description', 'format', 'posture', 'duration_label'] as $field) {
                if (filled($track->{$field})) {
                    RedList::assertClean($track->{$field});
                }
            }
        });
    }
}

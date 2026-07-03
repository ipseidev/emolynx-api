<?php

namespace App\Models;

use App\Support\RedList;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Programme extends Model
{
    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function days(): HasMany
    {
        return $this->hasMany(ProgrammeDay::class)->orderBy('day_index');
    }

    protected static function booted(): void
    {
        static::saving(function (Programme $programme) {
            foreach (['title', 'description'] as $field) {
                if (filled($programme->{$field})) {
                    RedList::assertClean($programme->{$field});
                }
            }
        });
    }
}

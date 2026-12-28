<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScoringWeightSet extends Model
{
    protected $fillable = ['weights', 'created_by'];

    protected function casts(): array
    {
        return ['weights' => 'array'];
    }

    /** The newest saved set, or null while the client has not decided the weights. */
    public static function active(): ?self
    {
        return static::query()->latest('id')->first();
    }
}

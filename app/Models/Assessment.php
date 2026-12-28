<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assessment extends Model
{
    use HasUlids;

    protected $fillable = [
        'founder_id', 'stage', 'version', 'status', 'on_hold', 'weight_set_id',
        'dimension_scores', 'overall_score', 'band', 'calculated_at',
    ];

    protected function casts(): array
    {
        return ['on_hold' => 'boolean', 'dimension_scores' => 'array', 'calculated_at' => 'datetime'];
    }

    public function overrides(): HasMany
    {
        return $this->hasMany(AssessmentOverride::class);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(AssessmentRating::class);
    }
}

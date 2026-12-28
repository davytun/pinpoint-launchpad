<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentRating extends Model
{
    use HasUlids;

    protected $fillable = ['assessment_id', 'matter_key', 'source', 'dimension', 'market', 'label', 'rating', 'original_rating', 'overridden_at', 'points', 'not_applicable'];

    protected function casts(): array
    {
        return ['not_applicable' => 'boolean', 'overridden_at' => 'datetime'];
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }
}

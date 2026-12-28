<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assessment extends Model
{
    use HasUlids;

    protected $fillable = [
        'founder_id', 'stage', 'version', 'status', 'on_hold', 'hold_state', 'hold_round', 'cleared_keys', 'hold_resolved_at', 'weight_set_id',
        'dimension_scores', 'overall_score', 'band', 'calculated_at',
    ];

    protected function casts(): array
    {
        return ['on_hold' => 'boolean', 'dimension_scores' => 'array', 'cleared_keys' => 'array', 'hold_resolved_at' => 'datetime', 'calculated_at' => 'datetime'];
    }

    public function holdDecisions(): HasMany
    {
        return $this->hasMany(AssessmentHoldDecision::class);
    }

    /** True when any red flag raised for this founder was marked restricted by the firm (fraud, sanctions, AML). */
    public function hasRestrictedFlag(): bool
    {
        return PartnerRedFlag::query()
            ->whereIn('partner_work_order_id', PartnerWorkOrder::where('founder_id', $this->founder_id)->select('id'))
            ->where('is_restricted', true)
            ->exists();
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

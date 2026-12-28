<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentHoldDecision extends Model
{
    use HasUlids;

    public const PROCEED = 'proceed';

    public const ASK_FOUNDER = 'ask_founder';

    public const CLOSE = 'close_engagement';

    protected $fillable = ['assessment_id', 'round', 'decision', 'reason', 'decided_by'];

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}

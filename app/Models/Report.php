<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Report extends Model
{
    use HasUlids;

    public const DRAFT = 'draft';

    public const FOUNDER_REVIEW = 'founder_review';

    public const FINAL = 'final';

    public const SUPERSEDED = 'superseded';

    /** Statuses where a report is still being worked on or reviewed. */
    public const OPEN_STATUSES = [self::DRAFT, self::FOUNDER_REVIEW];

    protected $fillable = [
        'founder_id', 'assessment_id', 'report_number', 'version', 'status', 'weight_set_id',
        'review_opens_at', 'review_closes_at', 'finalised_at', 'created_by',
    ];

    protected function casts(): array
    {
        return ['review_opens_at' => 'datetime', 'review_closes_at' => 'datetime', 'finalised_at' => 'datetime'];
    }

    public function founder(): BelongsTo
    {
        return $this->belongsTo(Founder::class);
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function sections(): HasMany
    {
        return $this->hasMany(ReportSection::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(ReportEvent::class);
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN_STATUSES, true);
    }
}

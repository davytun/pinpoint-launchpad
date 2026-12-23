<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class DiagnosticSession extends Model
{
    protected $fillable = [
        'email',
        'name',
        'role',
        'company_name',
        'country',
        'sector',
        'growth_stage',
        'describe_you',
        'looking_to_raise',
        'answers',
        'score',
        'score_band',
        'pillar_scores',
        'cooldown_until',
        'completed_at',
        'ip_address',
        'validity_status',
        'validity_note',
        'validated_at',
        'validated_by',
        'contacted_at',
        'contacted_by',
    ];

    protected $casts = [
        'answers' => 'array',
        'pillar_scores' => 'array',
        'cooldown_until' => 'datetime',
        'completed_at' => 'datetime',
        'validated_at' => 'datetime',
        'contacted_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (DiagnosticSession $session): void {
            if (! is_string($session->resume_token) || $session->resume_token === '') {
                $session->resume_token = Str::random(64);
            }
        });
    }

    public function continueUrl(string $to = 'result'): string
    {
        return URL::temporarySignedRoute('diagnostic.continue', now()->addDays(60), [
            'diagnosticSession' => $this->getKey(),
            'to' => $to,
        ]);
    }

    public function scopeByEmail(Builder $query, string $email): Builder
    {
        return $query->where('email', $email);
    }

    public function isOnCooldown(): bool
    {
        return $this->cooldown_until !== null && $this->cooldown_until->isFuture();
    }

    public function daysRemainingOnCooldown(): int
    {
        if (! $this->isOnCooldown()) {
            return 0;
        }

        return (int) now()->diffInDays($this->cooldown_until, absolute: true);
    }

    public function getScoreBandLabel(): string
    {
        return match ($this->score_band) {
            'low' => 'Not Ready',
            'mid_low' => 'Early Stage',
            'mid_high' => 'Getting Closer',
            'high' => 'Investor Ready',
            default => 'Unknown',
        };
    }

    public function validatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function contactedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'contacted_by');
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class, 'diagnostic_session_id');
    }

    public function founder(): HasOne
    {
        return $this->hasOne(Founder::class, 'diagnostic_session_id');
    }

    public function qualifiesForAssessment(): bool
    {
        return in_array($this->score_band, ['mid_high', 'high'], true);
    }

    public function primaryGap(): string
    {
        $scores = $this->pillar_scores;
        asort($scores);

        return ucfirst((string) array_key_first($scores));
    }

    public function topTwoPillars(): string
    {
        $scores = $this->pillar_scores;
        arsort($scores);
        $top = array_slice(array_keys($scores), 0, 2);

        return implode(' and ', array_map('ucfirst', $top));
    }
}

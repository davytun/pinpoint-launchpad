<?php

namespace App\Models;

use App\Support\TurnaroundClock;
use Database\Factories\PartnerWorkOrderFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * An instruction from Pinpoint to a partner law firm to review the legal matters of one paid assessment.
 */
class PartnerWorkOrder extends Model
{
    /** @use HasFactory<PartnerWorkOrderFactory> */
    use HasFactory, HasUlids;

    /** Issued to a related-party firm; hidden from the firm until released. */
    public const STATUS_HELD = 'held';

    public const STATUS_ISSUED = 'issued';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_DECLINED = 'declined';

    public const STATUS_CANCELLED = 'cancelled';

    /** Hours guide per stage (per market at stage 3). */
    public const HOURS_GUIDE = [1 => 3, 2 => 5, 3 => 8];

    protected $fillable = [
        'reference',
        'partner_firm_id',
        'founder_id',
        'stage',
        'scope',
        'jurisdictions',
        'fee_amount',
        'currency',
        'target_turnaround_days',
        'status',
        'issued_by',
        'issued_at',
        'released_at',
        'founder_notified_at',
        'release_after',
        'founder_response',
        'founder_responded_at',
        'founder_response_note',
        'released_via',
        'responded_by',
        'responded_at',
        'accepted_at',
        'findings_accepted_at',
        'findings_submitted_at',
        'findings_submitted_by',
        'findings_return_note',
        'clock_review_seconds',
        'invoice_status',
        'invoice_reference',
        'invoice_updated_at',
        'conflict_confirmed_at',
        'decline_reason',
        'cancelled_by',
        'cancelled_at',
        'cancel_reason',
    ];

    protected function casts(): array
    {
        return [
            'stage' => 'integer',
            'jurisdictions' => 'array',
            'fee_amount' => 'integer',
            'target_turnaround_days' => 'integer',
            'issued_at' => 'datetime',
            'released_at' => 'datetime',
            'founder_notified_at' => 'datetime',
            'release_after' => 'datetime',
            'founder_responded_at' => 'datetime',
            'responded_at' => 'datetime',
            'accepted_at' => 'datetime',
            'findings_accepted_at' => 'datetime',
            'findings_submitted_at' => 'datetime',
            'invoice_updated_at' => 'datetime',
            'conflict_confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (PartnerWorkOrder $order) {
            $order->reference ??= self::nextReference();
        });
    }

    public static function nextReference(): string
    {
        $year = now()->year;
        $next = (int) static::query()->where('reference', 'like', "WO-{$year}-%")->count() + 1;

        while (static::query()->where('reference', $reference = sprintf('WO-%d-%04d', $year, $next))->exists()) {
            $next++;
        }

        return $reference;
    }

    public function firm(): BelongsTo
    {
        return $this->belongsTo(PartnerFirm::class, 'partner_firm_id');
    }

    public function founder(): BelongsTo
    {
        return $this->belongsTo(Founder::class);
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function responder(): BelongsTo
    {
        return $this->belongsTo(PartnerUser::class, 'responded_by');
    }

    /**
     * Orders a firm may see at all: held (related-party) orders stay hidden until released.
     *
     * @param  Builder<PartnerWorkOrder>  $query
     */
    public function scopeVisibleToFirm(Builder $query, PartnerFirm $firm): void
    {
        $query->where('partner_firm_id', $firm->getKey())->where('status', '!=', self::STATUS_HELD);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(PartnerWorkOrderDocument::class);
    }

    public const INVOICE_STATUSES = [
        'not_received' => 'Not received yet',
        'received' => 'Received',
        'approved' => 'Approved for payment',
        'paid' => 'Paid',
    ];

    public function clarifications(): HasMany
    {
        return $this->hasMany(PartnerClarification::class);
    }

    /** Whether the firm can still write to Pinpoint: before and during the review, never once closed. */
    public function threadOpen(): bool
    {
        return in_array($this->status, [self::STATUS_ISSUED, self::STATUS_ACCEPTED], true);
    }

    /**
     * What the firm and admin see about the findings memo.
     *
     * @return array{state: string, at: string|null}
     */
    public function memoStatus(): array
    {
        return match (true) {
            $this->findings_accepted_at !== null => ['state' => 'accepted', 'at' => $this->findings_accepted_at->toIso8601String()],
            $this->findings_submitted_at !== null => ['state' => 'under_review', 'at' => $this->findings_submitted_at->toIso8601String()],
            $this->findings_return_note !== null => ['state' => 'returned', 'at' => null],
            default => ['state' => 'not_submitted', 'at' => null],
        };
    }

    public function findings(): HasMany
    {
        return $this->hasMany(PartnerFinding::class);
    }

    public function redFlags(): HasMany
    {
        return $this->hasMany(PartnerRedFlag::class);
    }

    /** The firm may draft and sign findings only on an accepted order that is neither submitted nor already accepted by Pinpoint. */
    public function findingsEditable(): bool
    {
        return $this->status === self::STATUS_ACCEPTED
            && $this->findings_submitted_at === null
            && $this->findings_accepted_at === null;
    }

    /** in_progress | submitted | accepted, for the admin list. */
    public function reviewState(): string
    {
        return match (true) {
            $this->findings_accepted_at !== null => 'accepted',
            $this->findings_submitted_at !== null => 'submitted',
            default => 'in_progress',
        };
    }

    /** Days a firm keeps document access after Pinpoint accepts its findings. */
    public const ACCESS_DAYS_AFTER_FINDINGS = 30;

    /**
     * When document access ends, or null if it has no end yet (the findings are not accepted).
     * Computed at read time: nothing has to run on a schedule for access to lapse.
     */
    public function accessEndsAt(): ?Carbon
    {
        return $this->findings_accepted_at?->copy()->addDays(self::ACCESS_DAYS_AFTER_FINDINGS);
    }

    /** Documents are open only on an accepted order, never after cancellation, and not past the 30-day window. */
    public function grantsDocumentAccess(): bool
    {
        if ($this->status !== self::STATUS_ACCEPTED) {
            return false;
        }

        $ends = $this->accessEndsAt();

        return $ends === null || $ends->isFuture();
    }

    public function isAwaitingResponse(): bool
    {
        return $this->status === self::STATUS_ISSUED;
    }

    public function isOpen(): bool
    {
        return in_array($this->status, [self::STATUS_HELD, self::STATUS_ISSUED, self::STATUS_ACCEPTED], true);
    }

    public function stageLabel(): string
    {
        return match ($this->stage) {
            1 => 'Stage 1 · Concept / Pre-Seed',
            2 => 'Stage 2 · Seed / Early Traction',
            default => 'Stage 3 · Seed+ / Growth',
        };
    }

    public static function stageForTier(?string $tier): int
    {
        return match ($tier) {
            'growth' => 2,
            'institutional' => 3,
            default => 1,
        };
    }

    /**
     * Fields a firm may see. An allowlist: never add founder contact, scores, profile or report data.
     *
     * @return array<string, mixed>
     */
    public function toFirmArray(): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'client' => $this->founder?->company_name ?? 'Client',
            'stage' => $this->stage,
            'stage_label' => $this->stageLabel(),
            'scope' => $this->scope,
            'jurisdictions' => $this->jurisdictions ?? [],
            'fee_amount' => $this->fee_amount,
            'currency' => $this->currency,
            'target_turnaround_days' => $this->target_turnaround_days,
            'hours_guide' => self::HOURS_GUIDE[$this->stage] ?? null,
            'status' => $this->status,
            'issued_at' => $this->issued_at?->toIso8601String(),
            'responded_at' => $this->responded_at?->toIso8601String(),
            'accepted_at' => $this->accepted_at?->toIso8601String(),
            'responded_by' => $this->responder?->name,
            'conflict_confirmed_at' => $this->conflict_confirmed_at?->toIso8601String(),
            'decline_reason' => $this->decline_reason,
            'clock' => TurnaroundClock::for($this),
        ];
    }
}

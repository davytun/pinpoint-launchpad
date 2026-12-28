<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One message in the thread between a partner firm and Pinpoint. Founders never take part:
 * Pinpoint relays to them by hand, outside this system.
 */
class PartnerClarification extends Model
{
    use HasUlids;

    public const AUTHOR_PARTNER = 'partner';

    public const AUTHOR_STAFF = 'staff';

    protected $fillable = [
        'partner_work_order_id',
        'author_type',
        'partner_user_id',
        'staff_id',
        'body',
        'is_information_request',
        'resolved_at',
        'resolved_by',
    ];

    protected function casts(): array
    {
        return [
            'is_information_request' => 'boolean',
            'resolved_at' => 'datetime',
        ];
    }

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(PartnerWorkOrder::class, 'partner_work_order_id');
    }

    public function partnerUser(): BelongsTo
    {
        return $this->belongsTo(PartnerUser::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    public function isOpenRequest(): bool
    {
        return $this->is_information_request && $this->resolved_at === null;
    }

    /**
     * Shape for the thread UI. The firm never sees which Pinpoint staff member wrote a reply.
     *
     * @return array<string, mixed>
     */
    public function toThreadArray(bool $forStaff): array
    {
        $fromFirm = $this->author_type === self::AUTHOR_PARTNER;

        return [
            'id' => $this->id,
            'from' => $fromFirm ? 'firm' : 'pinpoint',
            'author' => $fromFirm ? ($this->partnerUser?->name ?? 'Firm user') : ($forStaff ? ($this->staff?->name ?? 'Pinpoint') : 'Pinpoint'),
            'body' => $this->body,
            'at' => $this->created_at->toIso8601String(),
            'is_information_request' => $this->is_information_request,
            'resolved_at' => $this->resolved_at?->toIso8601String(),
        ];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnerRedFlag extends Model
{
    use HasUlids;

    public const STATUS_OPEN = 'open';

    public const STATUS_RESOLVED = 'resolved';

    protected $fillable = [
        'partner_work_order_id',
        'partner_finding_id',
        'matter_key',
        'raised_by',
        'raised_at',
        'summary',
        'is_restricted',
        'alert_delivered',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'raised_at' => 'datetime',
            'is_restricted' => 'boolean',
            'alert_delivered' => 'boolean',
        ];
    }

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(PartnerWorkOrder::class, 'partner_work_order_id');
    }

    public function raiser(): BelongsTo
    {
        return $this->belongsTo(PartnerUser::class, 'raised_by');
    }
}

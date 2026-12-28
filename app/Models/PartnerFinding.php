<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnerFinding extends Model
{
    use HasUlids;

    protected $fillable = [
        'partner_work_order_id',
        'matter_key',
        'rating',
        'finding',
        'evidence',
        'drafted_by',
        'signed_off_by',
        'signed_off_at',
    ];

    protected function casts(): array
    {
        return ['signed_off_at' => 'datetime'];
    }

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(PartnerWorkOrder::class, 'partner_work_order_id');
    }

    public function drafter(): BelongsTo
    {
        return $this->belongsTo(PartnerUser::class, 'drafted_by');
    }

    public function signer(): BelongsTo
    {
        return $this->belongsTo(PartnerUser::class, 'signed_off_by');
    }

    public function isSignedOff(): bool
    {
        return $this->signed_off_at !== null;
    }
}

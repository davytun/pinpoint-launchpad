<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A founder document attached to a Work Order. Only attached documents are ever visible to the firm.
 */
class PartnerWorkOrderDocument extends Model
{
    use HasUlids;

    public const PREFLIGHT_OK = 'ok';

    public const PREFLIGHT_NEEDS_COPY = 'needs_copy';

    protected $fillable = [
        'partner_work_order_id',
        'founder_document_id',
        'firm_copy_path',
        'page_count',
        'preflight_status',
        'preflight_error',
        'attached_by',
    ];

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(PartnerWorkOrder::class, 'partner_work_order_id');
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(FounderDocument::class, 'founder_document_id');
    }

    public function isViewable(): bool
    {
        return $this->preflight_status === self::PREFLIGHT_OK;
    }
}

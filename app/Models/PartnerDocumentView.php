<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class PartnerDocumentView extends Model
{
    use HasUlids;

    /** Append-only: only a viewed_at timestamp. */
    public $timestamps = false;

    protected $fillable = [
        'partner_user_id',
        'partner_firm_id',
        'partner_work_order_id',
        'founder_document_id',
        'user_name',
        'firm_name',
        'reference',
        'client_name',
        'document_name',
        'ip_address',
        'user_agent',
        'viewed_at',
    ];

    protected function casts(): array
    {
        return ['viewed_at' => 'datetime'];
    }
}

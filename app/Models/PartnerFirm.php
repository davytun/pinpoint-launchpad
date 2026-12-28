<?php

namespace App\Models;

use Database\Factories\PartnerFirmFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PartnerFirm extends Model
{
    /** @use HasFactory<PartnerFirmFactory> */
    use HasFactory, HasUlids;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_SUSPENDED = 'suspended';

    protected $fillable = [
        'name',
        'contact_email',
        'status',
        'is_related_party',
        'related_party_note',
    ];

    protected function casts(): array
    {
        return [
            'is_related_party' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(PartnerUser::class);
    }

    public function workOrders(): HasMany
    {
        return $this->hasMany(PartnerWorkOrder::class);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }
}

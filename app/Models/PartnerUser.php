<?php

namespace App\Models;

use Database\Factories\PartnerUserFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * A lawyer (or firm admin) at a partner law firm. Signs in on the separate `partner` guard.
 */
class PartnerUser extends Authenticatable
{
    /** @use HasFactory<PartnerUserFactory> */
    use HasFactory, HasUlids, Notifiable, TwoFactorAuthenticatable;

    public const ROLE_FIRM_ADMIN = 'firm_admin';

    public const ROLE_LAWYER = 'lawyer';

    protected $fillable = [
        'partner_firm_id',
        'name',
        'email',
        'password',
        'role',
        'is_supervising_lawyer',
        'must_change_password',
        'last_login_at',
        'invited_at',
        'removed_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_supervising_lawyer' => 'boolean',
            'must_change_password' => 'boolean',
            'two_factor_confirmed_at' => 'datetime',
            'last_login_at' => 'datetime',
            'invited_at' => 'datetime',
            'removed_at' => 'datetime',
        ];
    }

    public function firm(): BelongsTo
    {
        return $this->belongsTo(PartnerFirm::class, 'partner_firm_id');
    }

    public function isFirmAdmin(): bool
    {
        return $this->role === self::ROLE_FIRM_ADMIN;
    }

    public function isRemoved(): bool
    {
        return $this->removed_at !== null;
    }

    /**
     * A partner user may only sign in while they are not removed and their firm is active.
     */
    public function canSignIn(): bool
    {
        return ! $this->isRemoved() && $this->firm?->isActive() === true;
    }
}

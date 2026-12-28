<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Writes partner-firm events to the shared audit log (actor is a PartnerUser).
 * Event names are prefixed `partner.`.
 */
class PartnerAudit
{
    public static function record(Request $request, string $event, ?Model $actor, ?Model $auditable = null, array $metadata = []): void
    {
        AuditLog::query()->create([
            'event' => $event,
            'actor_type' => $actor ? $actor::class : null,
            'actor_id' => $actor?->getKey(),
            'auditable_type' => $auditable ? $auditable::class : null,
            'auditable_id' => $auditable?->getKey(),
            'metadata' => $metadata ?: null,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
        ]);
    }
}

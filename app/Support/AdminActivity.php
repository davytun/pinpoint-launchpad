<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Records and describes staff activity in the audit log.
 *
 * Staff events are prefixed `staff.` (written by LogAdminActivity and logins);
 * team management events keep their `admin.team.` / `admin.two_factor.` names.
 */
class AdminActivity
{
    public const STAFF_PREFIX = 'staff.';

    /** Event name patterns shown on the activity feed. */
    public const FEED_PATTERNS = ['staff.%', 'admin.team.%', 'admin.two_factor.%'];

    private const LABELS = [
        'staff.login' => 'Signed in',
        'staff.password.update' => 'Changed their own password',
        'staff.assessments.review' => 'Marked an assessment in review',
        'staff.assessments.scope-sent' => 'Sent scope and fee for an assessment',
        'staff.assessments.email' => 'Emailed an assessment applicant',
        'staff.assessments.payment-received' => 'Confirmed payment for an assessment',
        'staff.assessments.resend-agreement' => 'Re-sent an agreement',
        'staff.pia-requests.contacted' => 'Marked a payment request as contacted',
        'staff.pia-requests.tier' => 'Changed a payment request tier',
        'staff.pia-requests.payment-received' => 'Confirmed an offline payment',
        'staff.pia-requests.resend-agreement' => 'Re-sent an agreement',
        'staff.settings.update' => 'Updated platform settings',
        'staff.self-scans.validity' => 'Changed a self-scan validity',
        'staff.self-scans.contacted' => 'Toggled a self-scan as contacted',
        'staff.self-scans.email' => 'Emailed a self-scan founder',
        'staff.founders.assign' => 'Assigned an analyst to a founder',
        'staff.founders.audit-status' => 'Changed a founder audit status',
        'admin.team.created' => 'Added a team member',
        'admin.team.updated' => 'Updated a team member',
        'admin.team.deleted' => 'Removed a team member',
        'admin.team.invite_resent' => 'Re-sent a team invitation',
        'admin.two_factor.reset' => 'Reset a member\'s two-factor authentication',
    ];

    public static function record(Request $request, string $event, ?Model $subject = null, array $metadata = []): void
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return;
        }

        if ($subject) {
            $metadata['subject'] = self::subjectLabel($subject);
        }

        AuditLog::create([
            'event' => $event,
            'actor_type' => User::class,
            'actor_id' => (string) $user->getKey(),
            'auditable_type' => $subject ? $subject::class : null,
            'auditable_id' => $subject ? (string) $subject->getKey() : null,
            'metadata' => $metadata ?: null,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
    }

    public static function label(string $event): string
    {
        if (isset(self::LABELS[$event])) {
            return self::LABELS[$event];
        }

        $parts = explode('.', Str::after($event, self::STAFF_PREFIX));
        $action = array_pop($parts);
        $area = $parts ? Str::headline(implode(' ', $parts)) : '';

        return trim(Str::headline($action).($area ? " · {$area}" : ''));
    }

    /** Coarse area used for the feed filter, e.g. "assessments". */
    public static function area(string $event): string
    {
        if (str_starts_with($event, 'admin.team.') || str_starts_with($event, 'admin.two_factor.')) {
            return 'team';
        }

        $rest = Str::after($event, self::STAFF_PREFIX);

        return $rest === 'login' ? 'login' : (explode('.', $rest)[0] ?: 'other');
    }

    private static function subjectLabel(Model $model): string
    {
        $name = $model->company_name ?? $model->full_name ?? $model->name ?? $model->email ?? $model->title ?? null;

        return Str::limit(trim(class_basename($model).' '.($name ?: '#'.$model->getKey())), 120);
    }
}

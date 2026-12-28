<?php

namespace App\Support;

use App\Models\PartnerWorkOrder;
use Illuminate\Support\Carbon;

/**
 * The firm's turnaround clock, in calendar days, computed at read time (nothing runs on a schedule).
 *
 * Starts when the firm accepts the order. Time does not count while an information request is open,
 * nor while Pinpoint reviews findings that it then returns. It stops when the findings are submitted.
 */
class TurnaroundClock
{
    public const DUE_SOON_DAYS = 2;

    /**
     * @return array{state: string, target_days: int, days_remaining: int, elapsed_days: float, paused_days: float, due_at: string|null}|null
     */
    public static function for(PartnerWorkOrder $order, ?Carbon $now = null): ?array
    {
        if ($order->status !== PartnerWorkOrder::STATUS_ACCEPTED || $order->accepted_at === null) {
            return null;
        }

        $now ??= now();
        $start = $order->accepted_at;
        $stopped = $order->findings_submitted_at !== null;
        $end = $stopped ? $order->findings_submitted_at : $now;

        $intervals = [];
        $paused = false;

        foreach ($order->clarifications()->where('is_information_request', true)->get() as $request) {
            $from = $request->created_at->greaterThan($start) ? $request->created_at : $start;
            $to = $request->resolved_at ?? $end;
            if ($request->resolved_at === null && ! $stopped) {
                $paused = true;
            }
            if ($to->greaterThan($end)) {
                $to = $end;
            }
            if ($to->greaterThan($from)) {
                $intervals[] = [$from->getTimestamp(), $to->getTimestamp()];
            }
        }

        $pausedSeconds = self::unionSeconds($intervals) + (int) $order->clock_review_seconds;
        $elapsedSeconds = max(0, $end->getTimestamp() - $start->getTimestamp() - $pausedSeconds);

        $target = (int) $order->target_turnaround_days;
        $remaining = $target - ($elapsedSeconds / 86400);
        $daysRemaining = $remaining >= 0 ? (int) ceil($remaining) : (int) floor($remaining);

        $state = match (true) {
            $stopped => 'submitted',
            $paused => 'paused',
            $remaining < 0 => 'overdue',
            $remaining <= self::DUE_SOON_DAYS => 'due_soon',
            default => 'on_track',
        };

        return [
            'state' => $state,
            'target_days' => $target,
            'days_remaining' => $daysRemaining,
            'elapsed_days' => round($elapsedSeconds / 86400, 1),
            'paused_days' => round($pausedSeconds / 86400, 1),
            'due_at' => ($stopped || $paused) ? null : $now->copy()->addSeconds((int) round($remaining * 86400))->toIso8601String(),
        ];
    }

    /**
     * Total seconds covered by possibly overlapping intervals.
     *
     * @param  list<array{0: int, 1: int}>  $intervals
     */
    private static function unionSeconds(array $intervals): int
    {
        usort($intervals, fn ($a, $b) => $a[0] <=> $b[0]);

        $total = 0;
        $currentStart = null;
        $currentEnd = null;

        foreach ($intervals as [$from, $to]) {
            if ($currentEnd === null || $from > $currentEnd) {
                if ($currentEnd !== null) {
                    $total += $currentEnd - $currentStart;
                }
                $currentStart = $from;
                $currentEnd = $to;
            } else {
                $currentEnd = max($currentEnd, $to);
            }
        }

        return $currentEnd === null ? 0 : $total + ($currentEnd - $currentStart);
    }
}

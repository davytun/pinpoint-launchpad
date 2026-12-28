<?php

namespace App\Services;

use App\Models\Assessment;
use App\Models\AssessmentHoldDecision;
use App\Models\PartnerRedFlag;
use App\Models\PartnerWorkOrder;
use App\Models\User;
use App\Notifications\AssessmentHoldResolvedNotification;
use Illuminate\Support\Facades\Notification;

/**
 * Report hold on red flags. A red flag holds the assessment until two different superadmins (the COO and the CCO)
 * each record the same decision: proceed, ask the founder, or close the engagement. Ratings keep their points (a red flag stays 0).
 */
class AssessmentHoldService
{
    public const ACTIVE_STATES = ['on_hold', 'awaiting_founder'];

    /**
     * Every red flag currently attached to the assessment: red-flag ratings ('r:id') and open flags raised by the firm ('f:id').
     *
     * @return list<string>
     */
    public function flagKeys(Assessment $assessment): array
    {
        $ratings = $assessment->ratings()->where('rating', 'red_flag')->where('not_applicable', false)->pluck('id')->map(fn ($id) => "r:$id");
        $flags = PartnerRedFlag::query()
            ->whereIn('partner_work_order_id', PartnerWorkOrder::where('founder_id', $assessment->founder_id)->select('id'))
            ->where('status', PartnerRedFlag::STATUS_OPEN)->pluck('id')->map(fn ($id) => "f:$id");

        return $ratings->merge($flags)->values()->all();
    }

    /** Works out the hold state from the flags now present and the ones already decided. Called on every recalculation. */
    public function sync(Assessment $assessment): void
    {
        if ($assessment->hold_state === 'closed') {
            return;
        }

        $keys = $this->flagKeys($assessment);
        $new = array_diff($keys, $assessment->cleared_keys ?? []);

        if ($new !== []) {
            // A new flag after an earlier decision starts a fresh round.
            if (! in_array($assessment->hold_state, self::ACTIVE_STATES, true)) {
                $assessment->hold_round = $assessment->hold_state === 'cleared' ? $assessment->hold_round + 1 : $assessment->hold_round;
                $assessment->hold_state = 'on_hold';
            }
        } elseif (! in_array($assessment->hold_state, self::ACTIVE_STATES, true)) {
            // A decided hold stays "cleared" even once its flags are resolved, so the decision is not forgotten.
            $assessment->hold_state = $keys === [] && $assessment->hold_state !== 'cleared' ? 'none' : 'cleared';
        }

        $assessment->on_hold = in_array($assessment->hold_state, self::ACTIVE_STATES, true);
        $assessment->save();
    }

    /**
     * Records one superadmin's decision. Returns the resolution when this decision completed a round, otherwise null.
     *
     * @throws \DomainException with a message safe to show
     */
    public function record(Assessment $assessment, User $user, string $decision, string $reason): ?string
    {
        if (! in_array($assessment->hold_state, self::ACTIVE_STATES, true)) {
            throw new \DomainException('This assessment is not on hold.');
        }

        $round = $assessment->hold_round;

        if (AssessmentHoldDecision::where(['assessment_id' => $assessment->getKey(), 'round' => $round, 'decided_by' => $user->getKey()])->exists()) {
            throw new \DomainException('You have already recorded a decision for this round. A different superadmin must record the next one.');
        }

        AssessmentHoldDecision::create([
            'assessment_id' => $assessment->getKey(), 'round' => $round, 'decision' => $decision, 'reason' => $reason, 'decided_by' => $user->getKey(),
        ]);

        // Resolved when two different superadmins have recorded the same decision this round.
        $agreed = AssessmentHoldDecision::where(['assessment_id' => $assessment->getKey(), 'round' => $round, 'decision' => $decision])->count() >= 2;

        if (! $agreed) {
            return null;
        }

        $changes = match ($decision) {
            AssessmentHoldDecision::ASK_FOUNDER => ['hold_state' => 'awaiting_founder', 'hold_round' => $round + 1, 'on_hold' => true],
            AssessmentHoldDecision::PROCEED => ['hold_state' => 'cleared', 'on_hold' => false, 'cleared_keys' => json_encode($this->flagKeys($assessment))],
            AssessmentHoldDecision::CLOSE => ['hold_state' => 'closed', 'on_hold' => false, 'cleared_keys' => json_encode($this->flagKeys($assessment))],
        };

        // One statement claims the resolution: if the other superadmin's request got here first, this one does nothing,
        // so the flags are resolved and the notification is sent once.
        $claimed = Assessment::whereKey($assessment->getKey())->where('hold_round', $round)->whereIn('hold_state', self::ACTIVE_STATES)
            ->update($changes + ['hold_resolved_at' => now()]);

        if ($claimed === 0) {
            return null;
        }

        $assessment->refresh();

        if ($decision !== AssessmentHoldDecision::ASK_FOUNDER) {
            $this->resolveOpenFlags($assessment);
        }

        Notification::send(User::where('role', 'superadmin')->get(), new AssessmentHoldResolvedNotification($assessment, $decision));

        return $decision;
    }

    private function resolveOpenFlags(Assessment $assessment): void
    {
        PartnerRedFlag::whereIn('partner_work_order_id', PartnerWorkOrder::where('founder_id', $assessment->founder_id)->select('id'))
            ->where('status', PartnerRedFlag::STATUS_OPEN)->update(['status' => PartnerRedFlag::STATUS_RESOLVED]);
    }
}

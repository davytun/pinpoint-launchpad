<?php

namespace App\Services;

use App\Models\Founder;
use App\Models\PartnerWorkOrder;
use App\Models\Report;
use App\Models\ReportEvent;

/**
 * Creating a report, and the gates a report must pass before drafting can start.
 */
class ReportService
{
    public function __construct(private readonly AssessmentService $assessments, private readonly ReportBuilder $builder) {}

    /**
     * Reasons a report cannot be drafted yet, in plain words. Empty means it can start.
     *
     * @return list<string>
     */
    public function blockers(Founder $founder): array
    {
        $blockers = [];
        $assessment = $this->assessments->forFounder($founder);

        if (Report::where('founder_id', $founder->getKey())->whereIn('status', Report::OPEN_STATUSES)->exists()) {
            return ['A report for this founder is already open.'];
        }

        if ($assessment->ratings()->doesntExist()) {
            $blockers[] = 'Nothing has been rated yet.';
        }

        // Every Work Order still in play must have its findings accepted, and at least one must exist (legal review is mandatory).
        $orders = PartnerWorkOrder::where('founder_id', $founder->getKey())
            ->whereIn('status', [PartnerWorkOrder::STATUS_HELD, PartnerWorkOrder::STATUS_ISSUED, PartnerWorkOrder::STATUS_ACCEPTED])->get();

        if ($orders->isEmpty()) {
            $blockers[] = 'There is no legal review yet: no Work Order has been accepted by a firm.';
        }

        foreach ($orders->whereNull('findings_accepted_at') as $order) {
            $blockers[] = "Work Order {$order->reference}: findings are not accepted yet.";
        }

        if (in_array($assessment->hold_state, AssessmentHoldService::ACTIVE_STATES, true) || $assessment->hold_state === 'closed') {
            $blockers[] = $assessment->hold_state === 'closed' ? 'The engagement was closed after a red flag.' : 'The assessment is on hold after a red flag.';
        }

        if ($assessment->weight_set_id === null) {
            $blockers[] = 'The dimension weights have not been saved (Scoring weights).';
        }

        return $blockers;
    }

    /**
     * @throws \DomainException when a gate blocks drafting, with the reasons in the message
     */
    public function create(Founder $founder, int $createdBy): Report
    {
        $blockers = $this->blockers($founder);

        if ($blockers !== []) {
            throw new \DomainException(implode(' ', $blockers));
        }

        $assessment = $this->assessments->forFounder($founder);

        $report = Report::create([
            'founder_id' => $founder->getKey(),
            'assessment_id' => $assessment->getKey(),
            'report_number' => $this->nextNumber(),
            'version' => 1,
            'status' => Report::DRAFT,
            'weight_set_id' => $assessment->weight_set_id,
            'created_by' => $createdBy,
        ]);

        $this->builder->build($report);
        $this->record($report, 'report.created', 'staff', (string) $createdBy, ['assessment_id' => $assessment->getKey()]);

        return $report;
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function record(Report $report, string $event, ?string $actorType = null, ?string $actorId = null, array $metadata = []): ReportEvent
    {
        return ReportEvent::create(['report_id' => $report->getKey(), 'event' => $event, 'actor_type' => $actorType, 'actor_id' => $actorId, 'metadata' => $metadata]);
    }

    /** PP-YYYY-NNNN, one counter per year. A collision (two at once) is retried against the unique index. */
    private function nextNumber(): string
    {
        $prefix = 'PP-'.now()->year.'-';

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $last = Report::where('report_number', 'like', $prefix.'%')->max('report_number');
            $number = $prefix.str_pad((string) ($last ? ((int) substr($last, -4)) + 1 : 1), 4, '0', STR_PAD_LEFT);

            if (! Report::where('report_number', $number)->exists()) {
                return $number;
            }
        }

        throw new \RuntimeException('Could not allocate a report number.');
    }
}

<?php

namespace App\Services;

use App\Models\Founder;
use App\Models\ReportCorrection;
use App\Models\User;
use App\Notifications\ReportNotification;
use App\Support\AnalystMatters;
use App\Support\BusinessDays;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Notification;
use App\Models\PartnerWorkOrder;
use App\Models\Report;
use App\Models\ReportEvent;

/**
 * Creating a report, and the gates a report must pass before drafting can start.
 */
class ReportService
{
    public const REVIEW_BUSINESS_DAYS = 5;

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

        // An unrated area would drop out of the average and quietly shift the agreed weights.
        $rated = $assessment->ratings()->where('source', 'commercial')->pluck('matter_key');
        $missing = collect(AnalystMatters::forStage($assessment->stage))->filter(AnalystMatters::isArea(...))->whereNotIn('key', $rated)->pluck('name');

        if ($missing->isNotEmpty()) {
            $blockers[] = 'The analyst has not rated: '.$missing->implode(', ').'.';
        }

        // Every Work Order still in play must have its findings accepted, and at least one must exist (legal review is mandatory).
        $orders = PartnerWorkOrder::where('founder_id', $founder->getKey())
            ->whereIn('status', [PartnerWorkOrder::STATUS_ISSUED, PartnerWorkOrder::STATUS_ACCEPTED])->get();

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

        $report = $this->createWithNumber([
            'founder_id' => $founder->getKey(),
            'assessment_id' => $assessment->getKey(),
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

    /**
     * Sends the draft to the founder and opens the 5 business day review window. The content is then frozen.
     *
     * @throws \DomainException
     */
    public function send(Report $report, int $by): Report
    {
        if ($report->status !== Report::DRAFT) {
            throw new \DomainException('Only a draft can be sent to the founder.');
        }

        $issues = $this->builder->issues($report);

        if ($issues !== []) {
            throw new \DomainException(implode(' ', $issues));
        }

        $this->builder->build($report->loadMissing('assessment', 'founder')); // freeze the latest scores into the draft
        $report->update([
            'status' => Report::FOUNDER_REVIEW,
            'review_opens_at' => now(),
            'review_closes_at' => BusinessDays::add(now(), self::REVIEW_BUSINESS_DAYS),
        ]);
        $this->record($report, 'report.sent_to_founder', 'staff', (string) $by, ['closes' => $report->review_closes_at->toDateString()]);
        $this->notifyFounder($report, 'sent_to_founder');

        return $report;
    }

    /** Founder raises a factual correction during the window. */
    public function addCorrection(Report $report, Founder $founder, string $body): ReportCorrection
    {
        if ($report->status !== Report::FOUNDER_REVIEW || $report->review_closes_at?->endOfDay()->isPast()) {
            throw new \DomainException('The review window for this report has closed.');
        }

        $correction = ReportCorrection::create(['report_id' => $report->getKey(), 'founder_id' => $founder->getKey(), 'body' => $body]);
        $this->record($report, 'report.correction_raised', 'founder', (string) $founder->getKey());

        try {
            Notification::send(User::where('role', 'superadmin')->get(), new ReportNotification($report, 'correction_raised'));
        } catch (\Throwable $e) {
            report($e);
        }

        return $correction;
    }

    public function answerCorrection(ReportCorrection $correction, User $by, bool $accept, ?string $note): void
    {
        $claimed = ReportCorrection::whereKey($correction->getKey())->where('status', 'open')->update([
            'status' => $accept ? 'accepted' : 'declined', 'response' => $note, 'responded_by' => $by->getKey(), 'responded_at' => now(),
        ]);

        if ($claimed === 0) {
            throw new \DomainException('This correction has already been answered.');
        }

        $this->record(Report::findOrFail($correction->report_id), $accept ? 'report.correction_accepted' : 'report.correction_declined', 'staff', (string) $by->getKey());
    }

    /**
     * Makes the report Final. Needs every correction answered. Atomic, so a second call does nothing.
     */
    public function finalise(Report $report, string $actorType, ?string $actorId = null): bool
    {
        if (ReportCorrection::where('report_id', $report->getKey())->where('status', 'open')->exists()) {
            return false;
        }

        $done = Report::whereKey($report->getKey())->where('status', Report::FOUNDER_REVIEW)->update(['status' => Report::FINAL, 'finalised_at' => now()]);

        if ($done === 0) {
            return false;
        }

        $report->refresh();
        $this->builder->markFinal($report);
        $this->record($report, 'report.finalised', $actorType, $actorId);
        $this->notifyFounder($report, 'finalised');
        $this->publishScores($report);

        return true;
    }

    /** Finalises every report whose window has closed and has no open corrections. Run hourly. */
    public function closeDueWindows(): int
    {
        $closed = 0;

        // The window runs to the end of its last day.
        $due = Report::where('status', Report::FOUNDER_REVIEW)->whereNotNull('review_closes_at')->get()->filter(fn (Report $r) => $r->review_closes_at->endOfDay()->isPast());

        foreach ($due as $report) {
            $closed += $this->finalise($report, 'system') ? 1 : 0;
        }

        return $closed;
    }

    /**
     * A change after the draft went out starts a new version; the old one stays and is marked superseded.
     *
     * @throws \DomainException
     */
    public function revise(Report $report, int $by): Report
    {
        if (! in_array($report->status, [Report::FOUNDER_REVIEW, Report::FINAL], true)) {
            throw new \DomainException('Only a report that has gone to the founder can be revised.');
        }

        if (Report::where('founder_id', $report->founder_id)->where('status', Report::DRAFT)->exists()) {
            throw new \DomainException('A new version is already being drafted.');
        }

        // Claim the source in one statement so a second revise, or a finalise, running at the same moment loses.
        $claimed = Report::whereKey($report->getKey())->where('status', $report->status)->update(['status' => Report::SUPERSEDED]);

        if ($claimed === 0) {
            throw new \DomainException('This report was just changed by someone else. Reload and try again.');
        }

        try {
            $next = Report::create([
                'founder_id' => $report->founder_id, 'assessment_id' => $report->assessment_id, 'report_number' => $report->report_number,
                'version' => (int) Report::where('report_number', $report->report_number)->max('version') + 1,
                'status' => Report::DRAFT, 'weight_set_id' => $report->weight_set_id, 'created_by' => $by,
            ]);
        } catch (\Throwable $e) {
            Report::whereKey($report->getKey())->update(['status' => $report->status]);

            throw $e instanceof UniqueConstraintViolationException ? new \DomainException('A new version is already being drafted.') : $e;
        }

        foreach ($report->sections as $section) {
            // Analyst text carries over; scores and ratings are rebuilt from the assessment.
            $next->sections()->create(['section_key' => $section->section_key, 'content' => ['text' => $section->content['text'] ?? []]]);
        }

        $this->builder->build($next->load('assessment', 'founder'));
        $report->status = Report::SUPERSEDED;
        $this->record($report, 'report.superseded', 'staff', (string) $by, ['by_version' => $next->version]);
        $this->record($next, 'report.revised', 'staff', (string) $by, ['from_version' => $report->version]);

        return $next;
    }

    /** Writes the final scores to the founder's profile. A failure is recorded on the report and reported, never lost silently. */
    public function publishScores(Report $report): void
    {
        try {
            $result = app(ProfileScorePublisher::class)->publish($report);
            $this->record($report, $result['published'] ? 'report.scores_published' : 'report.scores_not_published', 'system', null, $result);
        } catch (\Throwable $e) {
            report($e);
            $this->record($report, 'report.scores_failed', 'system', null, ['error' => $e->getMessage()]);
        }
    }

    private function notifyFounder(Report $report, string $kind): void
    {
        try {
            $report->loadMissing('founder')->founder?->notify(new ReportNotification($report, $kind));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Creates the first version under a fresh PP-YYYY-NNNN number (one counter per year). If two requests pick the
     * same number at once, the unique (report_number, version) index rejects the second and it tries the next number.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function createWithNumber(array $attributes): Report
    {
        $prefix = 'PP-'.now()->year.'-';

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $last = Report::where('report_number', 'like', $prefix.'%')->max('report_number');
            $number = $prefix.str_pad((string) ($last ? ((int) substr($last, -4)) + 1 : 1), 4, '0', STR_PAD_LEFT);

            try {
                return Report::create(['report_number' => $number] + $attributes);
            } catch (UniqueConstraintViolationException) {
                continue;
            }
        }

        throw new \RuntimeException('Could not allocate a report number.');
    }
}

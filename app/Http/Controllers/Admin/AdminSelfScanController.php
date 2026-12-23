<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\SelfScanFounderMail;
use App\Models\DiagnosticQuestion;
use App\Models\DiagnosticSession;
use App\Models\Payment;
use App\Models\PiaApplication;
use App\Services\ScoringService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

class AdminSelfScanController extends Controller
{
    public function index(Request $request): Response
    {
        $validity = (string) $request->query('validity', 'all');
        $contacted = (string) $request->query('contacted', 'all');
        $band = (string) $request->query('band', 'all');
        $eligibility = (string) $request->query('eligibility', 'all');
        $search = trim((string) $request->query('search', ''));

        $baseQuery = DiagnosticSession::query()->whereNotNull('completed_at');

        $totals = [
            'total' => (clone $baseQuery)->count(),
            'pending_validity' => (clone $baseQuery)->where('validity_status', 'pending')->count(),
            'valid' => (clone $baseQuery)->where('validity_status', 'valid')->count(),
            'invalid' => (clone $baseQuery)->where('validity_status', 'invalid')->count(),
            'not_contacted' => (clone $baseQuery)->whereNull('contacted_at')->count(),
            'qualified' => (clone $baseQuery)->whereIn('score_band', ['mid_high', 'high'])->count(),
            'cooldown' => (clone $baseQuery)->whereIn('score_band', ['low', 'mid_low'])->count(),
        ];

        $query = (clone $baseQuery)->with([
            'payment',
            'founder:id,diagnostic_session_id,full_name,company_name',
            'validatedBy:id,name',
            'contactedBy:id,name',
        ]);

        if (in_array($validity, ['pending', 'valid', 'invalid'], true)) {
            $query->where('validity_status', $validity);
        }

        if ($contacted === 'contacted') {
            $query->whereNotNull('contacted_at');
        } elseif ($contacted === 'not_contacted') {
            $query->whereNull('contacted_at');
        }

        if (in_array($band, ['low', 'mid_low', 'mid_high', 'high'], true)) {
            $query->where('score_band', $band);
        }

        if ($eligibility === 'qualified') {
            $query->whereIn('score_band', ['mid_high', 'high']);
        } elseif ($eligibility === 'cooldown') {
            $query->whereIn('score_band', ['low', 'mid_low']);
        }

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($q) use ($like) {
                $q->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('company_name', 'like', $like)
                    ->orWhere('sector', 'like', $like)
                    ->orWhere('country', 'like', $like);
            });
        }

        $sessions = $query->latest('completed_at')->paginate(15)->withQueryString();

        $emails = $sessions->getCollection()
            ->pluck('email')
            ->filter()
            ->map(fn ($e) => strtolower((string) $e))
            ->unique()
            ->values();

        $paidByEmail = $emails->isNotEmpty()
            ? Payment::query()
                ->where('status', 'paid')
                ->whereIn('customer_email', $emails->all())
                ->latest('paid_at')
                ->get()
                ->unique(fn (Payment $p) => strtolower((string) $p->customer_email))
                ->keyBy(fn (Payment $p) => strtolower((string) $p->customer_email))
            : collect();

        $piaByEmail = $emails->isNotEmpty()
            ? PiaApplication::query()
                ->where('source', 'diagnostic_tier_selection')
                ->whereIn('email', $emails->all())
                ->latest('id')
                ->get()
                ->unique(fn (PiaApplication $a) => strtolower((string) $a->email))
                ->keyBy(fn (PiaApplication $a) => strtolower((string) $a->email))
            : collect();

        $sessions->through(fn (DiagnosticSession $s) => $this->serializeSummary($s, $paidByEmail, $piaByEmail));

        return Inertia::render('Admin/SelfScans/Index', [
            'sessions' => $sessions,
            'totals' => $totals,
            'filters' => [
                'validity' => $validity,
                'contacted' => $contacted,
                'band' => $band,
                'eligibility' => $eligibility,
                'search' => $search,
            ],
        ]);
    }

    public function show(DiagnosticSession $diagnosticSession): Response
    {
        $diagnosticSession->load([
            'payment',
            'founder:id,diagnostic_session_id,full_name,company_name',
            'validatedBy:id,name',
            'contactedBy:id,name',
        ]);

        $emailLower = strtolower((string) $diagnosticSession->email);

        $paidPayment = $diagnosticSession->payment?->status === 'paid'
            ? $diagnosticSession->payment
            : Payment::query()
                ->where('status', 'paid')
                ->whereRaw('LOWER(customer_email) = ?', [$emailLower])
                ->latest('paid_at')
                ->first();

        $piaApplication = PiaApplication::query()
            ->where('source', 'diagnostic_tier_selection')
            ->whereRaw('LOWER(email) = ?', [$emailLower])
            ->latest('id')
            ->first();

        $paidByEmail = $paidPayment ? collect([$emailLower => $paidPayment]) : collect();
        $piaByEmail = $piaApplication ? collect([$emailLower => $piaApplication]) : collect();

        $summary = $this->serializeSummary($diagnosticSession, $paidByEmail, $piaByEmail);

        // Compute scoring breakdown + enrich answers with question text & selected option label
        $flatAnswers = [];
        $storedAnswersByQuestionId = [];
        if (is_array($diagnosticSession->answers)) {
            foreach ($diagnosticSession->answers as $ans) {
                if (isset($ans['question_id'])) {
                    $qid = (int) $ans['question_id'];
                    $flatAnswers[$qid] = $ans['answer'] ?? 'A';
                    $storedAnswersByQuestionId[$qid] = $ans;
                }
            }
        }

        $stageText = $diagnosticSession->growth_stage ?? '';
        $stage = 'seed';
        if (str_starts_with(strtolower($stageText), 'concept')) {
            $stage = 'concept';
        } elseif (str_starts_with(strtolower($stageText), 'growth')) {
            $stage = 'growth';
        }

        $scoringMeta = $flatAnswers !== []
            ? app(ScoringService::class)->calculate($flatAnswers, $stage)
            : ['hard_flags' => [], 'weakest_dimensions' => [], 'network_strands' => ['commercial' => 0, 'capital' => 0]];

        $questions = DiagnosticQuestion::query()->orderBy('order')->get();
        $answersDetail = $questions->map(function (DiagnosticQuestion $q) use ($storedAnswersByQuestionId) {
            $stored = $storedAnswersByQuestionId[$q->id] ?? null;
            if (! $stored) {
                return null;
            }

            $letter = strtoupper((string) ($stored['answer'] ?? 'A'));
            $options = is_array($q->options) ? $q->options : [];
            $matchedOption = collect($options)->first(fn ($o) => strtoupper((string) ($o['letter'] ?? '')) === $letter);
            $maxPoints = collect($options)->max('points') ?? 0;

            return [
                'question_id' => $q->id,
                'order' => $q->order,
                'pillar' => $q->pillar,
                'strand' => $q->strand,
                'question_text' => $q->question_text,
                'selected_letter' => $letter,
                'selected_label' => $matchedOption['label'] ?? $matchedOption['text'] ?? $letter,
                'points_awarded' => (int) ($stored['points_awarded'] ?? ($matchedOption['points'] ?? 0)),
                'max_points' => (int) $maxPoints,
            ];
        })->filter()->values()->all();

        return Inertia::render('Admin/SelfScans/Show', [
            'scan' => array_merge($summary, [
                'role' => $diagnosticSession->role,
                'describe_you' => $diagnosticSession->describe_you,
                'pillar_scores' => $diagnosticSession->pillar_scores ?? [],
                'hard_flags' => $scoringMeta['hard_flags'] ?? [],
                'weakest_dimensions' => $scoringMeta['weakest_dimensions'] ?? [],
                'network_strands' => $scoringMeta['network_strands'] ?? ['commercial' => 0, 'capital' => 0],
                'ip_address' => $diagnosticSession->ip_address,
                'report_url' => $diagnosticSession->continueUrl('result'),
                'answers_detail' => $answersDetail,
            ]),
        ]);
    }

    public function updateValidity(Request $request, DiagnosticSession $diagnosticSession): RedirectResponse
    {
        $validated = $request->validate([
            'validity_status' => ['required', 'in:pending,valid,invalid'],
            'validity_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $status = $validated['validity_status'];

        $diagnosticSession->update([
            'validity_status' => $status,
            'validity_note' => $validated['validity_note'] ?? null,
            'validated_at' => $status === 'pending' ? null : now(),
            'validated_by' => $status === 'pending' ? null : Auth::id(),
        ]);

        $label = match ($status) {
            'valid' => 'marked as valid',
            'invalid' => 'marked as invalid',
            default => 'reset to pending review',
        };

        return back()->with('success', "Self-Scan {$label}.");
    }

    public function toggleContacted(Request $request, DiagnosticSession $diagnosticSession): RedirectResponse
    {
        $validated = $request->validate([
            'contacted' => ['required', 'boolean'],
        ]);

        $isContacted = (bool) $validated['contacted'];

        $diagnosticSession->update([
            'contacted_at' => $isContacted ? now() : null,
            'contacted_by' => $isContacted ? Auth::id() : null,
        ]);

        return back()->with('success', $isContacted ? 'Founder marked as contacted.' : 'Contacted status cleared.');
    }

    public function sendEmail(Request $request, DiagnosticSession $diagnosticSession): RedirectResponse
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        if (! $diagnosticSession->email) {
            return back()->withErrors(['email' => 'This Self-Scan has no email address on record.']);
        }

        $senderName = Auth::user()?->name;

        Mail::to($diagnosticSession->email)->queue(
            new SelfScanFounderMail(
                $diagnosticSession,
                $validated['subject'],
                $validated['body'],
                $senderName,
            )
        );

        if ($diagnosticSession->contacted_at === null) {
            $diagnosticSession->update([
                'contacted_at' => now(),
                'contacted_by' => Auth::id(),
            ]);
        }

        return back()->with('success', "Email queued to {$diagnosticSession->email} and founder marked as contacted.");
    }

    /**
     * @param  Collection<string, Payment>  $paidByEmail
     * @param  Collection<string, PiaApplication>  $piaByEmail
     * @return array<string, mixed>
     */
    private function serializeSummary(DiagnosticSession $s, Collection $paidByEmail, Collection $piaByEmail): array
    {
        $emailLower = strtolower((string) $s->email);
        $qualifies = $s->qualifiesForAssessment();

        $paidPayment = $s->payment?->status === 'paid' ? $s->payment : $paidByEmail->get($emailLower);
        $pia = $piaByEmail->get($emailLower);

        if ($paidPayment) {
            $paymentState = 'paid';
        } elseif ($pia && in_array($pia->status, ['pending', 'contacted', 'confirmed'], true)) {
            $paymentState = $pia->status === 'confirmed' ? 'paid' : 'pia_pending';
        } else {
            $paymentState = 'unpaid';
        }

        $isOnCooldown = $s->isOnCooldown();
        $daysRemaining = $s->daysRemainingOnCooldown();

        return [
            'id' => $s->id,
            'name' => $s->name,
            'email' => $s->email,
            'company_name' => $s->company_name,
            'country' => $s->country,
            'sector' => $s->sector,
            'growth_stage' => $s->growth_stage,
            'looking_to_raise' => $s->looking_to_raise,
            'score' => $s->score !== null ? (int) $s->score : null,
            'score_band' => $s->score_band,
            'score_band_label' => $s->getScoreBandLabel(),
            'qualifies_for_assessment' => $qualifies,
            'cooldown' => [
                'is_on_cooldown' => $isOnCooldown,
                'days_remaining' => $daysRemaining,
                'cooldown_until' => $s->cooldown_until?->format('d M Y'),
                'cooldown_until_iso' => $s->cooldown_until?->toIso8601String(),
            ],
            'payment' => [
                'state' => $paymentState,
                'tier' => $paidPayment?->tier ?? $pia?->selected_tier,
                'tier_label' => ($paidPayment?->tier ?? $pia?->selected_tier)
                    ? Payment::getTierLabel((string) ($paidPayment?->tier ?? $pia?->selected_tier))
                    : null,
                'amount' => $paidPayment?->total_amount,
                'currency' => $paidPayment?->currency,
                'paid_at' => $paidPayment?->paid_at?->format('d M Y'),
                'pia_status' => $pia?->status,
            ],
            'validity_status' => $s->validity_status ?? 'pending',
            'validity_note' => $s->validity_note,
            'validated_at' => $s->validated_at?->format('d M Y, H:i'),
            'validated_by' => $s->validatedBy?->name,
            'is_contacted' => $s->contacted_at !== null,
            'contacted_at' => $s->contacted_at?->format('d M Y, H:i'),
            'contacted_by' => $s->contactedBy?->name,
            'founder_id' => $s->founder?->id,
            'completed_at' => $s->completed_at?->format('d M Y, H:i'),
            'completed_at_human' => $s->completed_at?->diffForHumans(),
            'completed_at_iso' => $s->completed_at?->toIso8601String(),
        ];
    }
}

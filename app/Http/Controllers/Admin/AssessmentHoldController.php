<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AssessmentHoldDecision;
use App\Models\Founder;
use App\Services\AssessmentHoldService;
use App\Services\AssessmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Superadmins (the COO and the CCO) decide a red-flag hold. Two different accounts must record the same decision.
 */
class AssessmentHoldController extends Controller
{
    public function __construct(private readonly AssessmentService $assessments, private readonly AssessmentHoldService $holds) {}

    public function store(Request $request, Founder $founder): RedirectResponse
    {
        abort_unless($request->user()->role === 'superadmin', 403);

        $data = $request->validate([
            'decision' => ['required', Rule::in([AssessmentHoldDecision::PROCEED, AssessmentHoldDecision::ASK_FOUNDER, AssessmentHoldDecision::CLOSE])],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        $assessment = $this->assessments->forFounder($founder);

        try {
            $resolved = $this->holds->record($assessment, $request->user(), $data['decision'], $data['reason']);
        } catch (\DomainException $e) {
            return back()->withErrors(['general' => $e->getMessage()]);
        }

        PartnerFirmController::audit($request, 'admin.assessment.hold_decision', $assessment, [
            'founder_id' => $founder->id, 'decision' => $data['decision'], 'round' => $assessment->hold_round, 'reason' => $data['reason'], 'resolved' => (bool) $resolved,
        ]);

        return back()->with('success', $resolved
            ? 'Both decisions agree. The hold has been resolved.'
            : 'Your decision is recorded. A different superadmin must record the same decision to resolve the hold.');
    }
}

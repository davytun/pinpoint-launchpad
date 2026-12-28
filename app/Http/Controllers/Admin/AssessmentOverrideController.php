<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\AssessmentOverride;
use App\Models\AssessmentRating;
use App\Models\Founder;
use App\Models\User;
use App\Notifications\AssessmentOverrideRequestedNotification;
use App\Services\AssessmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;

/**
 * Changing a rating the law firm gave is a two-person decision: one person asks with a reason, a different superadmin approves.
 * Red flags are not handled here; they have their own decision flow.
 */
class AssessmentOverrideController extends Controller
{
    public function __construct(private readonly AssessmentService $assessments) {}

    public function store(Request $request, Founder $founder): RedirectResponse
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['superadmin', 'analyst'], true) && $user->canAccessFounder($founder->id), 403);

        $data = $request->validate([
            'rating_id' => ['required', 'string'],
            'to_rating' => ['required', Rule::in(array_keys(config('legal_matters.ratings')))],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        // Only a rating on this founder's own draft assessment, from the law firm.
        $assessment = $this->assessments->forFounder($founder);
        $rating = AssessmentRating::where('assessment_id', $assessment->getKey())->where('source', 'legal')->whereKey($data['rating_id'])->firstOrFail();

        if ($assessment->status !== 'draft') {
            return back()->withErrors(['general' => 'This assessment is final and can no longer be changed.']);
        }

        if ($rating->rating === 'red_flag' || $data['to_rating'] === 'red_flag') {
            return back()->withErrors(['general' => 'Red flags are decided in the red-flag review, not changed here.']);
        }

        if ($rating->rating === $data['to_rating']) {
            return back()->withErrors(['to_rating' => 'Choose a different rating.']);
        }

        if (AssessmentOverride::where('assessment_rating_id', $rating->getKey())->where('status', 'pending')->exists()) {
            return back()->withErrors(['general' => 'A change to this rating is already waiting for approval.']);
        }

        $override = AssessmentOverride::create([
            'assessment_id' => $assessment->getKey(),
            'assessment_rating_id' => $rating->getKey(),
            'from_rating' => $rating->rating,
            'to_rating' => $data['to_rating'],
            'reason' => $data['reason'],
            'requested_by' => $user->getKey(),
        ]);

        PartnerFirmController::audit($request, 'admin.assessment.override_requested', $override, [
            'founder_id' => $founder->id, 'matter' => $rating->matter_key, 'from' => $rating->rating, 'to' => $data['to_rating'], 'reason' => $data['reason'],
        ]);

        // Every superadmin except the requester can decide.
        Notification::send(User::where('role', 'superadmin')->whereKeyNot($user->getKey())->get(), new AssessmentOverrideRequestedNotification($override, $founder->id));

        return back()->with('success', 'Change requested. A second superadmin must approve it before the score changes.');
    }

    public function approve(Request $request, AssessmentOverride $override): RedirectResponse
    {
        return $this->decide($request, $override, true);
    }

    public function reject(Request $request, AssessmentOverride $override): RedirectResponse
    {
        return $this->decide($request, $override, false);
    }

    private function decide(Request $request, AssessmentOverride $override, bool $approve): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'superadmin', 403);

        $data = $request->validate(['note' => [$approve ? 'nullable' : 'required', 'string', 'max:1000']]);

        if ($override->requested_by === $user->getKey()) {
            return back()->withErrors(['general' => 'A different superadmin must decide this request.']);
        }

        // Claim it atomically so two people deciding at once cannot both apply.
        $claimed = AssessmentOverride::whereKey($override->getKey())->where('status', 'pending')->update([
            'status' => $approve ? 'approved' : 'rejected',
            'decided_by' => $user->getKey(),
            'decided_at' => now(),
            'decision_note' => $data['note'] ?? null,
        ]);

        if ($claimed === 0) {
            return back()->withErrors(['general' => 'This request has already been decided.']);
        }

        $override->refresh();

        if ($approve) {
            $this->assessments->applyOverride($override->load('rating', 'assessment'));
        }

        PartnerFirmController::audit($request, $approve ? 'admin.assessment.override_approved' : 'admin.assessment.override_rejected', $override, [
            'from' => $override->from_rating, 'to' => $override->to_rating, 'note' => $data['note'] ?? null,
        ]);

        $founderId = Assessment::whereKey($override->assessment_id)->value('founder_id');

        return redirect()->route('admin.founders.assessment.show', $founderId)->with('success', $approve ? 'Approved. The score has been updated.' : 'Rejected. The rating is unchanged.');
    }
}

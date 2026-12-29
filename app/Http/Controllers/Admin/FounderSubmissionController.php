<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Founder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The "Complete Submission" step: a superadmin confirms the founder's documents are all in. Work Orders can only be issued
 * after it, so a firm never starts on a half-uploaded file. Reopening is allowed and logged.
 */
class FounderSubmissionController extends Controller
{
    public function store(Request $request, Founder $founder): RedirectResponse
    {
        abort_unless($request->user()->role === 'superadmin', 403);

        if ($founder->submission_completed_at === null) {
            $founder->forceFill(['submission_completed_at' => now(), 'submission_completed_by' => (string) $request->user()->getKey()])->save();
            PartnerFirmController::audit($request, 'admin.submission.completed', $founder, ['company' => $founder->company_name]);
        }

        return back()->with('success', 'Submission confirmed complete. Work Orders can now be issued for this company.');
    }

    public function destroy(Request $request, Founder $founder): RedirectResponse
    {
        abort_unless($request->user()->role === 'superadmin', 403);

        if ($founder->submission_completed_at !== null) {
            $founder->forceFill(['submission_completed_at' => null, 'submission_completed_by' => null])->save();
            PartnerFirmController::audit($request, 'admin.submission.reopened', $founder, ['company' => $founder->company_name]);
        }

        return back()->with('success', 'Submission reopened. New Work Orders are blocked until it is confirmed complete again.');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Founder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** A superadmin gives submitted assessment answers back to the founder to change. */
class FounderQuestionnaireController extends Controller
{
    public function destroy(Request $request, Founder $founder): RedirectResponse
    {
        abort_unless($request->user()->role === 'superadmin', 403);

        if ($founder->questionnaire_submitted_at !== null) {
            $founder->forceFill(['questionnaire_submitted_at' => null])->save();
            PartnerFirmController::audit($request, 'admin.questionnaire.reopened', $founder, ['company' => $founder->company_name]);
        }

        return back()->with('success', 'Questions reopened. The founder can change their answers and submit again.');
    }
}

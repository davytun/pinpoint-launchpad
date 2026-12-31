<?php

namespace App\Http\Controllers\Founder;

use App\Http\Controllers\Controller;
use App\Mail\FounderQuestionnaireSubmittedMail;
use App\Models\Founder;
use App\Services\AssessmentService;
use App\Support\AssessmentQuestionnaire;
use App\Support\FounderNextStep;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The founder's assessment questions: answer a topic at a time, come back later, submit when every question is answered.
 */
class AssessmentQuestionController extends Controller
{
    public function index(AssessmentService $assessments): Response
    {
        $founder = $this->founder();

        return Inertia::render('Founder/Questions/Index', [
            'founder' => $founder->only(['id', 'email', 'full_name', 'company_name']),
            'topics' => AssessmentQuestionnaire::forStage($assessments->stageFor($founder)),
            'answers' => (object) AssessmentQuestionnaire::answers($founder),
            'locked' => $this->locked($founder),
            'submitted_at' => AssessmentQuestionnaire::isSubmitted($founder) ? $founder->questionnaire_submitted_at->format('d M Y') : null,
            'documents_submitted' => $founder->documents_submitted_at !== null,
            'next_step' => FounderNextStep::for($founder),
        ]);
    }

    /** Autosave: the page sends only the answers that changed. */
    public function update(Request $request): JsonResponse
    {
        $founder = $this->founder();
        $answers = $request->validate([
            'answers' => ['present', 'array'],
            'answers.*' => ['nullable', 'string', 'max:5000'],
        ], ['answers.*.max' => 'Keep each answer under 5,000 characters.'])['answers'];

        if ($this->locked($founder)) {
            throw ValidationException::withMessages(['answers' => 'Your answers are locked and can no longer be changed.']);
        }

        AssessmentQuestionnaire::save($founder, $answers);

        // Only pressing Submit counts, also when questions were added after an earlier submission.
        if ($founder->questionnaire_submitted_at) {
            $founder->forceFill(['questionnaire_submitted_at' => null])->save();
        }

        return response()->json(['saved' => true]);
    }

    /** Locks the answers and tells the team. */
    public function submit(): RedirectResponse
    {
        $founder = $this->founder();

        if ($this->locked($founder)) {
            return back();
        }

        if (AssessmentQuestionnaire::remaining($founder) > 0) {
            return back()->withErrors(['answers' => 'Answer every question before submitting.']);
        }

        $founder->forceFill(['questionnaire_submitted_at' => now()])->save();

        Mail::to(config('mail.admin_address'))->queue(new FounderQuestionnaireSubmittedMail($founder->fresh()));

        return back();
    }

    private function founder(): Founder
    {
        return Auth::guard('founder')->user()->load('payment');
    }

    private function locked(Founder $founder): bool
    {
        return $founder->payment?->audit_status === 'complete' || AssessmentQuestionnaire::isSubmitted($founder);
    }
}

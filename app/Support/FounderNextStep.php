<?php

namespace App\Support;

use App\Models\Founder;
use App\Models\FounderDocument;

/**
 * What the founder has to do next: upload the documents, submit them, answer the questions, submit those.
 * Null means everything is in and the analyst has it.
 */
class FounderNextStep
{
    public const UPLOAD_DOCUMENTS = 'upload_documents';

    public const SUBMIT_DOCUMENTS = 'submit_documents';

    public const ANSWER_QUESTIONS = 'answer_questions';

    public const SUBMIT_QUESTIONS = 'submit_questions';

    public static function for(Founder $founder): ?string
    {
        $auditStatus = $founder->payment?->audit_status ?? 'pending';

        if ($auditStatus === 'complete') {
            return null;
        }

        if (! $founder->documents_submitted_at && ! $founder->submission_completed_at) {
            $missing = array_diff(FounderDocument::REQUIRED_CATEGORIES, $founder->documents()->pluck('category')->all());

            if ($missing === []) {
                return self::SUBMIT_DOCUMENTS;
            }

            // Once the review has begun the required slots are locked, so there is nothing to upload.
            if ($auditStatus !== 'in_progress') {
                return self::UPLOAD_DOCUMENTS;
            }
        }

        if (AssessmentQuestionnaire::isSubmitted($founder)) {
            return null;
        }

        return AssessmentQuestionnaire::remaining($founder) === 0 ? self::SUBMIT_QUESTIONS : self::ANSWER_QUESTIONS;
    }
}

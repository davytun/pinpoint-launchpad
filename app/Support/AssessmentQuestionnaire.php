<?php

namespace App\Support;

use App\Models\AssessmentAnswer;
use App\Models\Founder;
use App\Services\AssessmentService;

/**
 * The questions a founder answers for their assessment (config/assessment_questionnaire.php) and their answers.
 */
class AssessmentQuestionnaire
{
    /**
     * Topics asked at a stage, each question with its own key.
     *
     * @return list<array{key: string, name: string, dimension: string, questions: list<array{key: string, text: string}>}>
     */
    public static function forStage(int $stage): array
    {
        $topics = array_filter(config('assessment_questionnaire.topics'), fn (array $t) => $t['stage'] <= $stage);

        return array_values(array_map(fn (array $t) => [
            'key' => $t['key'],
            'name' => $t['name'],
            'dimension' => $t['dimension'],
            'questions' => array_map(fn (string $q, int $i) => ['key' => $t['key'].'_'.($i + 1), 'text' => $q], $t['questions'], array_keys($t['questions'])),
        ], $topics));
    }

    /** @return list<string> */
    public static function questionKeys(int $stage): array
    {
        return array_merge(...array_map(fn (array $t) => array_column($t['questions'], 'key'), self::forStage($stage)));
    }

    /** @return array<string, string> question key => answer */
    public static function answers(Founder $founder): array
    {
        return AssessmentAnswer::where('founder_id', $founder->getKey())->pluck('answer', 'question_key')->all();
    }

    /** Questions at the founder's current stage that have no answer yet. */
    public static function remaining(Founder $founder): int
    {
        return count(array_diff(self::questionKeys(app(AssessmentService::class)->stageFor($founder)), array_keys(self::answers($founder))));
    }

    /** Submitted, and still complete: a move to a higher stage adds questions, which opens it again. */
    public static function isSubmitted(Founder $founder): bool
    {
        return $founder->questionnaire_submitted_at !== null && self::remaining($founder) === 0;
    }

    /**
     * Saves answers for the founder's current questions. Unknown keys are ignored; an emptied answer is removed.
     *
     * @param  array<string, string|null>  $answers
     */
    public static function save(Founder $founder, array $answers): void
    {
        $allowed = self::questionKeys(app(AssessmentService::class)->stageFor($founder));

        foreach (array_intersect_key($answers, array_flip($allowed)) as $key => $answer) {
            $where = ['founder_id' => $founder->getKey(), 'question_key' => $key];

            if (trim((string) $answer) === '') {
                AssessmentAnswer::where($where)->delete();
            } else {
                AssessmentAnswer::updateOrCreate($where, ['answer' => trim($answer)]);
            }
        }
    }
}

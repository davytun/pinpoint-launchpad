<?php

use App\Mail\FounderQuestionnaireSubmittedMail;
use App\Models\AssessmentAnswer;
use App\Models\AuditAssignment;
use App\Models\Founder;
use App\Models\PartnerWorkOrder;
use App\Models\User;
use App\Support\AssessmentQuestionnaire;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    config(['auth.admin_two_factor_enabled' => false]);
    Mail::fake();
});

function aqFounder(int $stage = 1): Founder
{
    $founder = Founder::create(['email' => 'f'.uniqid().'@x.test', 'company_name' => 'Acme Ltd', 'full_name' => 'Ada', 'password' => 'secret-pass']);
    if ($stage > 1) {
        PartnerWorkOrder::factory()->accepted()->create(['founder_id' => $founder->getKey(), 'stage' => $stage]);
    }

    return $founder;
}

function aqAnswerAll(Founder $founder, int $stage = 1): void
{
    AssessmentQuestionnaire::save($founder, array_fill_keys(AssessmentQuestionnaire::questionKeys($stage), 'My answer'));
}

test('each stage asks the topics the client marked for it', function () {
    expect(AssessmentQuestionnaire::forStage(1))->toHaveCount(22)
        ->and(AssessmentQuestionnaire::questionKeys(1))->toHaveCount(87)
        ->and(AssessmentQuestionnaire::forStage(2))->toHaveCount(37)
        ->and(AssessmentQuestionnaire::questionKeys(2))->toHaveCount(145)
        ->and(AssessmentQuestionnaire::questionKeys(3))->toHaveCount(145)
        ->and(array_unique(AssessmentQuestionnaire::questionKeys(3)))->toHaveCount(145);
});

test('a founder saves some answers, comes back to them, and cannot submit until all are answered', function () {
    $founder = aqFounder();
    $this->actingAs($founder, 'founder');

    $this->putJson(route('founder.questions.update'), ['answers' => ['pia_a1_1' => '  First answer ', 'pia_a1_2' => 'Second', 'pia_a4_1' => 'Not my stage', 'nope' => 'x']])->assertOk();
    $this->putJson(route('founder.questions.update'), ['answers' => ['pia_a1_2' => '']])->assertOk();

    expect(AssessmentQuestionnaire::answers($founder))->toBe(['pia_a1_1' => 'First answer']);
    $this->get(route('founder.questions.index'))->assertInertia(fn ($page) => $page
        ->component('Founder/Questions/Index')->has('topics', 22)->where('answers.pia_a1_1', 'First answer')->where('locked', false));

    $this->post(route('founder.questions.submit'))->assertSessionHasErrors('answers');
    expect($founder->fresh()->questionnaire_submitted_at)->toBeNull();
    Mail::assertNothingQueued();
});

test('submitting locks the answers and emails the team', function () {
    $founder = aqFounder();
    aqAnswerAll($founder);
    $this->actingAs($founder, 'founder');

    $this->post(route('founder.questions.submit'))->assertSessionHasNoErrors();
    $this->post(route('founder.questions.submit'));
    $this->putJson(route('founder.questions.update'), ['answers' => ['pia_a1_1' => 'Changed']])->assertStatus(422);

    expect(AssessmentQuestionnaire::answers($founder)['pia_a1_1'])->toBe('My answer');
    Mail::assertQueued(FounderQuestionnaireSubmittedMail::class, 1);
    expect((new FounderQuestionnaireSubmittedMail($founder->fresh()))->render())->toContain('Acme Ltd')->toContain('/assessment');
    $this->get(route('founder.questions.index'))->assertInertia(fn ($page) => $page->where('locked', true)->whereNot('submitted_at', null));
});

test('moving to a higher stage opens the new questions, and only Submit closes them again', function () {
    $founder = aqFounder();
    aqAnswerAll($founder);
    $founder->forceFill(['questionnaire_submitted_at' => now()])->save();
    PartnerWorkOrder::factory()->accepted()->create(['founder_id' => $founder->getKey(), 'stage' => 2]);

    expect(AssessmentQuestionnaire::remaining($founder))->toBe(58);
    $new = array_diff(AssessmentQuestionnaire::questionKeys(2), AssessmentQuestionnaire::questionKeys(1));
    $this->actingAs($founder, 'founder')->putJson(route('founder.questions.update'), ['answers' => array_fill_keys($new, 'New')])->assertOk();

    expect(AssessmentQuestionnaire::remaining($founder))->toBe(0)->and($founder->fresh()->questionnaire_submitted_at)->toBeNull();
});

test('answers are private to the founder, and signed-out visitors are sent to sign in', function () {
    $other = aqFounder();
    AssessmentAnswer::create(['founder_id' => $other->getKey(), 'question_key' => 'pia_a1_1', 'answer' => 'Private words']);

    $this->get(route('founder.questions.index'))->assertRedirect(route('founder.login'));
    $this->actingAs(aqFounder(), 'founder')->get(route('founder.questions.index'))->assertOk()->assertDontSee('Private words');
});

test('the reviewer notes cover every topic and never reach the founder', function () {
    expect(array_keys(config('assessment_reviewer_notes')))->toBe(array_column(config('assessment_questionnaire.topics'), 'key'));

    $this->actingAs(aqFounder(3), 'founder')->get(route('founder.questions.index'))->assertInertia(fn ($page) => $page
        ->has('topics.0', 4)->has('topics.0.key')->has('topics.0.name')->has('topics.0.dimension')->has('topics.0.questions'))
        ->assertDontSee('DEAL-STOPPER')->assertDontSee('Product changelog or sprint history');
});

test('the assigned analyst reads the answers, and only a superadmin can reopen them', function () {
    $founder = aqFounder();
    aqAnswerAll($founder);
    $founder->forceFill(['questionnaire_submitted_at' => now()])->save();
    $analyst = User::factory()->create(['role' => 'analyst']);
    $show = route('admin.founders.assessment.show', $founder);

    $this->actingAs($analyst)->get($show)->assertForbidden();
    AuditAssignment::create(['analyst_id' => $analyst->id, 'founder_id' => $founder->id, 'assigned_by' => $analyst->id, 'assigned_at' => now()]);
    $this->actingAs($analyst->fresh())->get($show)->assertInertia(fn ($page) => $page
        ->has('matters', 13)->has('questionnaire.topics', 22)->where('questionnaire.answered', 87)->where('questionnaire.can_reopen', false)
        ->where('questionnaire.topics.0.questions.0.answer', 'My answer')->has('questionnaire.topics.0.notes.verify')
        ->whereNot('questionnaire.submitted_at', null));

    $this->delete(route('admin.founders.questionnaire.destroy', $founder))->assertForbidden();
    expect($founder->fresh()->questionnaire_submitted_at)->not->toBeNull();

    $this->actingAs(User::factory()->create(['role' => 'superadmin']))->delete(route('admin.founders.questionnaire.destroy', $founder))->assertRedirect();
    expect($founder->fresh()->questionnaire_submitted_at)->toBeNull()
        ->and(AssessmentQuestionnaire::answers($founder))->toHaveCount(87);
});

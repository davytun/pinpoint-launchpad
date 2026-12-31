<?php

use App\Mail\FounderDocumentsSubmittedMail;
use App\Models\AuditLog;
use App\Models\Founder;
use App\Models\FounderDocument;
use App\Models\User;
use App\Support\AssessmentQuestionnaire;
use Illuminate\Support\Facades\Mail;

const SUBMIT_CATEGORIES = ['pitch_deck', 'cap_table', 'financial_forecast', 'bank_statement', 'unit_economics', 'customer_contracts', 'ip_assignment', 'articles_of_incorporation'];

function submitFounder(array $categories): Founder
{
    $founder = Founder::create(['email' => 'sub@x.test', 'company_name' => 'Acme Ltd', 'full_name' => 'Ada Founder']);

    foreach ($categories as $category) {
        FounderDocument::create([
            'founder_id' => $founder->id, 'category' => $category, 'visibility' => 'private', 'original_filename' => "$category.pdf",
            'stored_filename' => "$category.pdf", 'file_path' => "founder-documents/{$founder->id}/$category.pdf",
            'file_size' => 100, 'mime_type' => 'application/pdf', 'extension' => 'pdf',
        ]);
    }

    return $founder;
}

test('a founder cannot submit until every required document is in', function () {
    Mail::fake();
    $founder = submitFounder(['pitch_deck']);

    $this->actingAs($founder, 'founder')->post(route('founder.documents.submit'))->assertSessionHasErrors('submit');

    expect($founder->fresh()->documents_submitted_at)->toBeNull();
    Mail::assertNothingQueued();
});

test('submitting locks the required slots, tells the analyst, and is safe to repeat', function () {
    Mail::fake();
    $founder = submitFounder(SUBMIT_CATEGORIES);

    $this->actingAs($founder, 'founder')->get(route('founder.documents.index'))
        ->assertInertia(fn ($page) => $page->where('can_submit', true)->where('submitted_at', null)->where('locked', false));

    $this->post(route('founder.documents.submit'))->assertRedirect();
    expect($founder->fresh()->documents_submitted_at)->not->toBeNull();
    Mail::assertQueued(FounderDocumentsSubmittedMail::class, 1);

    $this->post(route('founder.documents.submit'))->assertRedirect();
    Mail::assertQueued(FounderDocumentsSubmittedMail::class, 1);

    $this->get(route('founder.documents.index'))
        ->assertInertia(fn ($page) => $page->where('can_submit', false)->where('locked', true)->whereNot('submitted_at', null));

    // Required evidence can no longer be deleted or replaced.
    $required = FounderDocument::where('founder_id', $founder->id)->where('category', 'pitch_deck')->first();
    $this->delete(route('founder.documents.destroy', $required))->assertSessionHasErrors('file');
    expect(FounderDocument::whereKey($required->id)->exists())->toBeTrue();

    $this->postJson(route('founder.documents.store'), ['category' => 'pitch_deck', 'files' => [Illuminate\Http\UploadedFile::fake()->create('new.pdf', 10, 'application/pdf')]])->assertStatus(422);
});

test('a superadmin reopening hands the slots back and is logged; an analyst cannot', function () {
    $founder = submitFounder(SUBMIT_CATEGORIES);
    $founder->forceFill(['documents_submitted_at' => now()])->save();

    $this->actingAs(User::factory()->create(['role' => 'analyst']))->delete(route('admin.founders.submission.destroy', $founder))->assertForbidden();
    expect($founder->fresh()->documents_submitted_at)->not->toBeNull();

    $this->actingAs(User::factory()->create(['role' => 'superadmin']))->delete(route('admin.founders.submission.destroy', $founder))->assertRedirect();
    expect($founder->fresh()->documents_submitted_at)->toBeNull()
        ->and(AuditLog::where('event', 'admin.submission.reopened')->exists())->toBeTrue();

    $this->actingAs($founder->fresh(), 'founder')->get(route('founder.documents.index'))
        ->assertInertia(fn ($page) => $page->where('can_submit', true)->where('locked', false));
});

test('the founder is taken from documents to questions, and every page names the same next step', function () {
    Mail::fake();
    $founder = submitFounder(['pitch_deck']);
    $this->actingAs($founder, 'founder');
    $step = function (?string $expected) {
        foreach (['founder.dashboard', 'founder.documents.index', 'founder.questions.index'] as $name) {
            $this->get(route($name))->assertInertia(fn ($page) => $page->where('next_step', $expected));
        }
    };

    $step('upload_documents');

    foreach (array_slice(SUBMIT_CATEGORIES, 1) as $category) {
        FounderDocument::create([
            'founder_id' => $founder->id, 'category' => $category, 'visibility' => 'private', 'original_filename' => "$category.pdf",
            'stored_filename' => "$category.pdf", 'file_path' => "x/$category.pdf", 'file_size' => 100, 'mime_type' => 'application/pdf', 'extension' => 'pdf',
        ]);
    }
    $step('submit_documents');

    $this->post(route('founder.documents.submit'))->assertRedirect(route('founder.questions.index'));
    $step('answer_questions');

    AssessmentQuestionnaire::save($founder, array_fill_keys(AssessmentQuestionnaire::questionKeys(1), 'My answer'));
    $step('submit_questions');

    $this->post(route('founder.questions.submit'))->assertSessionHasNoErrors();
    $step(null);
});

test('a founder who answered the questions first stays on documents, with nothing left to do', function () {
    Mail::fake();
    $founder = submitFounder(SUBMIT_CATEGORIES);
    AssessmentQuestionnaire::save($founder, array_fill_keys(AssessmentQuestionnaire::questionKeys(1), 'My answer'));
    $founder->forceFill(['questionnaire_submitted_at' => now()])->save();

    $this->actingAs($founder, 'founder')->from(route('founder.documents.index'))
        ->post(route('founder.documents.submit'))->assertRedirect(route('founder.documents.index'));
    $this->get(route('founder.documents.index'))->assertInertia(fn ($page) => $page->where('next_step', null));
});

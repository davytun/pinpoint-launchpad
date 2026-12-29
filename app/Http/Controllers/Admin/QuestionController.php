<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DiagnosticQuestion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class QuestionController extends Controller
{
    public function index(): Response
    {
        $questions = DiagnosticQuestion::orderBy('order')->paginate(20);

        return Inertia::render('Admin/Questions/Index', [
            'questions' => $questions,
        ]);
    }

    public function edit(Request $request, DiagnosticQuestion $question): Response
    {
        return Inertia::render('Admin/Questions/Edit', [
            'question' => $question,
            'can_map_scores' => $request->user()->role === 'superadmin',
        ]);
    }

    public function update(Request $request, DiagnosticQuestion $question): RedirectResponse
    {
        $validated = $request->validate([
            'question_text' => ['required', 'string'],
            'sub_text' => ['nullable', 'string'],
            'points' => ['required', 'integer', 'min:1', 'max:20'],
            'is_active' => ['required', 'boolean'],
            'score_map' => ['nullable', 'array'],
            'score_map.*' => ['nullable', 'in:verified,minor_gap,material_gap'],
        ]);

        // Self-Scan score mapping is a superadmin decision. The diagnostic's own low/mid/high scoring is untouched.
        $map = $request->user()->role === 'superadmin' ? ($validated['score_map'] ?? null) : null;
        unset($validated['score_map']);

        $question->update($validated);

        if (is_array($map)) {
            $options = collect($question->options ?? [])->map(function ($option) use ($map) {
                $choice = $map[strtoupper($option['letter'] ?? '')] ?? null;

                if ($choice) {
                    $option['assessment_rating'] = $choice;
                } else {
                    unset($option['assessment_rating']);
                }

                return $option;
            })->all();

            $question->forceFill(['options' => $options])->save();
        }

        return redirect()
            ->route('admin.questions.index')
            ->with('success', 'Question updated successfully.');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ScoringWeightsRequest;
use App\Models\ScoringWeightSet;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dimension weights for the overall score. Append-only: each save is a new version and reports keep the one they used.
 */
class ScoringWeightsController extends Controller
{
    public function index(): Response
    {
        $active = ScoringWeightSet::active();

        return Inertia::render('Admin/ScoringWeights/Index', [
            'dimensions' => config('assessment_scoring.dimensions'),
            'weights' => $active?->weights,
            'version' => $active?->id,
            'saved_at' => $active?->created_at?->format('d M Y, H:i'),
            'history' => ScoringWeightSet::query()->latest('id')->limit(10)->get()->map(fn ($s) => [
                'version' => $s->id,
                'weights' => $s->weights,
                'saved_at' => $s->created_at->format('d M Y, H:i'),
            ])->values(),
        ]);
    }

    public function store(ScoringWeightsRequest $request): RedirectResponse
    {
        $set = ScoringWeightSet::create([
            'weights' => array_map('intval', $request->validated('weights')),
            'created_by' => $request->user()->getKey(),
        ]);

        PartnerFirmController::audit($request, 'admin.scoring_weights.saved', $set, ['version' => $set->id, 'weights' => $set->weights]);

        return back()->with('success', "Weights saved as version {$set->id}.");
    }
}

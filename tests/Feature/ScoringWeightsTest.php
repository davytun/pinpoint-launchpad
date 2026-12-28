<?php

use App\Models\AuditLog;
use App\Models\ScoringWeightSet;
use App\Models\User;

beforeEach(function () {
    config(['auth.admin_two_factor_enabled' => false]);
});

function swWeights(array $overrides = []): array
{
    return array_merge(['Potential' => 20, 'Agility' => 10, 'Risk' => 20, 'Alignment' => 15, 'Governance' => 15, 'Operations' => 10, 'Network' => 10], $overrides);
}

test('only superadmins can see or save weights', function (string $role) {
    $this->actingAs(User::factory()->create(['role' => $role]));

    $this->get(route('admin.scoring-weights.index'))->assertForbidden();
    $this->post(route('admin.scoring-weights.store'), ['weights' => swWeights()])->assertForbidden();
    expect(ScoringWeightSet::count())->toBe(0);
})->with(['analyst', 'compliance', 'investor_relations']);

test('the page says no weights are saved yet', function () {
    $this->actingAs(User::factory()->create(['role' => 'superadmin']))->get(route('admin.scoring-weights.index'))
        ->assertInertia(fn ($page) => $page->where('weights', null)->has('dimensions', 7));
});

test('saving weights adds a new audited version and the newest is active', function () {
    $admin = User::factory()->create(['role' => 'superadmin']);

    $this->actingAs($admin)->post(route('admin.scoring-weights.store'), ['weights' => swWeights()])->assertSessionHasNoErrors()->assertRedirect();
    $this->post(route('admin.scoring-weights.store'), ['weights' => swWeights(['Potential' => 25, 'Network' => 5])]);

    expect(ScoringWeightSet::count())->toBe(2)
        ->and(ScoringWeightSet::active()->weights['Potential'])->toBe(25)
        ->and(AuditLog::where('event', 'admin.scoring_weights.saved')->count())->toBe(2);
});

test('weights must cover all seven dimensions and add up to 100', function () {
    $this->actingAs(User::factory()->create(['role' => 'superadmin']));

    $this->post(route('admin.scoring-weights.store'), ['weights' => swWeights(['Network' => 20])])->assertSessionHasErrors('weights');
    $this->post(route('admin.scoring-weights.store'), ['weights' => ['Potential' => 100]])->assertSessionHasErrors('weights.Risk');
    $this->post(route('admin.scoring-weights.store'), ['weights' => swWeights(['Risk' => -5])])->assertSessionHasErrors('weights.Risk');
    expect(ScoringWeightSet::count())->toBe(0);
});

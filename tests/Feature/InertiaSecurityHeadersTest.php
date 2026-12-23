<?php

use App\Models\User;

test('inertia responses include Vary X-Inertia, disable caching on XHR, and omit internal user fields', function () {
    $admin = User::factory()->create([
        'role' => 'superadmin',
        'two_factor_confirmed_at' => now(),
    ]);

    $firstResponse = $this->actingAs($admin)
        ->get('/assessment')
        ->assertOk()
        ->assertHeader('Vary', 'X-Inertia')
        ->assertInertia(fn ($page) => $page
            ->where('auth.user.id', $admin->id)
            ->where('auth.user.email', $admin->email)
            ->where('auth.user.role', 'superadmin')
            ->missing('auth.user.two_factor_confirmed_at')
            ->missing('auth.user.email_verified_at'));

    $version = $firstResponse->viewData('page')['version'] ?? '';

    $xhrResponse = $this->actingAs($admin)
        ->withHeaders([
            'X-Inertia' => 'true',
            'X-Inertia-Version' => $version,
        ])
        ->get('/assessment');

    $xhrResponse->assertOk();
    expect($xhrResponse->headers->get('Vary'))->toContain('X-Inertia')
        ->and($xhrResponse->headers->get('Cache-Control'))->toContain('no-store');
});

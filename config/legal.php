<?php

return [
    // Bump whenever resources/legal/founder-services-agreement.md changes.
    // Stored on every signature/acceptance so we know exactly which text was agreed.
    'founder_agreement_version' => '2026-12-24',

    'founder_agreement_path' => resource_path('legal/founder-services-agreement.md'),

    // Payment tier => Schedule 1 service name (confirmed by the client: Stage 1/2/3).
    'tier_map' => [
        'foundation' => 'Assessment: Concept/Pre-seed',
        'growth' => 'Assessment: Seed/Early Traction',
        'institutional' => 'Assessment: Seed+/Growth',
    ],
];

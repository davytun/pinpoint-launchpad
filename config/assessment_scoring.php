<?php

/*
| Assessment scoring rules, from the client's "Assessment Scoring Rules" (28 Dec 2026).
| Matter rating -> points -> dimension score (simple average, rounded) -> overall score (weighted average) -> band.
| The seven dimension weights are an admin setting (scoring_weight_sets), not config.
*/

return [
    'dimensions' => ['Potential', 'Agility', 'Risk', 'Alignment', 'Governance', 'Operations', 'Network'],

    // Points per rating. A red flag scores 0 and puts the report on hold.
    'points' => [
        'verified' => 100,
        'minor_gap' => 65,
        'material_gap' => 25,
        'not_verifiable' => 25,
        'red_flag' => 0,
    ],

    // Ratings that mean "we could not confirm", shown as "not verified".
    'not_verified_ratings' => ['not_verifiable'],

    // Highest band first.
    'bands' => [
        ['min' => 80, 'key' => 'investment_ready', 'label' => 'Investment-ready', 'meaning' => 'Strong evidence across the dimensions we reviewed.'],
        ['min' => 60, 'key' => 'investment_worthy', 'label' => 'Investment-worthy', 'meaning' => 'Solid foundations with some gaps to close.'],
        ['min' => 40, 'key' => 'building_foundations', 'label' => 'Building foundations', 'meaning' => 'Important gaps remain before investors can rely on this.'],
        ['min' => 0, 'key' => 'early_stage', 'label' => 'Early stage', 'meaning' => 'Most of the basics still need to be put in place.'],
    ],

    // Matters rated by the analyst. `stage` is the first stage that includes it, `last_stage` the last (none = all later ones).
    // Read them through App\Support\AnalystMatters.
    'commercial_matters' => [
        ['key' => 'revenue_tie_out', 'name' => 'Revenue tie-out', 'stage' => 2, 'dimension' => 'Alignment'],
        ['key' => 'unit_economics', 'name' => 'Unit economics (LTV:CAC)', 'stage' => 2, 'dimension' => 'Alignment'],
        ['key' => 'burn_runway', 'name' => 'Burn and runway', 'stage' => 2, 'dimension' => 'Risk'],
        ['key' => 'active_customers', 'name' => 'Active customers', 'stage' => 2, 'dimension' => 'Potential'],
        ['key' => 'key_supplier_contracts', 'name' => 'Key supplier contracts', 'stage' => 2, 'dimension' => 'Operations'],
        ['key' => 'data_room_completeness', 'name' => 'Data-room completeness', 'stage' => 3, 'dimension' => 'Operations'],
        // Areas with no document-based matter: the analyst rates them from the founder's questionnaire (Stage 3: from evidence).
        ['key' => 'agility_assessment', 'name' => 'Agility', 'stage' => 1, 'dimension' => 'Agility', 'area' => true],
        ['key' => 'network_assessment', 'name' => 'Network', 'stage' => 1, 'dimension' => 'Network', 'area' => true],
        ['key' => 'alignment_assessment', 'name' => 'Alignment', 'stage' => 1, 'last_stage' => 1, 'dimension' => 'Alignment', 'area' => true],
        ['key' => 'operations_assessment', 'name' => 'Operations', 'stage' => 1, 'last_stage' => 1, 'dimension' => 'Operations', 'area' => true],
    ],

    // The analyst may add up to this many extra headline metrics; they feed this dimension by default.
    'max_extra_metrics' => 2,
    'extra_metric_dimension' => 'Alignment',

    // Ratings an analyst may give a commercial matter. A red flag comes from the firm's findings only.
    'analyst_ratings' => ['verified', 'minor_gap', 'material_gap', 'not_verifiable'],

    'sources' => ['legal', 'commercial'],
];

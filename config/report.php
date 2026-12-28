<?php

/*
| Assessment report settings and fixed wording.
| WORDING IS PLACEHOLDER until the client's "Assessment Report, Sample and Field Specification" text is pasted in
| (docs/reviews/phase-3-report-builder.md lists what to replace).
*/

return [
    // Who may be named as the legal review firm in the report: related_party_only | always | never.
    'name_firm' => 'related_party_only',

    // Section order. Each has a source: Platform, Calculated, Firm form, Analyst, Fixed.
    'sections' => [
        'cover' => ['title' => 'Cover', 'source' => 'Platform'],
        'scope' => ['title' => 'Scope and limits', 'source' => 'Fixed'],
        'summary' => ['title' => 'Readiness summary', 'source' => 'Analyst'],
        'dimensions' => ['title' => 'PARAGON dimension scores', 'source' => 'Calculated'],
        'legal' => ['title' => 'Legal findings', 'source' => 'Firm form'],
        'commercial' => ['title' => 'Commercial findings', 'source' => 'Analyst'],
        'open_matters' => ['title' => 'Open matters, ranked', 'source' => 'Calculated'],
        'action_plan' => ['title' => 'Action plan', 'source' => 'Analyst'],
        'verified_profile' => ['title' => 'Verified Profile eligibility', 'source' => 'Calculated'],
        'accuracy_review' => ['title' => 'Factual accuracy review', 'source' => 'Fixed'],
        'notices' => ['title' => 'Important notices', 'source' => 'Fixed'],
        'appendix' => ['title' => 'Appendix A: documents reviewed', 'source' => 'Platform'],
    ],

    'text' => [
        'scope' => 'This report covers the matters listed in the legal and commercial findings, based on the documents the company provided. It is not legal advice and not an audit.',
        'accuracy_review' => 'The company has a limited window to point out factual errors before this report becomes final. Ratings are Pinpoint\'s assessment and are not open to dispute.',
        'notices' => 'Confidential. Prepared for the named company. Ratings reflect the documents provided on the date of the report and do not guarantee any future outcome.',
    ],

    'footer' => 'Confidential - prepared for :company',

    // Verified Profile default rule (to be confirmed by the client).
    'verified_profile' => ['min_overall' => 60],
];

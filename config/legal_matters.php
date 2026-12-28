<?php

/*
| The legal matters a partner firm rates, from the client's scoring rules.
| `stage` is the first stage that includes the matter; stages are cumulative (Stage 2 includes Stage 1,
| Stage 3 includes both). `dimension` is the PARAGON dimension the rating feeds (used by the scoring phase).
*/

return [
    'ratings' => [
        'verified' => 'Verified',
        'minor_gap' => 'Minor gap',
        'material_gap' => 'Material gap',
        'red_flag' => 'Red flag',
        'not_verifiable' => 'Not verifiable',
    ],

    'finding_max_words' => 40,

    'matters' => [
        ['key' => 'incorporation_good_standing', 'name' => 'Incorporation and good standing', 'stage' => 1, 'dimension' => 'Governance'],
        ['key' => 'share_register_cap_table', 'name' => 'Share register and cap table', 'stage' => 1, 'dimension' => 'Governance'],
        ['key' => 'founder_ip_assignments', 'name' => 'Founder IP assignments', 'stage' => 1, 'dimension' => 'Potential'],
        ['key' => 'contractor_ip_assignments', 'name' => 'Contractor and builder IP assignments', 'stage' => 1, 'dimension' => 'Potential'],
        ['key' => 'trademark_search_registration', 'name' => 'Trademark search and registration', 'stage' => 1, 'dimension' => 'Potential'],
        ['key' => 'annual_returns_filings', 'name' => 'Annual returns and statutory filings', 'stage' => 1, 'dimension' => 'Risk'],
        ['key' => 'primary_operating_licence', 'name' => 'Primary operating licence', 'stage' => 1, 'dimension' => 'Risk'],
        ['key' => 'data_protection_basics', 'name' => 'Data protection basics', 'stage' => 1, 'dimension' => 'Risk'],

        ['key' => 'safes_convertibles_options', 'name' => 'SAFEs, convertibles, option pool and vesting', 'stage' => 2, 'dimension' => 'Governance'],
        ['key' => 'board_shareholder_records', 'name' => 'Board and shareholder records', 'stage' => 2, 'dimension' => 'Governance'],
        ['key' => 'shareholders_agreement_terms', 'name' => "Shareholders' agreement terms", 'stage' => 2, 'dimension' => 'Governance'],
        ['key' => 'key_commercial_contracts', 'name' => 'Key commercial contracts (top five)', 'stage' => 2, 'dimension' => 'Operations'],
        ['key' => 'key_personnel_contracts', 'name' => 'Key-personnel contracts (IP and confidentiality)', 'stage' => 2, 'dimension' => 'Potential'],
        ['key' => 'regulatory_check_primary_activity', 'name' => 'Regulatory check for primary activity', 'stage' => 2, 'dimension' => 'Risk'],
        ['key' => 'litigation_registry_searches', 'name' => 'Litigation and registry searches', 'stage' => 2, 'dimension' => 'Risk'],

        ['key' => 'group_structure_intercompany', 'name' => 'Group structure and intercompany agreements', 'stage' => 3, 'dimension' => 'Governance'],
        ['key' => 'investor_rights_earlier_rounds', 'name' => 'Investor rights from earlier rounds', 'stage' => 3, 'dimension' => 'Governance'],
        ['key' => 'material_contracts', 'name' => 'Material contracts (over 10% of revenue)', 'stage' => 3, 'dimension' => 'Operations'],
        ['key' => 'ip_registrations_each_market', 'name' => 'IP registrations in each market', 'stage' => 3, 'dimension' => 'Potential'],
        ['key' => 'key_ip_licences', 'name' => 'Key IP licences in and out', 'stage' => 3, 'dimension' => 'Potential'],
        ['key' => 'regulatory_deep_dive', 'name' => 'Regulatory deep-dive', 'stage' => 3, 'dimension' => 'Risk'],
        ['key' => 'foreign_investment_filings', 'name' => 'Foreign-investment filings', 'stage' => 3, 'dimension' => 'Risk'],
        ['key' => 'open_source_compliance', 'name' => 'Open-source compliance', 'stage' => 3, 'dimension' => 'Risk'],
    ],
];

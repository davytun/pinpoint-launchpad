export const MECHANISM_STEPS = [
    'We read every document — cap table against CAC filings, model against bank statements.',
    'We interview co-founders separately. Disagreement is invisible in a joint meeting.',
    'We call customers who left. You cannot get an honest answer on your own churn.',
];

export const EVIDENCE_EXAMPLES = [
    {
        claim: 'Our largest customer is on a two-year contract.',
        grade: 'A',
        note: 'Executed contract in the data room. Full score on evidence.',
    },
    {
        claim: 'Churn is running at about five percent.',
        grade: 'B',
        note: 'No export or customer log — score capped at 4 of 5.',
    },
    {
        claim: 'IP assignments will be signed shortly.',
        grade: 'C',
        note: 'No assignment on file — score capped at 2 of 5.',
    },
];

export const PILLARS = [
    {
        letter: 'P',
        name: 'Potential',
        summary: 'Market, wedge, why-now, founder–market fit.',
        question: 'Which customers would be genuinely damaged if you shut down on Friday? Name them.',
        criteria: 5,
    },
    {
        letter: 'A',
        name: 'Agility',
        summary: 'Learning velocity, adaptation, capital efficiency, decision rights.',
        question: 'What would have to be true for you to abandon the current strategy?',
        criteria: 4,
    },
    {
        letter: 'R',
        name: 'Risk',
        summary: 'Licensing, IP chain of title, contracts, data protection, concentration.',
        question: 'Who wrote the code, and what document assigns it to the company?',
        criteria: 6,
    },
    {
        letter: 'A',
        name: 'Alignment',
        summary: 'Unit economics, cap table, incentives, use of funds, valuation realism.',
        question: 'Take one customer. Show us every naira in and every naira out.',
        criteria: 6,
    },
    {
        letter: 'G',
        name: 'Governance',
        summary: 'Corporate standing, constitutional documents, board, financial controls, tax.',
        question: 'Who can move money out of this company, and who checks?',
        criteria: 5,
    },
    {
        letter: 'O',
        name: 'Operations',
        summary: 'Revenue quality, product and technology, team, systems, delivery.',
        question: 'Produce your five most important numbers, right now, without preparing them.',
        criteria: 5,
    },
    {
        letter: 'N',
        name: 'Network',
        summary: 'Partners, channels, data room quality, and investor-ready materials.',
        question: 'Send us your data room. Now, in this meeting.',
        criteria: 6,
    },
];

export const DEAL_STOPPERS = [
    'Core IP is not owned by the company',
    'The cap table does not reconcile to your CAC filings',
    'Personal and company funds are commingled',
];

export const REPORT_INCLUDES = [
    'Deal-stopper register on page one',
    'Full PARAGON profile — substance and evidence scored',
    'Investor-view narrative in their voice, not yours',
    'Panel debrief from the simulation',
    'Prioritised 90-day roadmap',
];

export const TIERS = [
    {
        key: 'concept',
        name: 'Concept / Pre-Seed',
        badge: 'Stage 01',
        price: '₦450,000',
        unit: 'fixed fee · $600 outside Nigeria',
        description: 'Get your foundations right before your first investor conversation.',
        features: [
            'Legal foundations checked: incorporation, ownership and cap table, core IP and your primary licence',
            'Data protection basics confirmed',
            'PARAGON readiness score across all seven dimensions, calibrated to your stage',
            'Structured founder Q&A on the platform, with nothing to schedule',
            'Clear report, with findings ranked by what investors care about most',
            'Step-by-step action plan, a video walkthrough of your results, and access to our weekly readiness clinic',
            'Eligible for a Verified Profile you can share with investors',
        ],
        meta: '5–7 analyst hours · 10 business days',
        featured: false,
    },
    {
        key: 'seed',
        name: 'Seed / Early Traction',
        badge: 'Stage 02',
        price: '$1,750',
        unit: 'fixed fee (USD)',
        description: 'Show that your traction holds up under diligence.',
        features: [
            'Everything in Stage 1',
            'Key contracts checked for the clauses investors probe: change of control, exclusivity and IP',
            "Governance records and shareholders' agreement reviewed",
            'Fully diluted cap table, including SAFEs, convertible notes and option pool',
            'Revenue, burn and headline metrics tied to your own records',
            'Unit economics and LTV:CAC calculated on a standard basis from your data',
            'Regulatory check for your primary activity, plus litigation and registry searches',
            'Legal findings reviewed by a qualified partner law firm',
        ],
        meta: '10–14 analyst hours · 15 business days',
        featured: true,
    },
    {
        key: 'growth',
        name: 'Seed+ / Growth',
        badge: 'Stage 03',
        price: '$3,500',
        unit: 'one market (USD) · +$1,350 per extra market',
        description: 'Investor-grade readiness for complex and cross-border businesses.',
        features: [
            'Everything in Stage 2',
            'In-depth review of your primary market, including one regulated activity, by a local partner law firm',
            'Additional markets added at a fixed price per market',
            'Regulatory deep-dive: licence conditions, compliance filings and regulator correspondence',
            'Group structure, intercompany arrangements and investor rights from earlier rounds',
            'Material contracts and IP reviewed across every market you operate in',
            "Data room scored for readiness against Pinpoint's standard index",
            'Two-page executive summary for boards and investment committees',
            'Senior review of every report',
        ],
        meta: '20–28 analyst hours · 25 business days',
        featured: false,
    },
];

export const RAISE_TARGETS = ['Under $100k', '$100k–$500k', '$500k–$2m', '$2m–$10m', 'Over $10m', 'Not sure yet'];

export const APPLY_STEPS = [
    'We review your stage and raise target within 48 hours.',
    'You receive scope, fee confirmation, and what to prepare.',
    'After payment, analysts schedule sessions and document review.',
];

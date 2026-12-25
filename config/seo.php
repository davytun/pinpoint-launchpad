<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Site identity
    |--------------------------------------------------------------------------
    |
    | Canonical URLs, Open Graph tags, and the sitemap use config('app.url').
    | In production set APP_URL=https://pinpointlaunchpad.com
    |
    */

    'site_name' => env('APP_NAME', 'Pinpoint Launchpad'),

    'default_og_image' => '/og-image.png',

    'twitter_card' => 'summary_large_image',

    /*
    |--------------------------------------------------------------------------
    | Search Console / Bing verification
    |--------------------------------------------------------------------------
    |
    | Paste values from Google Search Console and Bing Webmaster Tools into
    | .env — do not invent codes. Leave empty until you have them.
    |
    | GOOGLE_SITE_VERIFICATION=...
    | BING_SITE_VERIFICATION=...
    |
    */

    'google_site_verification' => env('GOOGLE_SITE_VERIFICATION'),

    'bing_site_verification' => env('BING_SITE_VERIFICATION'),

    'organization' => [
        'name' => 'Pinpoint Launchpad',
        'legal_name' => 'Pinpoint Launchpad Ltd',
        'alternate_name' => ['Pinpoint', 'Pinpoint Launchpad Ltd'],
        'description' => 'Pinpoint Launchpad is an investment-readiness and startup verification platform built by Infusion Lawyers. Founders complete the PARAGON Self-Scan and analyst-led Pinpoint Investment Assessment (PIA) to prepare for institutional due diligence, while vetted investors discover reviewed startups on Spotlight.',
        'logo' => '/pinpoint-logo.png',
        'email' => 'support@pinpointlaunchpad.com',
        'url' => null, // resolved to app.url at runtime
        'knows_about' => [
            'Startup Investment Readiness',
            'PARAGON Investment-Readiness Framework',
            'Investor Due Diligence',
            'Fundraising Preparation',
            'Startup Data Room Verification',
        ],
        'same_as' => [
            'https://www.linkedin.com/company/pinpointlaunchpad/',
            'https://x.com/PinpointLaunchp',
            'https://www.instagram.com/pinpoint_launchpad',
            'https://www.facebook.com/share/1H64rrzUKS/',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Indexable page metadata (title is page-specific; site name appended in UI)
    |--------------------------------------------------------------------------
    */

    'pages' => [

        'home' => [
            'title' => 'Pinpoint Launchpad — Startup Investment Readiness & Due Diligence',
            'title_is_full' => true,
            'description' => 'Verify your startup\'s investment readiness, close due diligence gaps, and build an investor-grade profile with the PARAGON Self-Scan and PIA.',
            'keywords' => 'Pinpoint Launchpad, startup investment readiness, PARAGON framework, investor due diligence, fundraising readiness assessment, startup verification, Spotlight investors',
            'robots' => 'index, follow',
            'og_type' => 'website',
            'schema' => ['organization', 'website', 'site_navigation', 'faq'],
        ],

        'about' => [
            'title' => 'About Pinpoint Launchpad | Built by Infusion Lawyers',
            'title_is_full' => true,
            'description' => 'Pinpoint Launchpad, built by Infusion Lawyers, helps founders prove investment readiness through structured PARAGON assessments and gives vetted investors verified startup profiles they can trust.',
            'keywords' => 'About Pinpoint Launchpad, Infusion Lawyers, startup readiness Nigeria Africa, PARAGON score, investment readiness',
            'robots' => 'index, follow',
            'og_type' => 'website',
            'schema' => ['organization', 'webpage'],
        ],

        'investor.index' => [
            'title' => 'For Investors — Reviewed Startup Dealflow | Pinpoint Launchpad',
            'title_is_full' => true,
            'description' => 'Join Pinpoint Launchpad as an investor to browse PARAGON-reviewed startups on Spotlight, inspect readiness scores and diligence gaps, and request data-room access.',
            'keywords' => 'Pinpoint Launchpad investors, Spotlight startups, vetted startup dealflow, PARAGON readiness score, startup data room',
            'robots' => 'index, follow',
            'og_type' => 'website',
            'schema' => ['organization', 'faq_investor'],
        ],

        'assessment' => [
            'title' => 'Pinpoint Investment Assessment (PIA) | Pinpoint Launchpad',
            'title_is_full' => true,
            'description' => 'The Pinpoint Investment Assessment (PIA) is an analyst-led startup due diligence review against the 7-pillar PARAGON framework, delivering a structured Assessment Report and investor-readiness gap list.',
            'keywords' => 'Pinpoint Investment Assessment, PIA, startup due diligence audit, PARAGON framework, fundraising preparation',
            'robots' => 'index, follow',
            'og_type' => 'website',
            'schema' => ['organization', 'service'],
        ],

        'blog.index' => [
            'title' => 'Insights & Guides on Startup Readiness | Pinpoint Launchpad',
            'title_is_full' => true,
            'description' => 'Articles from Pinpoint Launchpad on investment readiness, founder preparation, and how investors review startups on the platform.',
            'robots' => 'index, follow',
            'og_type' => 'website',
            'schema' => ['organization', 'blog'],
        ],

        'terms' => [
            'title' => 'Terms of Service',
            'description' => 'Terms of Service governing the use of pinpointlaunchpad.com and the Pinpoint services.',
            'robots' => 'index, follow',
            'og_type' => 'website',
            'schema' => ['webpage'],
        ],

        'privacy' => [
            'title' => 'Privacy Notice',
            'description' => 'How Pinpoint Launchpad collects, uses, and protects personal information on pinpointlaunchpad.com.',
            'robots' => 'index, follow',
            'og_type' => 'website',
            'schema' => ['webpage'],
        ],

        'cookies' => [
            'title' => 'Cookies Policy',
            'description' => 'How Pinpoint Launchpad uses cookies and similar technologies on pinpointlaunchpad.com.',
            'robots' => 'index, follow',
            'og_type' => 'website',
            'schema' => ['webpage'],
        ],

        'investor-terms' => [
            'title' => 'Investor Terms',
            'description' => 'Terms governing investor use of the Pinpoint Investment Network (PIN) and related Pinpoint services.',
            'robots' => 'index, follow',
            'og_type' => 'website',
            'schema' => ['webpage'],
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | FAQ content for FAQPage JSON-LD (must match visible page FAQs)
    |--------------------------------------------------------------------------
    */

    'faqs' => [

        'home' => [
            [
                'question' => 'What is Pinpoint?',
                'answer' => 'Pinpoint helps founders verify their startup information, find gaps, and build a profile investors can review on the same platform. Founders use Self-Scan and Assessment; investors discover startups through Spotlight.',
            ],
            [
                'question' => 'What is the Self-Scan?',
                'answer' => 'Self-Scan is a free, automated diagnostic. You answer about 25 questions and get a provisional PARAGON score across seven pillars. There is no human review and no document check. Results are private to you. Nothing is shown to investors.',
            ],
            [
                'question' => 'What is the paid Assessment (PIA)?',
                'answer' => 'The Pinpoint Investment Assessment is a paid, analyst-led review against the PARAGON framework. You submit evidence; analysts deliver a written Assessment Report. Scope and depth depend on your stage tier.',
            ],
            [
                'question' => 'What is the PARAGON score?',
                'answer' => 'PARAGON measures investment-readiness across seven dimensions: Potential, Agility, Risk, Alignment, Governance, Operations, and Network. A higher score is a stronger readiness signal, not an approval to raise capital or an investment recommendation.',
            ],
            [
                'question' => 'Does Assessment guarantee I will get funded?',
                'answer' => 'No. Pinpoint does not guarantee funding, introductions, or investor interest. Assessment helps you understand readiness and present clearer information. Investors make their own decisions.',
            ],
            [
                'question' => 'Who can see my information?',
                'answer' => 'Self-Scan results are for you alone. Assessment materials stay with Pinpoint and your team unless you consent to disclosure. Spotlight listing is discretionary after Assessment and requires your consent to be visible to admitted investors.',
            ],
            [
                'question' => 'How do investors discover startups?',
                'answer' => 'Admitted investors use Spotlight on Pinpoint to browse published profiles, review readiness information, and request next steps such as questions, data-room access, or a mediated founder call.',
            ],
            [
                'question' => 'How much does it cost?',
                'answer' => 'Self-Scan is free. Paid Assessment tiers are ₦450,000 for founders in Nigeria ($600 everywhere else) for Concept, $1,750 for Seed, and $3,500 for Growth (one market, plus $1,350 for each extra market). Fees are fixed for assessment work and are not contingent on whether you raise capital.',
            ],
        ],

        'investor' => [
            [
                'question' => 'Is this an investment recommendation?',
                'answer' => 'No. A readiness score and a published profile are information tools. They are not advice to invest, and Pinpoint does not recommend deals.',
            ],
            [
                'question' => 'Who reviewed these startups?',
                'answer' => 'Pinpoint analysts review submitted information against the PARAGON framework during Assessment. Visibility on Spotlight still requires founder consent and Pinpoint’s publication criteria.',
            ],
            [
                'question' => 'What can I do after I find a startup?',
                'answer' => 'You can ask a question, request document access, or arrange a mediated founder call. Detailed materials stay behind authentication and approvals.',
            ],
            [
                'question' => 'Is Pinpoint a broker or adviser?',
                'answer' => 'No. Pinpoint provides curated visibility and helps coordinate access. It does not broker investments, give investment advice, or guarantee outcomes.',
            ],
            [
                'question' => 'Who can see founder information?',
                'answer' => 'Only admitted investors with approved KYC can access Spotlight. Detailed documents need extra permission. Founders control whether they are visible.',
            ],
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Route name prefixes / exact names that should be noindex
    |--------------------------------------------------------------------------
    */

    'noindex_route_prefixes' => [
        'admin.',
        'founder.',
        'diagnostic.',
        'checkout.',
        'onboarding.',
        'password.',
        'verification.',
        'dashboard',
    ],

    'noindex_route_names' => [
        'orbit.demo',
        'verify.sample',
        'login',
        'register',
        'investor.login',
        'investor.onboarding',
        'investor.password.request',
        'investor.password.reset',
        'investor.kyc.create',
        'investor.spotlight.index',
        'investor.spotlight.show',
        'investor.interests.index',
        'investor.diligence.index',
        'investor.data-rooms.index',
        'investor.data-rooms.show',
        'investor.notifications.index',
        'admin.login',
        'tester.guide',
    ],

    'noindex_path_prefixes' => [
        '/admin',
        '/founder',
        '/diagnostic',
        '/checkout',
        '/onboarding',
        '/login',
        '/register',
        '/forgot-password',
        '/reset-password',
        '/confirm-password',
        '/verify-email',
        '/orbit-demo',
        '/verify',
        '/tester-guide',
        '/dashboard',
        '/investor/login',
        '/investor/onboarding',
        '/investor/kyc',
        '/investor/spotlight',
        '/investor/interests',
        '/investor/diligence',
        '/investor/data-rooms',
        '/investor/notifications',
        '/investor/forgot-password',
        '/investor/reset-password',
    ],

    /*
    |--------------------------------------------------------------------------
    | Static URLs included in sitemap.xml (path => optional lastmod hint)
    |--------------------------------------------------------------------------
    */

    'sitemap_paths' => [
        '/',
        '/about',
        '/investor',
        '/assessment',
        '/blog',
        '/terms',
        '/privacy',
        '/cookies',
        '/investor-terms',
    ],

];

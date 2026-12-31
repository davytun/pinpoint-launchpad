<?php

/*
| Notes for the person rating each topic, word for word from the VERIFY, SCORE and RED FLAGS rows of the client's PARAGON
| Assessment Instrument (PIA-01:2026, section 5). Staff only: never send these to a founder, firm or investor.
| The 0 to 5 score lines are a guide. The app scores with the five agreed ratings in config/assessment_scoring.php.
*/

return [
    'pia_p1' => [
        'verify' => [
            'Customer usage data — cohort activity over at least 6 months where available',
            'Signed customer contracts or paid invoices, not LOIs',
            'Raw customer interview notes or recordings (minimum 5)',
            'Support tickets and churn reasons',
        ],
        'score' => [
            '0–1 · Demand is asserted from founder conviction or unstructured conversations. No usage or payment data.',
            '2–3 · Customers are using and some are paying. Retention is not yet measurable or is untested.',
            '4–5 · Paid, repeat usage with measurable retention, and at least three references who describe a real cost of losing the product.',
        ],
        'red_flags' => [
            'Every "customer" is a pilot, a free user, or a friend of the founder',
            'Churn reasons are unknown or not tracked',
            'Usage concentrated in the founder\'s own network',
        ],
    ],
    'pia_p2' => [
        'verify' => [
            'Bottom-up sizing model with sources for each input',
            'Segment definition and current penetration data',
            'Pricing evidence — actual realised prices, not list prices',
        ],
        'score' => [
            '0–1 · Top-down figure from a third-party report. TAM quoted as though it were addressable.',
            '2–3 · Bottom-up model exists but inputs are estimates rather than observed.',
            '4–5 · Bottom-up model with observed inputs, a defined beachhead, and demonstrated share within it.',
        ],
        'red_flags' => [
            '"The Nigerian market is $X billion" used as the sizing argument',
            'SOM larger than the company could physically serve',
            'Pricing in the model higher than prices actually achieved',
        ],
    ],
    'pia_p3' => [
        'verify' => [
            'Competitive win/loss analysis from the sales pipeline',
            'Evidence of any moat claimed: proprietary data, network effects, switching costs, regulatory position, exclusive supply',
            'Pricing history and any discounting pattern',
        ],
        'score' => [
            '0–1 · No defensibility beyond execution speed. Competitors named vaguely or dismissed.',
            '2–3 · A plausible moat is argued but not yet evidenced in behaviour.',
            '4–5 · Defensibility is visible in the data: retention above category norms, rising switching costs, accumulating proprietary data, or a genuine regulatory position.',
        ],
        'red_flags' => [
            '"We have no competitors"',
            'The only stated moat is speed of execution or founder passion',
            'Win rates falling while discounting rises',
        ],
    ],
    'pia_p4' => [
        'verify' => [
            'The specific regulatory, technological, infrastructural or behavioural change identified',
            'Company data correlating with the change',
            'Sensitivity analysis on the catalyst reversing',
        ],
        'score' => [
            '0–1 · No catalyst. The business could have been started at any time in the last decade.',
            '2–3 · A catalyst is named credibly but is not visible in the company\'s own data.',
            '4–5 · A named, dated, verifiable catalyst that the company\'s own numbers track.',
        ],
        'red_flags' => [
            'The catalyst is "AI" or "the market is growing"',
            'The business depends on a policy change that has been announced but not implemented',
        ],
    ],
    'pia_p5' => [
        'verify' => [
            'Founder CVs verified against LinkedIn and, at Tier 3, direct reference calls',
            'Evidence of network access: warm introductions actually converted',
            'Prior venture outcomes, including failures',
            'Hiring plan against identified capability gaps',
        ],
        'score' => [
            '0–1 · Capable generalists with no particular claim on this market.',
            '2–3 · Relevant background in one founder; gaps acknowledged but unaddressed.',
            '4–5 · Deep, demonstrable domain experience, a network that converts, and prior shipping experience — with gaps named and a hiring plan against them.',
        ],
        'red_flags' => [
            'Founders cannot name a capability gap',
            'Undisclosed prior venture failure surfacing in diligence',
            'Full-time commitment not actually full-time',
        ],
    ],
    'pia_a1' => [
        'verify' => [
            'Product changelog or sprint history for the last 6 months',
            'Any written experiment log, A/B results, or decision memos',
            'Roadmap with stated hypotheses',
        ],
        'score' => [
            '0–1 · Annual or ad-hoc planning. Changes are driven by opinion or the loudest customer.',
            '2–3 · Regular release cycle, but learning is informal and undocumented.',
            '4–5 · A visible build–measure–decide loop with a written record of what evidence changed what decision.',
        ],
        'red_flags' => [
            'No metric exists that could falsify the current plan',
            'Roadmap has not changed in twelve months',
            'Changes are traceable only to the founder\'s intuition',
        ],
    ],
    'pia_a2' => [
        'verify' => [
            'Documented pivot or material strategic change, with before/after metrics',
            'Board or investor updates showing changes of direction',
        ],
        'score' => [
            '0–1 · No material change ever made. Consistency presented as a virtue.',
            '2–3 · Adjustments to features or pricing, but the core thesis has never been tested.',
            '4–5 · At least one material change made on evidence, with the numbers to show it worked, and an articulable kill condition for the current strategy.',
        ],
        'red_flags' => [
            'Founder cannot describe any circumstance that would change their mind',
            'A pivot has been made but is presented as though it was always the plan',
        ],
    ],
    'pia_a3' => [
        'verify' => [
            'Bank statements for the last 12 months, reconciled to the accounts',
            'Burn analysis by category',
            'Prior raise amounts and what they were spent on',
            'Downside scenario model',
        ],
        'score' => [
            '0–1 · Under 3 months runway. Burn not analysed. The raise is a rescue.',
            '2–3 · 6–9 months runway with a basic burn picture. No downside plan.',
            '4–5 · 12+ months or profitable, burn understood by category, a credible downside plan, and a demonstrable return on capital raised so far.',
        ],
        'red_flags' => [
            'Founder does not know the burn rate to within 20%',
            'Personal and business expenses commingled',
            'Runway calculated on projected rather than actual revenue',
        ],
    ],
    'pia_a4' => [
        'verify' => [
            'Delegation of authority framework, if any',
            'Meeting cadence and decision records',
            'Evidence from team interviews at Tier 3',
        ],
        'score' => [
            '0–1 · All decisions route through the founder. The company stops when they are unavailable.',
            '2–3 · Some delegation, informal and inconsistent.',
            '4–5 · Clear decision rights, a functioning second layer, and evidence that bad news travels upward fast.',
        ],
        'red_flags' => [
            'Team members report withholding problems from the founder',
            'Founder is the sole approver of all spending regardless of size',
        ],
    ],
    'pia_r1' => [
        'verify' => [
            'Regulatory mapping across every activity and jurisdiction of operation',
            'Licences held, applications filed with dates and reference numbers',
            'Any correspondence with CBN, SEC, NDIC, NCC, NAFDAC, NDPC or sector regulators',
            'Legal opinion on regulatory status where one exists',
        ],
        'score' => [
            '0–1 · Regulatory position unknown or unexamined. Operating in a licensed space without a licence.',
            '2–3 · Requirements identified. Application under way, or a defensible written position that none is required.',
            '4–5 · Licences held or a reasoned legal opinion confirming none is required, with a compliance calendar in place.',
        ],
        'red_flags' => [
            'DEAL-STOPPER — Conducting a licensed activity with no licence and no application',
            'Regulatory position based on "everyone else does it this way"',
            'Regulator correspondence not disclosed at the outset',
        ],
    ],
    'pia_r2' => [
        'verify' => [
            'Executed IP assignment from every founder, employee and contractor',
            'Employment and contractor agreements with IP clauses',
            'Trade mark filings and status; domain and account registrations',
            'Open-source licence audit of the codebase (Tier 3)',
            'Prior-employer clearance where relevant',
        ],
        'score' => [
            '0–1 · No assignments executed. IP sits with individuals, not the company.',
            '2–3 · Employees covered; contractors and historic developers are not.',
            '4–5 · Complete chain of title from every contributor to the company, marks filed, open-source obligations understood.',
        ],
        'red_flags' => [
            'DEAL-STOPPER — Core IP is not owned by the company',
            'DEAL-STOPPER — Product built on a former employer\'s time or systems',
            'Copyleft-licensed code embedded in a proprietary product',
            'Domain registered in a founder\'s personal name',
        ],
    ],
    'pia_r3' => [
        'verify' => [
            'All material contracts — customer, supplier, employment, financing',
            'Litigation and dispute schedule, including threatened claims',
            'Personal guarantees and off-balance-sheet obligations',
            'Loan agreements and any convertible instruments',
        ],
        'score' => [
            '0–1 · Material relationships unpapered. Disputes undisclosed or unmanaged.',
            '2–3 · Contracts exist but with unfavourable or unexamined terms.',
            '4–5 · Contract register maintained, terms understood, no undisclosed disputes or contingent liabilities.',
        ],
        'red_flags' => [
            'DEAL-STOPPER — Undisclosed litigation surfacing in diligence',
            'Convertible notes or SAFEs issued without a cap table entry',
            'Founder personal guarantees on company debt',
        ],
    ],
    'pia_r4' => [
        'verify' => [
            'Data inventory and lawful basis mapping under the NDPA 2023',
            'NDPC registration and any Data Protection Impact Assessment',
            'Privacy policy, retention policy, breach response plan',
            'Access controls, logging, and any penetration test results',
            'Cross-border transfer arrangements',
        ],
        'score' => [
            '0–1 · No data inventory, no NDPC registration, no breach plan. Personal data held without lawful basis.',
            '2–3 · Policies exist on the website but are not operationalised internally.',
            '4–5 · Registered, inventoried, lawful basis documented, breach plan tested, access controlled and logged.',
        ],
        'red_flags' => [
            'DEAL-STOPPER — Processing sensitive personal data at scale with no NDPA compliance',
            'Customer data held in personal accounts or unmanaged spreadsheets',
            'No offboarding process for departing staff with system access',
        ],
    ],
    'pia_r5' => [
        'verify' => [
            'Revenue concentration analysis by customer, channel and geography',
            'Key-person dependency map',
            'Succession and knowledge-transfer documentation',
            'Founder vesting schedules and key-person insurance if any',
        ],
        'score' => [
            '0–1 · Majority of revenue from one customer, or the business is entirely dependent on one individual, with no mitigation.',
            '2–3 · Concentration acknowledged, mitigation started but incomplete.',
            '4–5 · Diversified revenue, documented systems, a real second layer of management, founder vesting in place.',
        ],
        'red_flags' => [
            'DEAL-STOPPER — One customer is more than 50% of revenue with no contract',
            'A single founder holds all banking, regulatory and customer relationships',
            'No founder vesting',
        ],
    ],
    'pia_r6' => [
        'verify' => [
            'AML/CFT policy, KYC procedures, transaction monitoring where applicable',
            'SCUML registration for designated non-financial businesses',
            'Sanctions and PEP screening of directors, shareholders and major counterparties',
            'Source-of-funds documentation for prior investment received',
        ],
        'score' => [
            '0–1 · No framework in a sector that requires one. Prior funding of unexamined origin.',
            '2–3 · Policy documents exist but are not applied in practice.',
            '4–5 · Operational KYC/AML framework, screening performed and recorded, source of prior funds evidenced.',
        ],
        'red_flags' => [
            'DEAL-STOPPER — Prior investment received from an unverified or unexplainable source',
            'Fintech or virtual-asset activity with no AML framework',
            'A director or shareholder appearing on a sanctions or PEP list undisclosed',
        ],
    ],
    'pia_al1' => [
        'verify' => [
            'Unit economics model with source data, not assumptions',
            'CAC by channel from actual spend and actual acquisitions',
            'Cohort retention curves supporting the LTV figure',
            'Contribution margin trend over at least 12 months',
        ],
        'score' => [
            '0–1 · Unit economics not calculated, or negative contribution margin with active growth spend.',
            '2–3 · CAC and LTV calculated but from assumptions rather than observed cohorts.',
            '4–5 · Positive contribution margin, CAC and payback tracked by channel, LTV built from real cohort curves, improving trend.',
        ],
        'red_flags' => [
            'DEAL-STOPPER — Negative unit economics while scaling marketing spend',
            'LTV built on an assumed lifetime longer than the company has existed',
            'CAC excludes salaries of the people doing the selling',
        ],
    ],
    'pia_al2' => [
        'verify' => [
            'The full financial model, unlocked, with formulae visible',
            'Reconciliation of model historicals to audited or reviewed accounts',
            'Documented assumption register with sources',
            'Sensitivity and downside cases',
        ],
        'score' => [
            '0–1 · No model, or a model whose historic figures do not reconcile to the accounts.',
            '2–3 · Model exists and reconciles, but assumptions are undocumented and there is no downside case.',
            '4–5 · Reconciled, assumption-sourced, sensitivity-tested, and the founder can defend the drivers under pressure.',
        ],
        'red_flags' => [
            'Hardcoded numbers inside formulae',
            'Hockey-stick growth with no mechanism behind the inflection',
            'Model revenue for a completed period differs from actual revenue',
        ],
    ],
    'pia_al3' => [
        'verify' => [
            'Fully diluted cap table reconciled to the register of members and CAC filings',
            'All share issuances, transfers and consideration received',
            'SAFEs, notes, warrants, options and any side letters',
            'Advisor and agency equity arrangements',
        ],
        'score' => [
            '0–1 · Cap table undocumented, contradicts the statutory register, or carries 20%+ of dead equity.',
            '2–3 · Documented and clean, but no option pool and some informal promises outstanding.',
            '4–5 · Reconciled to the register, founders control, dead equity absent or resolved, pool established, all instruments disclosed.',
        ],
        'red_flags' => [
            'DEAL-STOPPER — Dead equity above 20% held by a non-contributing party',
            'DEAL-STOPPER — Cap table does not reconcile to CAC filings',
            'Verbal equity promises that have never been papered',
            'Founders hold under 50% pre-seed',
        ],
    ],
    'pia_al4' => [
        'verify' => [
            'Founder vesting and reverse-vesting arrangements',
            'ESOP or equivalent, with pool size and allocation',
            'Employment contracts for founders',
            'Founder alignment interview, conducted separately (see Triangulation)',
        ],
        'score' => [
            '0–1 · No vesting. No pool. Founders want visibly different things.',
            '2–3 · Vesting agreed but not executed; pool discussed but not established.',
            '4–5 · Founder vesting executed with cliff and leaver provisions, pool established and allocated, founders aligned on outcome under separate questioning.',
        ],
        'red_flags' => [
            'DEAL-STOPPER — Founders give materially different answers on the desired exit',
            'Founders on unsustainable personal finances with no salary',
            'One founder is part-time but fully vested',
        ],
    ],
    'pia_al5' => [
        'verify' => [
            'Use of funds broken to line-item with hiring plan and timing',
            'Milestone definition with measurable acceptance criteria',
            'Next-round thesis: what the milestone unlocks, and which investors buy it',
        ],
        'score' => [
            '0–1 · The money extends runway. No milestone. No next-round logic.',
            '2–3 · A budget exists across categories, and a broad goal, but no measurable milestone.',
            '4–5 · A specific, measurable milestone, dated, costed, tied to a named next-round investor profile.',
        ],
        'red_flags' => [
            '"Runway and growth" as the use of funds',
            'The raise amount was chosen before the plan',
            'No stated relationship between the milestone and the next valuation',
        ],
    ],
    'pia_al6' => [
        'verify' => [
            'Valuation comparables — actual African transactions at stage, not global headline rounds',
            'Target investor list with mandate fit evidenced',
            'Prior term sheets or offers, including declined ones',
        ],
        'score' => [
            '0–1 · Valuation benchmarked to Silicon Valley headlines. No target investor list.',
            '2–3 · Reasonable range, but the target investor list is generic.',
            '4–5 · Defensible valuation on comparable African transactions, a mandate-matched investor list, and clear terms the founder will and will not accept.',
        ],
        'red_flags' => [
            'Valuation expectation more than 2× the market for the stage and geography',
            'Founder unwilling to take any dilution',
            'Target investors have never written a cheque in this sector or region',
        ],
    ],
    'pia_g1' => [
        'verify' => [
            'Certificate of incorporation, CAC status report, and Memorandum and Articles',
            'Annual returns for every year since incorporation',
            'Register of members, register of directors, share certificates',
            'Group structure chart where more than one entity exists',
        ],
        'score' => [
            '0–1 · Not properly incorporated, filings materially in arrears, or the operating entity is not the entity investors would buy into.',
            '2–3 · Incorporated and trading, with filings behind or registers incomplete.',
            '4–5 · Correct entity, filings current, registers maintained, structure appropriate to the intended investor base.',
        ],
        'red_flags' => [
            'DEAL-STOPPER — Company not properly incorporated but trading',
            'DEAL-STOPPER — IP owned by an entity that is not the one raising',
            'Annual returns more than two years in arrears',
            'Offshore holdco with no substance and no tax advice',
        ],
    ],
    'pia_g2' => [
        'verify' => [
            'Shareholders\' agreement, executed',
            'Articles reviewed against the agreement for conflicts',
            'Leaver, vesting, pre-emption, tag and drag provisions',
            'Any side letters or informal understandings',
        ],
        'score' => [
            '0–1 · No shareholders\' agreement. Founders rely on trust.',
            '2–3 · An agreement exists, but lacks vesting, leaver or deadlock provisions, or conflicts with the Articles.',
            '4–5 · Executed, coherent with the Articles, with vesting, leaver, reserved matters, pre-emption and a deadlock mechanism.',
        ],
        'red_flags' => [
            'DEAL-STOPPER — No founder agreement in a multi-founder company',
            'Articles and shareholders\' agreement contradict each other',
            'Template agreement, unamended, from another jurisdiction',
        ],
    ],
    'pia_g3' => [
        'verify' => [
            'Board composition, minutes for the last 12 months, reserved matters schedule',
            'Delegation of authority framework',
            'Advisory board arrangements and what they have produced',
        ],
        'score' => [
            '0–1 · No board, no external oversight, no minutes.',
            '2–3 · A board exists on paper or an informal advisory group meets irregularly.',
            '4–5 · Constituted board, meeting on a schedule, minuted, with defined reserved matters and a real culture of challenge.',
        ],
        'red_flags' => [
            'Board minutes created retrospectively for the data room',
            'Directors on the CAC record who have no involvement',
            'No mechanism by which an investor could exercise oversight',
        ],
    ],
    'pia_g4' => [
        'verify' => [
            'Bank mandates and approval thresholds',
            'Monthly management accounts for the last 12 months',
            'Accounting system access; chart of accounts',
            'Payroll records; expense policy',
            'Bank statements reconciled to the accounts',
        ],
        'score' => [
            '0–1 · Founder is sole signatory with no oversight. Records are a spreadsheet. Personal and business money mixed.',
            '2–3 · Bookkeeper maintains records; controls informal; accounts produced irregularly.',
            '4–5 · Dual authorisation, accounting system, monthly management accounts, complete separation of personal and business funds, expenses approved independently.',
        ],
        'red_flags' => [
            'DEAL-STOPPER — Personal and company funds commingled',
            'Founder is the only signatory and the only approver',
            'Management accounts do not reconcile to the bank',
        ],
    ],
    'pia_g5' => [
        'verify' => [
            'TIN, VAT registration, filed returns, tax clearance certificate',
            'PAYE, pension and NHF remittance evidence',
            'Contractor arrangements reviewed for employment mischaracterisation',
            'Assessment of exposure under the 2025 Tax Reform Acts',
        ],
        'score' => [
            '0–1 · Unregistered, unfiled, or systematically unremitted employee deductions.',
            '2–3 · Registered and broadly compliant with some arrears or gaps.',
            '4–5 · Fully registered, current, remittances evidenced, contractor classification defensible, exposure assessed.',
        ],
        'red_flags' => [
            'DEAL-STOPPER — PAYE deducted from staff but not remitted',
            'Entire workforce engaged as "consultants" to avoid PAYE',
            'No tax filings since incorporation',
        ],
    ],
    'pia_o1' => [
        'verify' => [
            'Revenue by month for 24 months, by customer, by product line',
            'Cohort retention and expansion analysis',
            'Contracted versus non-contracted revenue',
            'Discounting analysis; collections and receivables ageing',
        ],
        'score' => [
            '0–1 · No revenue, or revenue that is lumpy, one-off, discount-driven and uncollected.',
            '2–3 · Repeat revenue exists, growing, but retention is unmeasured or weak.',
            '4–5 · Recurring or high-repeat revenue with measured retention, expansion within cohorts, clean collections.',
        ],
        'red_flags' => [
            'Revenue recognised on invoice with receivables ageing beyond 90 days',
            'A single large one-off contract presented as run-rate',
            'Growth that stops immediately when discounting stops',
        ],
    ],
    'pia_o2' => [
        'verify' => [
            'Architecture overview; technical debt register',
            'Repository access for code review (Tier 3)',
            'Uptime and incident history',
            'Security posture and any penetration testing',
            'Third-party dependency list and licence audit',
        ],
        'score' => [
            '0–1 · No-code prototype presented as a platform, or a codebase only one person understands.',
            '2–3 · Functional product, meaningful technical debt, scaling limits unexamined.',
            '4–5 · Documented architecture, understood debt, tested at multiples of current load, more than one person who could maintain it.',
        ],
        'red_flags' => [
            'A single engineer is the only person who has ever seen the codebase',
            'No version control or no environments separation',
            'Product demo runs on the founder\'s laptop only',
        ],
    ],
    'pia_o3' => [
        'verify' => [
            'Org chart with employment status and start dates',
            'Payroll records; employment contracts for every full-time person',
            'Attrition data and exit reasons',
            'Hiring plan mapped to the funding milestone',
            'Team interviews without the founder present (Tier 3)',
        ],
        'score' => [
            '0–1 · Founders plus informal help. No contracts. No plan.',
            '2–3 · A small contracted team with obvious gaps identified but no funded plan to fill them.',
            '4–5 · Contracted full-time team, defined roles, low regretted attrition, hiring plan tied to the milestone and costed into the raise.',
        ],
        'red_flags' => [
            '"Team" on the deck includes people who are not employed and have not agreed to join',
            'Advisors listed as team members',
            'Attrition unexplained or exit interviews never conducted',
        ],
    ],
    'pia_o4' => [
        'verify' => [
            'Live demonstration of the reporting stack — not a prepared screenshot',
            'KPI definitions and data lineage',
            'Weekly or monthly review artefacts',
            'CRM, accounting and product analytics systems',
        ],
        'score' => [
            '0–1 · Numbers are assembled on request and differ each time they are assembled.',
            '2–3 · KPIs defined and produced, but manually and slowly.',
            '4–5 · Instrumented, single source of truth, produced on demand, reviewed on a cadence, tied to targets.',
        ],
        'red_flags' => [
            'The same metric has two different values in the deck and the model',
            'Metrics exist only in the founder\'s head',
            'No definition of what counts as an "active user"',
        ],
    ],
    'pia_o5' => [
        'verify' => [
            'Support ticket data and resolution times',
            'Onboarding time and drop-off analysis',
            'NPS or satisfaction data with methodology',
            'Reference calls with three customers (Tier 2 and 3) and three churned customers (Tier 3)',
        ],
        'score' => [
            '0–1 · No support function, no complaint data, no idea why customers leave.',
            '2–3 · Complaints handled reactively; some data; churn reasons partly understood.',
            '4–5 · Instrumented support, understood churn causes, references that corroborate the founder\'s account.',
        ],
        'red_flags' => [
            'DEAL-STOPPER — Customer reference calls contradict the founder\'s account of traction',
            'Churned customers not contactable or not disclosed',
            'NPS surveyed only among the founder\'s network',
        ],
    ],
    'pia_n1' => [
        'verify' => [
            'All critical supplier and vendor agreements',
            'Pricing history and any unilateral variation clauses',
            'Alternative supplier assessment; switching cost estimate',
            'Concentration analysis on the supply side',
        ],
        'score' => [
            '0–1 · Critical supply rests on an unsigned relationship, an invoice, or a personal connection.',
            '2–3 · Contracts exist but are short-term, terminable at will, or carry no pricing certainty.',
            '4–5 · Committed written terms with notice periods and SLAs, plus a qualified, tested alternative.',
        ],
        'red_flags' => [
            'DEAL-STOPPER — Critical supply relationship is unpapered',
            'Supplier can vary price unilaterally with no cap',
            'The supplier relationship depends on a personal friendship of the founder',
        ],
    ],
    'pia_n2' => [
        'verify' => [
            'Channel revenue split; platform and API terms of service',
            'Sponsor bank, processor, marketplace or telco agreements',
            'Evidence of any prior policy or pricing change by the channel',
            'Second-channel plan with costs and timeline',
        ],
        'score' => [
            '0–1 · A single uncontrolled intermediary sits between the company and most of its revenue.',
            '2–3 · Heavy dependency on one channel, contracted, with a second under development.',
            '4–5 · Multiple contracted channels, none exceeding half of volume, with tested alternatives.',
        ],
        'red_flags' => [
            'DEAL-STOPPER — Single-point channel dependency with no contract',
            'Business model relies on a platform whose terms of service it breaches',
            'Sponsor bank relationship terminable at will',
        ],
    ],
    'pia_n3' => [
        'verify' => [
            'Every partnership agreement, MOU and integration contract',
            'Revenue and volume attributable to each',
            'Exclusivity, non-compete and revenue-share terms',
            'Partner reference calls (Tier 3)',
        ],
        'score' => [
            '0–1 · Logos on a slide. No signed agreements, no revenue, no live integration.',
            '2–3 · Signed MOUs, some live integrations, revenue contribution marginal or unmeasured.',
            '4–5 · Executed, live, revenue-generating partnerships with measured contribution and terms that do not constrain the company.',
        ],
        'red_flags' => [
            'DEAL-STOPPER — Deck displays partner logos where no agreement exists',
            'An exclusivity granted that blocks the obvious acquirer',
            'Revenue-share terms that make the partnership loss-making at scale',
        ],
    ],
    'pia_n4' => [
        'verify' => [
            'The data room, as it exists at the moment of asking — timed',
            'Deck reviewed against the model for numerical consistency',
            'Document completeness against the Pinpoint data-room index',
            'Version control and access logging',
        ],
        'score' => [
            '0–1 · No deck, or no data room, or a deck whose numbers contradict the accounts.',
            '2–3 · A deck exists and a folder can be assembled within a few days. Numbers broadly consistent.',
            '4–5 · Indexed, current, complete data room shareable within the hour, and a deck where every claim reconciles to the model and the accounts.',
        ],
        'red_flags' => [
            'DEAL-STOPPER — Deck metrics contradict the management accounts',
            'Data room takes more than five working days to assemble',
            'Founder is unwilling to share a document without explanation',
        ],
    ],
    'pia_n5' => [
        'verify' => [
            'Investor pipeline and CRM history',
            'Prior term sheets, offers and rejections with reasons',
            'Existing investor references (Tier 2 and 3)',
            'Warm introduction paths available to the company',
        ],
        'score' => [
            '0–1 · No investor conversations, or many with no feedback ever captured.',
            '2–3 · Real conversations held, objections known, but no systematic response to them.',
            '4–5 · A managed pipeline, recorded objections, evidence the company has changed in response, and warm paths to mandate-matched investors.',
        ],
        'red_flags' => [
            'DEAL-STOPPER — Undisclosed failed raise or lapsed term sheet',
            'Founder cannot state why any investor said no',
            'Existing investors decline to give a reference',
        ],
    ],
    'pia_n6' => [
        'verify' => [
            'Institutional relationships evidenced by correspondence, membership or contract',
            'Advisory arrangements: what was promised, what was delivered, what equity was given',
            'Grant, accelerator and DFI engagement history',
            'Reference calls with named institutional contacts (Tier 3)',
        ],
        'score' => [
            '0–1 · Relationships are aspirational. Advisors hold equity and have delivered nothing.',
            '2–3 · Some real institutional relationships, contributing indirectly.',
            '4–5 · Verifiable institutional relationships producing measurable value, and advisors whose contribution justifies their equity.',
        ],
        'red_flags' => [
            'Advisors hold equity but cannot be reached for a reference',
            'Claimed regulator or DFI relationship that the counterparty does not recognise',
            'Accelerator participation not disclosed, with equity consequences',
        ],
    ],
];

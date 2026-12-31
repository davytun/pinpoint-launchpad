<?php

/*
| The founder's assessment questions, word for word from the "ASK" rows of the client's PARAGON Assessment Instrument
| (PIA-01:2026, section 5). Do not reword them or add new ones: every question must be traceable to that document.
| `code` is the document's own topic code. `stage` is the first stage that asks the topic (its T1 or T2 mark).
*/

return [
    'topics' => [
        ['key' => 'pia_p1', 'code' => 'P1', 'name' => 'Problem and demand evidence', 'dimension' => 'Potential', 'stage' => 1, 'questions' => [
            'Describe the problem in the words your customer would use, not the words you would use.',
            'What did customers do about this problem before you existed, and what did that cost them?',
            'Which customers would be genuinely damaged if you shut down on Friday? Name them.',
            'What is your strongest piece of evidence that demand is real, and what is the strongest counter-evidence?',
        ]],
        ['key' => 'pia_p2', 'code' => 'P2', 'name' => 'Market definition and sizing', 'dimension' => 'Potential', 'stage' => 1, 'questions' => [
            'Build your market from the bottom up in front of us: reachable customers, realistic price, realistic penetration.',
            'What is your Serviceable Obtainable Market in the next 36 months, and what has to be true for you to reach it?',
            'What share of your first defined segment have you already taken?',
            'Which parts of the market you quote can you not actually sell to, and why?',
        ]],
        ['key' => 'pia_p3', 'code' => 'P3', 'name' => 'Competitive position and defensibility', 'dimension' => 'Potential', 'stage' => 2, 'questions' => [
            'Who does the customer choose instead of you, including doing nothing and using a spreadsheet?',
            'What would it cost a well-funded competitor to replicate you, in months and in naira?',
            'What gets harder for a competitor the longer you operate?',
            'Which of your advantages survive a price war?',
        ]],
        ['key' => 'pia_p4', 'code' => 'P4', 'name' => 'Why-now catalyst', 'dimension' => 'Potential', 'stage' => 2, 'questions' => [
            'What changed in the last 24 months that makes this possible now and not in 2019?',
            'Show us that change moving in your own numbers.',
            'What happens to the thesis if that change reverses?',
        ]],
        ['key' => 'pia_p5', 'code' => 'P5', 'name' => 'Founder–market fit and team capability', 'dimension' => 'Potential', 'stage' => 1, 'questions' => [
            'What do you know about this market that a smart outsider would take three years to learn?',
            'Which doors open because of who you are, and can you demonstrate one?',
            'Where is this team\'s capability thinnest, and what is the plan?',
            'What have you built and shipped before, and what happened to it?',
        ]],
        ['key' => 'pia_a1', 'code' => 'A1', 'name' => 'Learning system and experiment cadence', 'dimension' => 'Agility', 'stage' => 1, 'questions' => [
            'Walk us through the last three things you changed and what evidence caused each change.',
            'How long is the cycle from noticing something to shipping a response?',
            'What are you currently uncertain about, and how are you resolving it?',
            'What do you measure that could tell you that you are wrong?',
        ]],
        ['key' => 'pia_a2', 'code' => 'A2', 'name' => 'Evidence of adaptation', 'dimension' => 'Agility', 'stage' => 1, 'questions' => [
            'Tell us about the time you were most wrong, and what it cost to find out.',
            'Have you ever killed something you were emotionally invested in? What was it?',
            'What would have to be true for you to abandon the current strategy?',
        ]],
        ['key' => 'pia_a3', 'code' => 'A3', 'name' => 'Capital efficiency and runway discipline', 'dimension' => 'Agility', 'stage' => 1, 'questions' => [
            'What is your current monthly burn, and what does it buy?',
            'How many months of runway remain at current burn, and by what date must you close?',
            'What would you cut first if this raise did not happen, and how long would that buy you?',
            'What has every naira raised to date produced?',
        ]],
        ['key' => 'pia_a4', 'code' => 'A4', 'name' => 'Decision velocity and organisational responsiveness', 'dimension' => 'Agility', 'stage' => 2, 'questions' => [
            'Who can make a decision without asking you?',
            'What is the slowest recurring decision in this company, and why is it slow?',
            'How does bad news reach you, and how quickly?',
        ]],
        ['key' => 'pia_r1', 'code' => 'R1', 'name' => 'Regulatory and licensing position', 'dimension' => 'Risk', 'stage' => 1, 'questions' => [
            'What exactly does the law require you to hold in order to do what you do?',
            'What is your current status against each requirement, in writing?',
            'Which regulator would take an interest in you, and have they?',
            'What activity are you conducting today that you are not licensed to conduct?',
        ]],
        ['key' => 'pia_r2', 'code' => 'R2', 'name' => 'IP ownership and protection', 'dimension' => 'Risk', 'stage' => 1, 'questions' => [
            'Who wrote the code, and what document assigns it to the company?',
            'List every contractor, agency and former employee who has touched the product.',
            'Who owns the brand, the domain and the social handles — the company, or a founder personally?',
            'Was any of this built while a founder was employed elsewhere?',
        ]],
        ['key' => 'pia_r3', 'code' => 'R3', 'name' => 'Contractual exposure and litigation', 'dimension' => 'Risk', 'stage' => 2, 'questions' => [
            'What contracts could a counterparty terminate tomorrow, and what would that do to revenue?',
            'Has anyone threatened to sue you, and is there anything in writing?',
            'What have you personally guaranteed?',
            'Are there any liabilities that do not appear in the accounts?',
        ]],
        ['key' => 'pia_r4', 'code' => 'R4', 'name' => 'Data protection and cyber', 'dimension' => 'Risk', 'stage' => 2, 'questions' => [
            'What personal data do you hold, where does it live, and on what lawful basis?',
            'Have you registered with the NDPC and filed what the NDPA requires?',
            'What happens if your database is exposed tomorrow?',
            'Who has production access, and how is it logged?',
        ]],
        ['key' => 'pia_r5', 'code' => 'R5', 'name' => 'Concentration and key-person risk', 'dimension' => 'Risk', 'stage' => 1, 'questions' => [
            'What percentage of revenue comes from your largest customer, and from your largest three?',
            'If your lead engineer resigned this afternoon, what would stop?',
            'Which relationships exist only in one person\'s phone?',
            'Who holds the passwords?',
        ]],
        ['key' => 'pia_r6', 'code' => 'R6', 'name' => 'Financial crime, AML and sanctions', 'dimension' => 'Risk', 'stage' => 2, 'questions' => [
            'Who are your customers, and how do you know they are who they say they are?',
            'What is your AML/CFT framework, and who is your compliance officer?',
            'Have you screened your investors, directors and major counterparties?',
            'What is your exposure to sanctioned jurisdictions or persons?',
        ]],
        ['key' => 'pia_al1', 'code' => 'AL1', 'name' => 'Unit economics and contribution margin', 'dimension' => 'Alignment', 'stage' => 1, 'questions' => [
            'Take one customer. Show us every naira in and every naira out.',
            'What is your fully-loaded CAC by channel, and your payback period?',
            'What is LTV, and defend the retention assumption inside it.',
            'At what volume does this business become profitable, and when do you reach it?',
        ]],
        ['key' => 'pia_al2', 'code' => 'AL2', 'name' => 'Financial model integrity', 'dimension' => 'Alignment', 'stage' => 2, 'questions' => [
            'Which cell in this model drives the outcome, and what is it based on?',
            'Show us the model with the growth rate halved.',
            'Where does the model contradict your actual historic performance?',
            'What is the assumption in here you are least comfortable defending?',
        ]],
        ['key' => 'pia_al3', 'code' => 'AL3', 'name' => 'Cap table and equity history', 'dimension' => 'Alignment', 'stage' => 1, 'questions' => [
            'Walk us through every share issued since incorporation and what was received for it.',
            'Who holds equity and does no work? What did they do to earn it?',
            'What has been promised verbally that is not on the cap table?',
            'Are there any convertible instruments, and what do they convert into?',
        ]],
        ['key' => 'pia_al4', 'code' => 'AL4', 'name' => 'Incentive alignment', 'dimension' => 'Alignment', 'stage' => 2, 'questions' => [
            'What stops a founder leaving in month four with their full stake?',
            'How is the team incentivised beyond salary?',
            'What is each founder\'s personal financial position, and can they survive the next 24 months?',
            'What outcome would make each of you happy — and are those the same outcome?',
        ]],
        ['key' => 'pia_al5', 'code' => 'AL5', 'name' => 'Use of funds and milestone logic', 'dimension' => 'Alignment', 'stage' => 1, 'questions' => [
            'What does this money buy, over what period, and what will be true at the end that is not true now?',
            'What does that milestone make the company worth at the next round?',
            'What is the smallest amount that still gets you there?',
            'What in this budget is a want rather than a need?',
        ]],
        ['key' => 'pia_al6', 'code' => 'AL6', 'name' => 'Valuation realism and investor fit', 'dimension' => 'Alignment', 'stage' => 2, 'questions' => [
            'What valuation do you expect, and what comparable supports it?',
            'Which specific investors have mandates that fit your stage, sector, geography and cheque size?',
            'What is the smallest cheque you would accept, and from whom would you refuse money?',
            'What dilution are you prepared to take?',
        ]],
        ['key' => 'pia_g1', 'code' => 'G1', 'name' => 'Corporate structure and standing', 'dimension' => 'Governance', 'stage' => 1, 'questions' => [
            'Which entity actually trades, owns the IP, employs the staff, and holds the bank account — and are they the same entity?',
            'Is there a holding company, and where is it?',
            'Are all annual returns filed and all statutory registers maintained?',
            'Does the CAC record match reality?',
        ]],
        ['key' => 'pia_g2', 'code' => 'G2', 'name' => 'Constitutional and shareholder documents', 'dimension' => 'Governance', 'stage' => 1, 'questions' => [
            'What happens if two of you stop agreeing?',
            'Can a founder sell their shares to anyone they like?',
            'What decisions require unanimous consent?',
            'What happens to a departing founder\'s equity?',
        ]],
        ['key' => 'pia_g3', 'code' => 'G3', 'name' => 'Board and decision rights', 'dimension' => 'Governance', 'stage' => 2, 'questions' => [
            'Who, outside this room, has ever told you something you did not want to hear?',
            'How often does the board meet, and what is minuted?',
            'What can management do without board approval?',
            'How would an investor director actually influence anything here?',
        ]],
        ['key' => 'pia_g4', 'code' => 'G4', 'name' => 'Financial controls and reporting', 'dimension' => 'Governance', 'stage' => 1, 'questions' => [
            'Who can move money out of this company, and who checks?',
            'When were management accounts last produced, and by whom?',
            'Are business and personal finances completely separate?',
            'Who approves the founder\'s expenses?',
        ]],
        ['key' => 'pia_g5', 'code' => 'G5', 'name' => 'Tax and statutory compliance', 'dimension' => 'Governance', 'stage' => 2, 'questions' => [
            'Are you registered for tax, and are your returns filed?',
            'Are PAYE, pension and NHF being remitted for every employee?',
            'Are your contractors actually contractors, or employees you are calling contractors?',
            'What is your exposure if a tax audit landed next month?',
        ]],
        ['key' => 'pia_o1', 'code' => 'O1', 'name' => 'Revenue quality and retention', 'dimension' => 'Operations', 'stage' => 1, 'questions' => [
            'How much of last month\'s revenue will recur without any effort from you?',
            'Show us your cohorts. What does month 12 look like versus month 1?',
            'Which revenue would disappear if you stopped discounting?',
            'What is your net revenue retention?',
        ]],
        ['key' => 'pia_o2', 'code' => 'O2', 'name' => 'Product and technology', 'dimension' => 'Operations', 'stage' => 2, 'questions' => [
            'What is the single thing most likely to break at ten times the volume?',
            'How much of this was built to be thrown away?',
            'Who could take over this codebase if the team left?',
            'What is your uptime, and what happened during your worst outage?',
        ]],
        ['key' => 'pia_o3', 'code' => 'O3', 'name' => 'Team, organisation and culture', 'dimension' => 'Operations', 'stage' => 1, 'questions' => [
            'Who is full-time, and can you show us the payroll?',
            'What are the three roles you must fill in the next twelve months, and what happens if you cannot?',
            'What is your attrition, and why did the last three leavers go?',
            'Who in this company would be hard to replace?',
        ]],
        ['key' => 'pia_o4', 'code' => 'O4', 'name' => 'Systems, data and KPIs', 'dimension' => 'Operations', 'stage' => 1, 'questions' => [
            'Produce your five most important numbers, right now, without preparing them.',
            'Where does each of those numbers come from, and who can change it?',
            'What number would tell you first that something is going wrong?',
            'What do you review weekly as a team?',
        ]],
        ['key' => 'pia_o5', 'code' => 'O5', 'name' => 'Delivery and customer experience', 'dimension' => 'Operations', 'stage' => 2, 'questions' => [
            'What do your unhappy customers complain about?',
            'How long from sale to value delivered?',
            'What is your NPS, and who did you not survey?',
            'What is the operational thing that would break first if you doubled?',
        ]],
        ['key' => 'pia_n1', 'code' => 'N1', 'name' => 'Supplier and vendor contracts', 'dimension' => 'Network', 'stage' => 1, 'questions' => [
            'Which supplier could end this business by sending one email?',
            'What are the notice period, the pricing certainty and the service level in that contract?',
            'Who is the alternative, and have you ever tested them?',
            'Has any critical supplier changed terms on you before?',
        ]],
        ['key' => 'pia_n2', 'code' => 'N2', 'name' => 'Channel and platform dependency', 'dimension' => 'Network', 'stage' => 1, 'questions' => [
            'Who sits between you and your customer, and what would happen if they changed their policy tomorrow?',
            'What proportion of revenue flows through your largest channel?',
            'Is that channel contracted, and on what terms?',
            'What is your second route to market, and how long would it take to build?',
        ]],
        ['key' => 'pia_n3', 'code' => 'N3', 'name' => 'Partnerships and integrations', 'dimension' => 'Network', 'stage' => 2, 'questions' => [
            'Which of the logos on your deck has produced revenue, and how much?',
            'What obligations do you owe under each partnership?',
            'Which partnership are you most at risk of losing?',
            'What did the last MOU you signed actually produce?',
        ]],
        ['key' => 'pia_n4', 'code' => 'N4', 'name' => 'Investor-facing package', 'dimension' => 'Network', 'stage' => 1, 'questions' => [
            'Send us your data room now, in this meeting.',
            'Take us through the deck as if we were writing the cheque, in ten minutes.',
            'Every number in this deck — where does it come from and does it match the model?',
            'What is in this data room that you would rather we did not read?',
        ]],
        ['key' => 'pia_n5', 'code' => 'N5', 'name' => 'Capital network and raise history', 'dimension' => 'Network', 'stage' => 1, 'questions' => [
            'Who has already said no to you, and what reason did they give?',
            'How many investor conversations have reached a second meeting?',
            'What has been the most common objection, and what have you done about it?',
            'Who on your cap table can introduce you to your next investor?',
        ]],
        ['key' => 'pia_n6', 'code' => 'N6', 'name' => 'Institutional and ecosystem relationships', 'dimension' => 'Network', 'stage' => 2, 'questions' => [
            'Which institution — regulator, bank, DFI, corporate, association — would vouch for you?',
            'What relationships do you have that a competitor would find hard to build?',
            'Who advises you, and what have they actually done?',
            'Which of these relationships produces something measurable?',
        ]],
    ],
];

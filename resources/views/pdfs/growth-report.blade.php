<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Pinpoint Launchpad — {{ ucfirst($dataset ?? 'summary') }} Report</title>
    <style>
        @page { margin: 18mm 16mm 18mm 16mm; }
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
            color: #18181b;
            font-size: 9.5pt;
            line-height: 1.55;
            margin: 0;
            padding: 0;
            background: #ffffff;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }

        /* Editorial Masthead */
        .masthead {
            border-bottom: 2px solid #09090b;
            padding-bottom: 14px;
            margin-bottom: 18px;
        }
        .masthead td {
            vertical-align: bottom;
        }
        .logo-img {
            height: 26px;
            width: auto;
            display: block;
            margin-bottom: 4px;
        }
        .brand-fallback {
            font-family: DejaVu Serif, Georgia, serif;
            font-size: 16pt;
            font-weight: bold;
            color: #09090b;
        }
        .brand-tagline {
            font-size: 7.5pt;
            letter-spacing: 1.4px;
            text-transform: uppercase;
            color: #71717a;
            margin-top: 2px;
        }
        .doc-meta {
            text-align: right;
            font-size: 8.5pt;
            color: #52525b;
            line-height: 1.5;
        }
        .doc-kicker {
            font-size: 7.5pt;
            font-weight: bold;
            letter-spacing: 1.4px;
            text-transform: uppercase;
            color: #3A54A5;
        }

        /* Report Title & Lead */
        .title-block {
            margin-bottom: 16px;
        }
        .report-title {
            font-family: DejaVu Serif, Georgia, serif;
            font-size: 20pt;
            font-weight: bold;
            color: #09090b;
            margin: 0 0 6px 0;
            line-height: 1.15;
        }
        .report-lead {
            font-family: DejaVu Serif, Georgia, serif;
            font-size: 10.5pt;
            color: #3f3f46;
            margin: 0;
            line-height: 1.55;
        }

        /* Editorial Key Figures Strip (Rule-bounded, zero boxes) */
        .figures-strip {
            border-top: 1.5px solid #09090b;
            border-bottom: 1px solid #d4d4d8;
            margin: 18px 0 22px 0;
        }
        .figures-strip td {
            width: 25%;
            padding: 12px 12px 12px 0;
            vertical-align: top;
        }
        .figures-strip td + td {
            padding-left: 14px;
            border-left: 1px solid #e4e4e7;
        }
        .fig-label {
            font-size: 7.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #71717a;
        }
        .fig-val {
            font-size: 15pt;
            font-weight: bold;
            color: #09090b;
            margin-top: 4px;
            line-height: 1.1;
        }
        .fig-note {
            font-size: 8pt;
            color: #52525b;
            margin-top: 4px;
        }

        /* Narrative Briefing */
        .briefing {
            margin-bottom: 22px;
            padding-bottom: 14px;
            border-bottom: 1px solid #e4e4e7;
        }
        .briefing-label {
            font-size: 7.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #3A54A5;
            margin-bottom: 6px;
        }
        .briefing p {
            margin: 0;
            font-size: 9.5pt;
            color: #27272a;
            line-height: 1.65;
        }

        /* Sections */
        .section {
            margin-bottom: 20px;
            page-break-inside: avoid;
        }
        .section-title {
            font-family: DejaVu Serif, Georgia, serif;
            font-size: 12pt;
            font-weight: bold;
            color: #09090b;
            margin: 0 0 3px 0;
        }
        .section-desc {
            font-size: 8.5pt;
            color: #52525b;
            margin: 0 0 9px 0;
        }

        /* Editorial Data Tables */
        .data-table {
            border-top: 1.5px solid #18181b;
            border-bottom: 1px solid #d4d4d8;
        }
        .data-table th {
            text-align: left;
            font-size: 7.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            color: #52525b;
            padding: 7px 8px;
            border-bottom: 1px solid #d4d4d8;
            background: #fafafa;
        }
        .data-table td {
            padding: 7px 8px;
            border-bottom: 1px solid #f4f4f5;
            font-size: 8.8pt;
            color: #27272a;
            vertical-align: middle;
        }
        .data-table tbody tr:last-child td {
            border-bottom: none;
        }
        .right { text-align: right; }
        .strong { font-weight: bold; color: #09090b; }
        .muted { color: #71717a; }
        .mono { font-family: DejaVu Sans Mono, monospace; font-size: 8pt; color: #52525b; }
        .status { font-size: 8pt; font-weight: bold; text-transform: capitalize; color: #18181b; }

        /* Proportional Bars */
        .bar-track {
            width: 100%;
            height: 5px;
            background: #f4f4f5;
        }
        .bar-fill {
            height: 5px;
            background: #3A54A5;
        }

        /* Two-column layout */
        .two-col {
            border-collapse: separate;
            border-spacing: 18px 0;
            margin: 0 -18px;
        }
        .two-col > tbody > tr > td {
            width: 50%;
            vertical-align: top;
        }

        /* Footer */
        .footer {
            margin-top: 22px;
            padding-top: 8px;
            border-top: 1px solid #d4d4d8;
            font-size: 8pt;
            color: #71717a;
        }
    </style>
</head>
<body>
    @php
        $dataset = $dataset ?? 'summary';
        $ribbon = $analytics['ribbon'];
        $currency = $analytics['currency'];
        $fmtMoney = fn ($amt, $curr = null) => ((($curr ?? $currency) === 'NGN') ? 'NGN ' : '$') . number_format((int) $amt);
        $funnelMax = max(collect($analytics['funnel'])->max('count') ?? 1, 1);

        $logoPath = public_path('pinpoint-logo.png');
        $logoBase64 = file_exists($logoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : null;

        $totalUsers = $ribbon['signups']['founders'] + $ribbon['signups']['investors'];
        $rangeLabel = match ($analytics['date_range']) {
            '7d' => 'the last 7 days',
            '30d' => 'the last 30 days',
            '90d' => 'the last 90 days',
            'ytd' => 'year to date',
            '12m' => 'the last 12 months',
            default => 'all recorded platform activity',
        };

        $titles = [
            'summary' => [
                'Executive Growth & Performance Report',
                'A consolidated review of platform acquisition, readiness conversion, revenue, and outreach.',
            ],
            'founders' => [
                'Founders & Readiness Pipeline Report',
                'Registered founder accounts, diagnostic readiness scores, plan tiers, and PARAGON audit progress.',
            ],
            'payments' => [
                'Payments & Revenue Ledger Report',
                'Itemized payment transactions, settlement status, plan distribution, and revenue collected.',
            ],
            'outreach' => [
                'Outreach & Inbound Inquiries Report',
                'Assessment applications, payment requests, and inbound contact inquiries with follow-up status.',
            ],
            'investors' => [
                'Investor Network & KYC Pipeline Report',
                'Registered investor accounts, KYC verification standing, account status, and dealflow interest.',
            ],
        ];
        [$reportTitle, $reportLead] = $titles[$dataset] ?? $titles['summary'];
    @endphp

    <!-- Masthead -->
    <table class="masthead">
        <tr>
            <td>
                @if($logoBase64)
                    <img src="{{ $logoBase64 }}" alt="Pinpoint" class="logo-img">
                @else
                    <div class="brand-fallback">Pinpoint</div>
                @endif
                <div class="brand-tagline">Investment Readiness &amp; Dealflow</div>
            </td>
            <td class="doc-meta">
                <div class="doc-kicker">Management Report</div>
                <div>Prepared {{ now()->format('d M Y, H:i') }}</div>
                <div>Scope: {{ ucfirst($rangeLabel) }} &middot; Currency: {{ $currency }}</div>
            </td>
        </tr>
    </table>

    <!-- Editorial Title & Lead -->
    <div class="title-block">
        <h1 class="report-title">{{ $reportTitle }}</h1>
        <p class="report-lead">{{ $reportLead }}</p>
    </div>

    <!-- Key Figures Strip -->
    <table class="figures-strip">
        <tr>
            <td>
                <div class="fig-label">Total Users</div>
                <div class="fig-val">{{ number_format($totalUsers) }}</div>
                <div class="fig-note">{{ $ribbon['signups']['founders'] }} founders &middot; {{ $ribbon['signups']['investors'] }} investors</div>
            </td>
            <td>
                <div class="fig-label">Paying Customers</div>
                <div class="fig-val">{{ number_format($ribbon['paid']['total']) }}</div>
                <div class="fig-note">{{ $ribbon['paid']['conversion_pct'] }}% of {{ number_format($ribbon['paid']['diagnostics_total']) }} scans</div>
            </td>
            <td>
                <div class="fig-label">Revenue ({{ $currency }})</div>
                <div class="fig-val">{{ $fmtMoney($ribbon['revenue']['total']) }}</div>
                <div class="fig-note">{{ $fmtMoney($ribbon['revenue']['this_month']) }} this month</div>
            </td>
            <td>
                <div class="fig-label">People Contacted</div>
                <div class="fig-val">{{ number_format($ribbon['contacted']['total']) }}</div>
                <div class="fig-note">{{ $ribbon['contacted']['scans'] }} scans &middot; {{ $ribbon['contacted']['inquiries'] }} inquiries &middot; {{ $ribbon['contacted']['calls'] }} calls</div>
            </td>
        </tr>
    </table>

    <!-- Narrative Briefing -->
    <div class="briefing">
        <div class="briefing-label">Executive Commentary</div>
        <p>
            Over {{ $rangeLabel }}, Pinpoint Launchpad recorded <strong>{{ number_format($totalUsers) }} registered users</strong>
            ({{ number_format($ribbon['signups']['founders']) }} founders and {{ number_format($ribbon['signups']['investors']) }} investors)
            alongside {{ number_format($ribbon['signups']['subscribers']) }} newsletter subscribers.
            Prospective founders completed <strong>{{ number_format($ribbon['paid']['diagnostics_total']) }} readiness self-scans</strong>,
            resulting in <strong>{{ number_format($ribbon['paid']['total']) }} paid engagements</strong>
            ({{ $ribbon['paid']['conversion_pct'] }}% scan-to-paid conversion) and
            <strong>{{ $fmtMoney($ribbon['revenue']['total']) }}</strong> in collected {{ $currency }} revenue
            ({{ $fmtMoney($ribbon['revenue']['this_month']) }} collected month-to-date).
            On the outreach front, the team has actively engaged <strong>{{ number_format($ribbon['contacted']['total']) }} contacts</strong>
            across self-scan follow-ups, inbound inquiries, and scheduled founder calls.
        </p>
    </div>

    @if($dataset === 'founders')
        <div class="section">
            <h2 class="section-title">Registered Founders &amp; Audit Pipeline ({{ count($records) }})</h2>
            <p class="section-desc">Individual founder accounts, readiness scores from completed diagnostics, selected service plans, and PARAGON audit progress.</p>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Company / Founder</th>
                        <th>Email</th>
                        <th>Sector</th>
                        <th class="right">Score</th>
                        <th>Plan</th>
                        <th>Audit Status</th>
                        <th>Joined</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $r)
                        <tr>
                            <td class="strong">{{ $r['company'] ?: $r['name'] }}</td>
                            <td>{{ $r['email'] }}</td>
                            <td>{{ $r['sector'] }}</td>
                            <td class="right strong">{{ $r['score'] ?? '—' }}</td>
                            <td>{{ $r['tier'] }}</td>
                            <td class="status">{{ str_replace('_', ' ', $r['audit_status']) }}</td>
                            <td class="muted">{{ $r['date'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="muted" style="text-align: center; padding: 16px;">No founder records found for this timeframe.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @elseif($dataset === 'payments')
        <div class="section">
            <h2 class="section-title">Payments &amp; Revenue Ledger ({{ count($records) }})</h2>
            <p class="section-desc">Itemized payment records across all tiers. Naira (NGN) and US Dollar (USD) amounts are reported in their original settlement currency.</p>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Customer Email</th>
                        <th>Plan</th>
                        <th class="right">Amount</th>
                        <th>Status</th>
                        <th>Reference</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $r)
                        <tr>
                            <td class="strong">{{ $r['email'] }}</td>
                            <td>{{ $r['tier'] }}</td>
                            <td class="right strong">{{ $fmtMoney($r['amount'], $r['currency']) }}</td>
                            <td class="status">{{ $r['status'] }}</td>
                            <td class="mono">{{ $r['reference'] }}</td>
                            <td class="muted">{{ $r['date'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted" style="text-align: center; padding: 16px;">No payment records found for this timeframe.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @elseif($dataset === 'outreach')
        <div class="section">
            <h2 class="section-title">Outreach &amp; Inbound Inquiries ({{ count($records) }})</h2>
            <p class="section-desc">Assessment applications, payment requests, and contact form submissions tracked for follow-up.</p>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Channel</th>
                        <th>Contact</th>
                        <th>Company</th>
                        <th>Email</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $r)
                        <tr>
                            <td>{{ $r['channel'] }}</td>
                            <td class="strong">{{ $r['name'] }}</td>
                            <td>{{ $r['company'] }}</td>
                            <td>{{ $r['email'] }}</td>
                            <td class="status">{{ $r['status'] }}</td>
                            <td class="muted">{{ $r['date'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted" style="text-align: center; padding: 16px;">No outreach records found for this timeframe.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @elseif($dataset === 'investors')
        <div class="section">
            <h2 class="section-title">Investor Pipeline ({{ count($records) }})</h2>
            <p class="section-desc">Registered investor accounts, KYC verification standing, account status, and dealflow interest activity.</p>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Investor Email</th>
                        <th>Account Status</th>
                        <th>KYC Status</th>
                        <th class="right">Interests</th>
                        <th>Joined</th>
                        <th>Last Login</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $r)
                        <tr>
                            <td class="strong">{{ $r['email'] }}</td>
                            <td class="status">{{ str_replace('_', ' ', $r['account_status']) }}</td>
                            <td class="status">{{ str_replace('_', ' ', $r['kyc_status']) }}</td>
                            <td class="right strong">{{ $r['interests_count'] }}</td>
                            <td class="muted">{{ $r['date'] }}</td>
                            <td class="muted">{{ $r['last_login'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted" style="text-align: center; padding: 16px;">No investor records found for this timeframe.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @else
        <div class="section">
            <h2 class="section-title">1. Ecosystem Conversion Funnel</h2>
            <p class="section-desc">Progression from initial readiness self-scan through founder onboarding, payment, audit completion, Spotlight publication, and investor interest.</p>
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 34%;">Stage</th>
                        <th style="width: 52%;">Relative Progression</th>
                        <th class="right" style="width: 14%;">Count</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($analytics['funnel'] as $step)
                        @php $pct = max((int) round(($step['count'] / $funnelMax) * 100), $step['count'] > 0 ? 3 : 0); @endphp
                        <tr>
                            <td class="strong">{{ $step['stage'] }}</td>
                            <td>
                                <div class="bar-track">
                                    <div class="bar-fill" style="width: {{ $pct }}%;"></div>
                                </div>
                            </td>
                            <td class="right strong">{{ number_format($step['count']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <table class="two-col">
            <tr>
                <td>
                    <div class="section">
                        <h2 class="section-title">2. Revenue by Plan ({{ $currency }})</h2>
                        <p class="section-desc">Paid customers and revenue contribution by service tier.</p>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Tier</th>
                                    <th class="right">Paid</th>
                                    <th class="right">Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($analytics['plan_mix'] as $tier)
                                    <tr>
                                        <td class="strong">{{ $tier['label'] }}</td>
                                        <td class="right">{{ number_format($tier['count']) }}</td>
                                        <td class="right strong">{{ $fmtMoney($tier['revenue']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </td>
                <td>
                    <div class="section">
                        <h2 class="section-title">3. Outreach &amp; Lead Status</h2>
                        <p class="section-desc">Follow-up standing across inquiries, PIA requests, and self-scans.</p>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Status</th>
                                    <th class="right">Count</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($analytics['outreach_breakdown'] as $row)
                                    <tr>
                                        <td class="strong">{{ $row['label'] }}</td>
                                        <td class="right strong">{{ number_format($row['value']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </td>
            </tr>
        </table>

        <table class="two-col">
            <tr>
                <td>
                    <div class="section">
                        <h2 class="section-title">4. Audience Composition</h2>
                        <p class="section-desc">Registered users and subscribers across the ecosystem.</p>
                        <table class="data-table">
                            <tbody>
                                @foreach($analytics['ecosystem_mix'] as $item)
                                    <tr>
                                        <td class="strong">{{ $item['label'] }}</td>
                                        <td class="right strong">{{ number_format($item['value']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </td>
                <td>
                    <div class="section">
                        <h2 class="section-title">5. Diagnostic Readiness Bands</h2>
                        <p class="section-desc">Score distribution across completed founder self-scans.</p>
                        <table class="data-table">
                            <tbody>
                                @foreach($analytics['score_bands'] as $band)
                                    <tr>
                                        <td class="strong">{{ $band['label'] }}</td>
                                        <td class="right strong">{{ number_format($band['value']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </td>
            </tr>
        </table>

        <div class="section">
            <h2 class="section-title">6. Six-Month Growth Trajectory</h2>
            <p class="section-desc">Monthly volume across self-scans, founder registrations, paid conversions, investor signups, and subscribers.</p>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Month</th>
                        <th class="right">Self-Scans</th>
                        <th class="right">Founders</th>
                        <th class="right">Paid</th>
                        <th class="right">Investors</th>
                        <th class="right">Subscribers</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($analytics['trajectory'] as $row)
                        <tr>
                            <td class="strong">{{ $row['month'] }}</td>
                            <td class="right">{{ number_format($row['diagnostics']) }}</td>
                            <td class="right">{{ number_format($row['founders']) }}</td>
                            <td class="right strong">{{ number_format($row['paid']) }}</td>
                            <td class="right">{{ number_format($row['investors']) }}</td>
                            <td class="right">{{ number_format($row['subscribers']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="footer">
        <table>
            <tr>
                <td>Confidential &mdash; Pinpoint Launchpad</td>
                <td class="right">Executive &amp; Operations Review &middot; {{ now()->format('d M Y') }}</td>
            </tr>
        </table>
    </div>
</body>
</html>

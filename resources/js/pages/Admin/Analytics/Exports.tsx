import { Icon } from '@iconify/react';

import AnalyticsShell, { AnalyticsCard } from '@/components/admin/AnalyticsShell';
import { type GrowthCurrency } from '@/components/admin/GrowthInsightsSection';

interface PageProps {
    date_range: string;
    currency: GrowthCurrency;
}

const DATASETS = [
    {
        id: 'summary',
        title: 'Executive Growth Summary',
        description: 'Key metrics, conversion funnel, plan mix, readiness bands, and 6-month trajectory.',
    },
    {
        id: 'founders',
        title: 'Founders & Signups',
        description: 'Registered founder accounts, company names, diagnostic scores, and audit status.',
    },
    {
        id: 'payments',
        title: 'Payments & Revenue',
        description: 'Transaction ledger with plan tier, amount, currency, Paystack reference, and status.',
    },
    {
        id: 'outreach',
        title: 'Outreach & Inquiries',
        description: 'Payment requests, assessment applications, and contact form submissions.',
    },
    {
        id: 'investors',
        title: 'Investor Pipeline',
        description: 'Investor accounts, KYC verification status, and submitted deal interests.',
    },
];

export default function ReportExports({ date_range, currency }: PageProps) {
    const pdfUrl = (dataset: string) =>
        `/admin/growth/export-pdf?dataset=${encodeURIComponent(dataset)}&date_range=${encodeURIComponent(date_range)}&currency=${encodeURIComponent(currency)}`;

    return (
        <AnalyticsShell
            title="Report exports"
            subtitle="Download formatted Pinpoint PDF management reports for leadership and board reviews"
            activeTab="exports"
            dateRange={date_range}
            currency={currency}
        >
            <AnalyticsCard>
                <div className="border-b border-zinc-100 px-6 py-4">
                    <h2 className="text-[15px] font-semibold text-zinc-950">PDF reports</h2>
                    <p className="mt-0.5 text-[12px] text-zinc-500">
                        All PDF downloads respect your active timeframe ({date_range.toUpperCase()}) and currency ({currency}) filters and are logged in Activity Logs.
                    </p>
                </div>
                <div className="divide-y divide-zinc-100">
                    {DATASETS.map((ds) => (
                        <div key={ds.id} className="flex flex-col justify-between gap-4 px-6 py-4 sm:flex-row sm:items-center">
                            <div>
                                <p className="text-[14px] font-semibold text-zinc-950">{ds.title}</p>
                                <p className="mt-0.5 text-[12.5px] text-zinc-500">{ds.description}</p>
                            </div>
                            <a
                                href={pdfUrl(ds.id)}
                                className="inline-flex shrink-0 items-center gap-1.5 rounded-lg bg-[#3A54A5] px-3.5 py-2 text-[12.5px] font-semibold text-white transition-colors hover:bg-[#2D4182]"
                            >
                                <Icon icon="solar:document-text-linear" className="size-4" />
                                Download PDF
                            </a>
                        </div>
                    ))}
                </div>
            </AnalyticsCard>
        </AnalyticsShell>
    );
}

import { Head, Link, router } from '@inertiajs/react';
import { type ReactNode } from 'react';

import { GrowthExportMenu, type GrowthCurrency } from '@/components/admin/GrowthInsightsSection';
import AdminLayout from '@/layouts/admin-layout';
import { cn } from '@/lib/utils';

export type AnalyticsDateRange = 'all' | '7d' | '30d' | '90d' | 'ytd' | '12m';

const DATE_RANGES: { key: AnalyticsDateRange; label: string }[] = [
    { key: 'all', label: 'All' },
    { key: '7d', label: '7d' },
    { key: '30d', label: '30d' },
    { key: '90d', label: '90d' },
    { key: 'ytd', label: 'YTD' },
    { key: '12m', label: '12m' },
];

const ANALYTICS_TABS = [
    { id: 'growth', label: 'Growth', href: '/admin/analytics/growth' },
    { id: 'users', label: 'Users', href: '/admin/analytics/users' },
    { id: 'financial', label: 'Financial', href: '/admin/analytics/financial' },
    { id: 'founders', label: 'Founders', href: '/admin/analytics/founders' },
    { id: 'outreach', label: 'Outreach', href: '/admin/analytics/outreach' },
    { id: 'exports', label: 'Exports', href: '/admin/analytics/exports' },
] as const;

export type AnalyticsTabId = (typeof ANALYTICS_TABS)[number]['id'];

export function AnalyticsCard({ children, className }: { children: ReactNode; className?: string }) {
    return (
        <div className={cn('overflow-hidden rounded-xl border border-zinc-200/70 bg-white shadow-[0_4px_24px_-8px_rgba(15,23,42,0.08)]', className)}>
            {children}
        </div>
    );
}

export default function AnalyticsShell({
    title,
    subtitle,
    activeTab,
    dateRange,
    currency,
    children,
}: {
    title: string;
    subtitle: string;
    activeTab: AnalyticsTabId;
    dateRange: string;
    currency: GrowthCurrency;
    children: ReactNode;
}) {
    const currentTab = ANALYTICS_TABS.find((t) => t.id === activeTab) ?? ANALYTICS_TABS[0];

    const navigateParams = (next: { date_range?: string; currency?: GrowthCurrency }) => {
        router.get(
            currentTab.href,
            {
                date_range: next.date_range ?? dateRange,
                currency: next.currency ?? currency,
            },
            { preserveScroll: true, preserveState: true },
        );
    };

    return (
        <AdminLayout>
            <Head title={`${title} — Analytics`} />

            <div className="flex h-full min-h-0 flex-1 flex-col overflow-hidden rounded-3xl bg-[#F4F6FA] shadow-xs">
                <div className="no-scrollbar flex-1 overflow-y-auto px-5 py-6 sm:px-8 sm:py-8 lg:px-10 lg:py-9">
                    <div className="mb-5 flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <p className="text-[11px] font-semibold tracking-wider text-zinc-400 uppercase">Analytics &amp; Reports</p>
                            <h1 className="mt-1 text-[1.75rem] leading-tight font-semibold tracking-tight text-zinc-950 sm:text-[2rem]">
                                {title}
                            </h1>
                            <p className="mt-1 text-[14px] font-medium text-zinc-500">{subtitle}</p>
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            <div
                                className="flex shrink-0 items-center gap-1 overflow-x-auto rounded-xl border border-zinc-200/70 bg-white p-1 shadow-[0_4px_24px_-8px_rgba(15,23,42,0.08)]"
                                role="group"
                                aria-label="Timeframe"
                            >
                                {DATE_RANGES.map(({ key, label }) => (
                                    <button
                                        key={key}
                                        type="button"
                                        onClick={() => navigateParams({ date_range: key })}
                                        className={cn(
                                            'shrink-0 rounded-lg px-2.5 py-1.5 text-[12px] font-medium transition-all duration-150',
                                            dateRange === key
                                                ? 'bg-[#F4F6FA] font-semibold text-zinc-950'
                                                : 'text-zinc-500 hover:bg-zinc-50 hover:text-zinc-900',
                                        )}
                                    >
                                        {label}
                                    </button>
                                ))}
                            </div>

                            <div
                                className="flex shrink-0 items-center gap-1 rounded-xl border border-zinc-200/70 bg-white p-1 shadow-[0_4px_24px_-8px_rgba(15,23,42,0.08)]"
                                role="group"
                                aria-label="Currency"
                            >
                                {(['NGN', 'USD'] as const).map((c) => (
                                    <button
                                        key={c}
                                        type="button"
                                        onClick={() => navigateParams({ currency: c })}
                                        className={cn(
                                            'shrink-0 rounded-lg px-2.5 py-1.5 text-[12px] font-medium transition-all duration-150',
                                            currency === c
                                                ? 'bg-[#F4F6FA] font-semibold text-zinc-950'
                                                : 'text-zinc-500 hover:bg-zinc-50 hover:text-zinc-900',
                                        )}
                                    >
                                        {c}
                                    </button>
                                ))}
                            </div>

                            <GrowthExportMenu dateRange={dateRange} currency={currency} />
                        </div>
                    </div>

                    {/* Consistent Analytics Navigation Strip */}
                    <div className="mb-6 flex items-center gap-1 overflow-x-auto border-b border-zinc-200/80 pb-2">
                        {ANALYTICS_TABS.map((tab) => {
                            const active = tab.id === activeTab;
                            return (
                                <Link
                                    key={tab.id}
                                    href={`${tab.href}?date_range=${encodeURIComponent(dateRange)}&currency=${encodeURIComponent(currency)}`}
                                    className={cn(
                                        'shrink-0 rounded-lg px-3 py-1.5 text-[13px] font-medium transition-colors',
                                        active
                                            ? 'bg-white font-semibold text-zinc-950 shadow-2xs'
                                            : 'text-zinc-500 hover:bg-white/60 hover:text-zinc-900',
                                    )}
                                >
                                    {tab.label}
                                </Link>
                            );
                        })}
                    </div>

                    {children}
                </div>
            </div>
        </AdminLayout>
    );
}

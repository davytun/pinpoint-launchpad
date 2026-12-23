import { useState } from 'react';
import { Area, AreaChart, CartesianGrid, Cell, Bar, BarChart, XAxis, YAxis } from 'recharts';

import AnalyticsShell, { AnalyticsCard } from '@/components/admin/AnalyticsShell';
import { DonutBreakdownCard, formatGrowthCurrency, type GrowthCurrency } from '@/components/admin/GrowthInsightsSection';
import { ChartContainer, ChartTooltip, ChartTooltipContent, type ChartConfig } from '@/components/ui/chart';

interface TransactionRow {
    id: number;
    email: string;
    tier: string;
    amount: number;
    currency: string;
    status: string;
    reference: string;
    date: string | null;
}

interface PageProps {
    date_range: string;
    currency: GrowthCurrency;
    summary: {
        total_revenue: number;
        this_month: number;
        last_month: number;
        paid_count: number;
        pending_count: number;
        failed_count: number;
        refunded_count: number;
    };
    plan_mix: { label: string; count: number; revenue: number; color: string }[];
    status_breakdown: { label: string; count: number; amount: number; color: string }[];
    monthly_revenue: { month: string; revenue: number }[];
    transactions: TransactionRow[];
}

const revConfig: ChartConfig = {
    revenue: { label: 'Revenue', color: '#3A54A5' },
};

const statusConfig: ChartConfig = {
    count: { label: 'Payments', color: '#3A54A5' },
};

export default function FinancialAnalytics({
    date_range,
    currency,
    summary,
    plan_mix,
    status_breakdown,
    monthly_revenue,
    transactions,
}: PageProps) {
    const [statusFilter, setStatusFilter] = useState<string>('all');

    const totalPlanCount = plan_mix.reduce((s, p) => s + p.count, 0);
    const filtered = transactions.filter((t) => statusFilter === 'all' || t.status === statusFilter);

    return (
        <AnalyticsShell
            title="Financial analytics"
            subtitle="Revenue collected, payment outcomes, monthly trends, and plan breakdown"
            activeTab="financial"
            dateRange={date_range}
            currency={currency}
        >
            <AnalyticsCard className="mb-6">
                <div className="grid grid-cols-2 divide-y divide-zinc-100 sm:grid-cols-4 sm:divide-x sm:divide-y-0">
                    <div className="p-5">
                        <p className="text-[11px] font-semibold tracking-wide text-zinc-500 uppercase">Revenue collected</p>
                        <p className="mt-2 text-[24px] font-semibold text-zinc-950 tabular-nums">
                            {formatGrowthCurrency(summary.total_revenue, currency)}
                        </p>
                        <p className="mt-1 text-[11.5px] text-zinc-500">{summary.paid_count} successful payments</p>
                    </div>
                    <div className="p-5">
                        <p className="text-[11px] font-semibold tracking-wide text-zinc-500 uppercase">This month</p>
                        <p className="mt-2 text-[24px] font-semibold text-zinc-950 tabular-nums">
                            {formatGrowthCurrency(summary.this_month, currency)}
                        </p>
                        <p className="mt-1 text-[11.5px] text-zinc-500">
                            Last mo: {formatGrowthCurrency(summary.last_month, currency)}
                        </p>
                    </div>
                    <div className="p-5">
                        <p className="text-[11px] font-semibold tracking-wide text-zinc-500 uppercase">Pending payments</p>
                        <p className="mt-2 text-[24px] font-semibold text-amber-600 tabular-nums">{summary.pending_count}</p>
                        <p className="mt-1 text-[11.5px] text-zinc-500">Awaiting settlement</p>
                    </div>
                    <div className="p-5">
                        <p className="text-[11px] font-semibold tracking-wide text-zinc-500 uppercase">Failed / Refunded</p>
                        <p className="mt-2 text-[24px] font-semibold text-zinc-950 tabular-nums">
                            {summary.failed_count} <span className="text-[14px] font-normal text-zinc-400">/ {summary.refunded_count}</span>
                        </p>
                        <p className="mt-1 text-[11.5px] text-zinc-500">Unsuccessful or reversed</p>
                    </div>
                </div>
            </AnalyticsCard>

            <div className="mb-6 grid grid-cols-1 gap-4 lg:grid-cols-3">
                <AnalyticsCard className="p-5 sm:p-6 lg:col-span-2">
                    <div className="mb-4">
                        <h2 className="text-[15px] font-semibold text-zinc-950">Revenue trend ({currency})</h2>
                        <p className="mt-0.5 text-[12px] text-zinc-500">Collected revenue over the last 6 months</p>
                    </div>
                    <ChartContainer config={revConfig} className="h-[220px] w-full">
                        <AreaChart data={monthly_revenue}>
                            <CartesianGrid strokeDasharray="3 3" vertical={false} stroke="#E4E4E7" opacity={0.5} />
                            <XAxis dataKey="month" tick={{ fill: '#71717A', fontSize: 11 }} axisLine={false} tickLine={false} />
                            <YAxis hide />
                            <ChartTooltip content={<ChartTooltipContent formatter={(v) => formatGrowthCurrency(Number(v), currency)} />} />
                            <Area type="linear" dataKey="revenue" stroke="#3A54A5" strokeWidth={2} fill="#3A54A5" fillOpacity={0.1} />
                        </AreaChart>
                    </ChartContainer>
                </AnalyticsCard>

                <div className="flex flex-col gap-4">
                    <DonutBreakdownCard
                        title="Revenue by plan"
                        subtitle={`Tier mix (${currency})`}
                        centerValue={totalPlanCount}
                        centerLabel="Paid"
                        items={plan_mix.map((p) => ({
                            label: p.label,
                            value: p.count,
                            color: p.color,
                            extra: formatGrowthCurrency(p.revenue, currency),
                        }))}
                        formatRight={(item) => (
                            <span>
                                {item.value} <span className="ml-1 text-[11px] font-normal text-zinc-400">{item.extra}</span>
                            </span>
                        )}
                    />

                    <AnalyticsCard className="p-5">
                        <h2 className="mb-3 text-[14px] font-semibold text-zinc-950">Payment outcomes</h2>
                        <ChartContainer config={statusConfig} className="h-32 w-full">
                            <BarChart data={status_breakdown} barCategoryGap="36%">
                                <CartesianGrid vertical={false} stroke="#E4E4E7" opacity={0.5} />
                                <XAxis dataKey="label" tick={{ fill: '#71717A', fontSize: 11 }} axisLine={false} tickLine={false} />
                                <YAxis hide />
                                <ChartTooltip content={<ChartTooltipContent hideLabel />} />
                                <Bar dataKey="count" radius={[4, 4, 0, 0]}>
                                    {status_breakdown.map((entry, i) => (
                                        <Cell key={i} fill={entry.color} />
                                    ))}
                                </Bar>
                            </BarChart>
                        </ChartContainer>
                    </AnalyticsCard>
                </div>
            </div>

            <AnalyticsCard>
                <div className="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-100 px-5 py-4">
                    <div>
                        <h2 className="text-[15px] font-semibold text-zinc-950">Transactions ({currency})</h2>
                        <p className="mt-0.5 text-[12px] text-zinc-500">Filter by payment status</p>
                    </div>
                    <div className="flex items-center gap-1 rounded-lg bg-[#F4F6FA] p-0.5">
                        {(['all', 'paid', 'pending', 'failed', 'refunded'] as const).map((s) => (
                            <button
                                key={s}
                                type="button"
                                onClick={() => setStatusFilter(s)}
                                className={`rounded-md px-2.5 py-1 text-[11.5px] font-medium capitalize ${statusFilter === s ? 'bg-white font-semibold text-zinc-950 shadow-2xs' : 'text-zinc-500'}`}
                            >
                                {s}
                            </button>
                        ))}
                    </div>
                </div>
                {filtered.length === 0 ? (
                    <div className="px-5 py-10 text-center text-[13px] text-zinc-500">No payments match this filter.</div>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-[12.5px]">
                            <thead className="border-b border-zinc-100 bg-zinc-50/60">
                                <tr>
                                    {['Customer', 'Plan', 'Amount', 'Status', 'Reference', 'Date'].map((h) => (
                                        <th key={h} className="px-5 py-3 text-[11px] font-semibold tracking-wider text-zinc-500 uppercase">
                                            {h}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-zinc-100">
                                {filtered.map((tx) => (
                                    <tr key={tx.id} className="hover:bg-[#FAFBFD]">
                                        <td className="px-5 py-3 font-semibold text-zinc-950">{tx.email}</td>
                                        <td className="px-5 py-3 text-zinc-700">{tx.tier}</td>
                                        <td className="px-5 py-3 font-semibold text-zinc-950 tabular-nums">
                                            {formatGrowthCurrency(tx.amount, currency)}
                                        </td>
                                        <td className="px-5 py-3 capitalize text-zinc-600">{tx.status}</td>
                                        <td className="px-5 py-3 font-mono text-[11.5px] text-zinc-500">{tx.reference}</td>
                                        <td className="px-5 py-3 text-zinc-600">{tx.date ?? '—'}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </AnalyticsCard>
        </AnalyticsShell>
    );
}

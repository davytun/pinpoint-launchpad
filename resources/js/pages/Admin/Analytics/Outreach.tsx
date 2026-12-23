import { useState } from 'react';
import { Bar, BarChart, CartesianGrid, Cell, XAxis, YAxis } from 'recharts';

import AnalyticsShell, { AnalyticsCard } from '@/components/admin/AnalyticsShell';
import { DonutBreakdownCard, type GrowthCurrency } from '@/components/admin/GrowthInsightsSection';
import { ChartContainer, ChartTooltip, ChartTooltipContent, type ChartConfig } from '@/components/ui/chart';

interface LeadRow {
    id: number;
    channel: string;
    name: string;
    company: string;
    email: string;
    status: string;
    date: string | null;
}

interface PageProps {
    date_range: string;
    currency: GrowthCurrency;
    summary: {
        total_leads: number;
        contacted_total: number;
        converted: number;
        calls_scheduled: number;
    };
    outreach_breakdown: { label: string; value: number; color: string }[];
    channels: { label: string; count: number; color: string }[];
    recent_leads: LeadRow[];
}

const channelConfig: ChartConfig = {
    count: { label: 'Leads', color: '#3A54A5' },
};

export default function OutreachAnalytics({
    date_range,
    currency,
    summary,
    outreach_breakdown,
    channels,
    recent_leads,
}: PageProps) {
    const [statusFilter, setStatusFilter] = useState<'all' | 'pending' | 'contacted' | 'converted'>('all');
    const outreachTotal = outreach_breakdown.reduce((s, o) => s + o.value, 0);

    const filtered = recent_leads.filter((l) => statusFilter === 'all' || l.status === statusFilter);

    return (
        <AnalyticsShell
            title="Outreach analytics"
            subtitle="People contacted, contact channels, follow-up progress, and conversion outcomes"
            activeTab="outreach"
            dateRange={date_range}
            currency={currency}
        >
            <AnalyticsCard className="mb-6">
                <div className="grid grid-cols-2 divide-y divide-zinc-100 sm:grid-cols-4 sm:divide-x sm:divide-y-0">
                    <div className="p-5">
                        <p className="text-[11px] font-semibold tracking-wide text-zinc-500 uppercase">Total inquiries</p>
                        <p className="mt-2 text-[24px] font-semibold text-zinc-950 tabular-nums">{summary.total_leads}</p>
                        <p className="mt-1 text-[11.5px] text-zinc-500">Assessments, PIA &amp; contact form</p>
                    </div>
                    <div className="p-5">
                        <p className="text-[11px] font-semibold tracking-wide text-zinc-500 uppercase">People contacted</p>
                        <p className="mt-2 text-[24px] font-semibold text-zinc-950 tabular-nums">{summary.contacted_total}</p>
                        <p className="mt-1 text-[11.5px] text-zinc-500">Active outreach touchpoints</p>
                    </div>
                    <div className="p-5">
                        <p className="text-[11px] font-semibold tracking-wide text-zinc-500 uppercase">Converted</p>
                        <p className="mt-2 text-[24px] font-semibold text-emerald-600 tabular-nums">{summary.converted}</p>
                        <p className="mt-1 text-[11.5px] text-zinc-500">Moved to paid / approved</p>
                    </div>
                    <div className="p-5">
                        <p className="text-[11px] font-semibold tracking-wide text-zinc-500 uppercase">Scheduled calls</p>
                        <p className="mt-2 text-[24px] font-semibold text-zinc-950 tabular-nums">{summary.calls_scheduled}</p>
                        <p className="mt-1 text-[11.5px] text-zinc-500">Founder-investor calls</p>
                    </div>
                </div>
            </AnalyticsCard>

            <div className="mb-6 grid grid-cols-1 gap-4 lg:grid-cols-3">
                <AnalyticsCard className="p-5 sm:p-6 lg:col-span-2">
                    <div className="mb-4">
                        <h2 className="text-[15px] font-semibold text-zinc-950">Outreach channels</h2>
                        <p className="mt-0.5 text-[12px] text-zinc-500">Volume by source and engagement channel</p>
                    </div>
                    <ChartContainer config={channelConfig} className="h-[220px] w-full">
                        <BarChart data={channels} barCategoryGap="36%">
                            <CartesianGrid vertical={false} stroke="#E4E4E7" opacity={0.5} />
                            <XAxis dataKey="label" tick={{ fill: '#71717A', fontSize: 10.5 }} axisLine={false} tickLine={false} />
                            <YAxis hide />
                            <ChartTooltip content={<ChartTooltipContent hideLabel />} />
                            <Bar dataKey="count" radius={[5, 5, 0, 0]}>
                                {channels.map((entry, i) => (
                                    <Cell key={i} fill={entry.color} />
                                ))}
                            </Bar>
                        </BarChart>
                    </ChartContainer>
                </AnalyticsCard>

                <DonutBreakdownCard
                    title="Follow-up outcomes"
                    subtitle="Status across leads & scans"
                    centerValue={outreachTotal}
                    centerLabel="Leads"
                    items={outreach_breakdown}
                    formatRight={(item) => {
                        const pct = outreachTotal > 0 ? Math.round((item.value / outreachTotal) * 100) : 0;
                        return (
                            <span>
                                {item.value} <span className="ml-1 text-[11px] font-normal text-zinc-400">{pct}%</span>
                            </span>
                        );
                    }}
                />
            </div>

            <AnalyticsCard>
                <div className="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-100 px-5 py-4">
                    <div>
                        <h2 className="text-[15px] font-semibold text-zinc-950">Recent inquiries &amp; follow-ups</h2>
                        <p className="mt-0.5 text-[12px] text-zinc-500">Filter by outreach status</p>
                    </div>
                    <div className="flex items-center gap-1 rounded-lg bg-[#F4F6FA] p-0.5">
                        {(['all', 'pending', 'contacted', 'converted'] as const).map((s) => (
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
                    <div className="px-5 py-10 text-center text-[13px] text-zinc-500">No leads match this status.</div>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-[12.5px]">
                            <thead className="border-b border-zinc-100 bg-zinc-50/60">
                                <tr>
                                    {['Contact', 'Company', 'Channel', 'Status', 'Date'].map((h) => (
                                        <th key={h} className="px-5 py-3 text-[11px] font-semibold tracking-wider text-zinc-500 uppercase">
                                            {h}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-zinc-100">
                                {filtered.map((l) => (
                                    <tr key={l.id} className="hover:bg-[#FAFBFD]">
                                        <td className="px-5 py-3">
                                            <p className="font-semibold text-zinc-950">{l.name}</p>
                                            <p className="text-[11.5px] text-zinc-500">{l.email}</p>
                                        </td>
                                        <td className="px-5 py-3 text-zinc-700">{l.company}</td>
                                        <td className="px-5 py-3 text-zinc-600">{l.channel}</td>
                                        <td className="px-5 py-3 capitalize text-zinc-600">{l.status}</td>
                                        <td className="px-5 py-3 text-zinc-600">{l.date ?? '—'}</td>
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

import { useState } from 'react';
import { Bar, BarChart, CartesianGrid, XAxis, YAxis } from 'recharts';

import AnalyticsShell, { AnalyticsCard } from '@/components/admin/AnalyticsShell';
import { DonutBreakdownCard, type GrowthCurrency } from '@/components/admin/GrowthInsightsSection';
import { ChartContainer, ChartTooltip, ChartTooltipContent, type ChartConfig } from '@/components/ui/chart';

interface UserRow {
    id: number | string;
    name: string;
    company: string;
    email: string;
    type: 'Founder' | 'Investor';
    status: string;
    score: number | null;
    joined_at: string | null;
    last_login: string;
}

interface PageProps {
    date_range: string;
    currency: GrowthCurrency;
    summary: {
        founders: number;
        investors: number;
        subscribers: number;
        diagnostics: number;
        active_30d: number;
        active_founders: number;
        active_investors: number;
    };
    ecosystem_mix: { label: string; value: number; color: string }[];
    trajectory: { short_month: string; founders: number; investors: number; subscribers: number }[];
    recent_users: UserRow[];
}

const regChartConfig: ChartConfig = {
    founders: { label: 'Founders', color: '#3A54A5' },
    investors: { label: 'Investors', color: '#10B981' },
    subscribers: { label: 'Subscribers', color: '#8B5CF6' },
};

export default function UsersAnalytics({ date_range, currency, summary, ecosystem_mix, trajectory, recent_users }: PageProps) {
    const [search, setSearch] = useState('');
    const [typeFilter, setTypeFilter] = useState<'All' | 'Founder' | 'Investor'>('All');

    const totalAudience = ecosystem_mix.reduce((s, e) => s + e.value, 0);

    const filtered = recent_users.filter((u) => {
        if (typeFilter !== 'All' && u.type !== typeFilter) return false;
        if (!search.trim()) return true;
        const q = search.toLowerCase();
        return u.name.toLowerCase().includes(q) || u.company.toLowerCase().includes(q) || u.email.toLowerCase().includes(q);
    });

    return (
        <AnalyticsShell
            title="User analytics"
            subtitle="Founder & investor registrations, audience composition, assessment participation, and activity"
            activeTab="users"
            dateRange={date_range}
            currency={currency}
        >
            <AnalyticsCard className="mb-6">
                <div className="grid grid-cols-2 divide-y divide-zinc-100 sm:grid-cols-4 sm:divide-x sm:divide-y-0">
                    <div className="p-5">
                        <p className="text-[11px] font-semibold tracking-wide text-zinc-500 uppercase">Founders</p>
                        <p className="mt-2 text-[24px] font-semibold text-zinc-950 tabular-nums">{summary.founders}</p>
                        <p className="mt-1 text-[11.5px] text-zinc-500">{summary.active_founders} active (30d)</p>
                    </div>
                    <div className="p-5">
                        <p className="text-[11px] font-semibold tracking-wide text-zinc-500 uppercase">Investors</p>
                        <p className="mt-2 text-[24px] font-semibold text-zinc-950 tabular-nums">{summary.investors}</p>
                        <p className="mt-1 text-[11.5px] text-zinc-500">{summary.active_investors} active (30d)</p>
                    </div>
                    <div className="p-5">
                        <p className="text-[11px] font-semibold tracking-wide text-zinc-500 uppercase">Assessment scans</p>
                        <p className="mt-2 text-[24px] font-semibold text-zinc-950 tabular-nums">{summary.diagnostics}</p>
                        <p className="mt-1 text-[11.5px] text-zinc-500">Completed self-scans</p>
                    </div>
                    <div className="p-5">
                        <p className="text-[11px] font-semibold tracking-wide text-zinc-500 uppercase">Subscribers</p>
                        <p className="mt-2 text-[24px] font-semibold text-zinc-950 tabular-nums">{summary.subscribers}</p>
                        <p className="mt-1 text-[11.5px] text-zinc-500">Newsletter audience</p>
                    </div>
                </div>
            </AnalyticsCard>

            <div className="mb-6 grid grid-cols-1 gap-4 lg:grid-cols-3">
                <AnalyticsCard className="p-5 sm:p-6 lg:col-span-2">
                    <div className="mb-4">
                        <h2 className="text-[15px] font-semibold text-zinc-950">Monthly registrations</h2>
                        <p className="mt-0.5 text-[12px] text-zinc-500">Founders, investors, and newsletter subscribers over the last 6 months</p>
                    </div>
                    <ChartContainer config={regChartConfig} className="h-[220px] w-full">
                        <BarChart data={trajectory} barGap={4}>
                            <CartesianGrid strokeDasharray="3 3" vertical={false} stroke="#E4E4E7" opacity={0.5} />
                            <XAxis dataKey="short_month" tick={{ fill: '#71717A', fontSize: 11 }} axisLine={false} tickLine={false} />
                            <YAxis hide />
                            <ChartTooltip content={<ChartTooltipContent />} />
                            <Bar dataKey="founders" fill="#3A54A5" radius={[4, 4, 0, 0]} />
                            <Bar dataKey="investors" fill="#10B981" radius={[4, 4, 0, 0]} />
                            <Bar dataKey="subscribers" fill="#8B5CF6" radius={[4, 4, 0, 0]} />
                        </BarChart>
                    </ChartContainer>
                </AnalyticsCard>

                <DonutBreakdownCard
                    title="User distribution"
                    subtitle="Platform audience composition"
                    centerValue={totalAudience}
                    centerLabel="Total"
                    items={ecosystem_mix}
                    formatRight={(item) => {
                        const pct = totalAudience > 0 ? Math.round((item.value / totalAudience) * 100) : 0;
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
                        <h2 className="text-[15px] font-semibold text-zinc-950">Recent registered users</h2>
                        <p className="mt-0.5 text-[12px] text-zinc-500">Filter by role or search by name, company, or email</p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <input
                            type="search"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Search users..."
                            className="rounded-lg border border-zinc-200 bg-white px-3 py-1.5 text-[12.5px] text-zinc-900 placeholder:text-zinc-400 focus:border-[#3A54A5] focus:outline-none"
                        />
                        <div className="flex items-center gap-1 rounded-lg bg-[#F4F6FA] p-0.5">
                            {(['All', 'Founder', 'Investor'] as const).map((t) => (
                                <button
                                    key={t}
                                    type="button"
                                    onClick={() => setTypeFilter(t)}
                                    className={`rounded-md px-2.5 py-1 text-[11.5px] font-medium ${typeFilter === t ? 'bg-white font-semibold text-zinc-950 shadow-2xs' : 'text-zinc-500'}`}
                                >
                                    {t}
                                </button>
                            ))}
                        </div>
                    </div>
                </div>
                {filtered.length === 0 ? (
                    <div className="px-5 py-10 text-center text-[13px] text-zinc-500">No users match your filter.</div>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-[12.5px]">
                            <thead className="border-b border-zinc-100 bg-zinc-50/60">
                                <tr>
                                    {['Name / Email', 'Role', 'Status', 'Score', 'Joined', 'Last active'].map((h) => (
                                        <th key={h} className="px-5 py-3 text-[11px] font-semibold tracking-wider text-zinc-500 uppercase">
                                            {h}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-zinc-100">
                                {filtered.map((u) => (
                                    <tr key={`${u.type}-${u.id}`} className="hover:bg-[#FAFBFD]">
                                        <td className="px-5 py-3">
                                            <p className="font-semibold text-zinc-950">{u.company || u.name}</p>
                                            <p className="text-[11.5px] text-zinc-500">{u.email}</p>
                                        </td>
                                        <td className="px-5 py-3 font-medium text-zinc-700">{u.type}</td>
                                        <td className="px-5 py-3 capitalize text-zinc-600">{u.status.replace('_', ' ')}</td>
                                        <td className="px-5 py-3 font-semibold text-zinc-900 tabular-nums">{u.score ?? '—'}</td>
                                        <td className="px-5 py-3 text-zinc-600">{u.joined_at ?? '—'}</td>
                                        <td className="px-5 py-3 text-zinc-500">{u.last_login}</td>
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

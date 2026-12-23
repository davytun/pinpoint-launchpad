import { Icon } from '@iconify/react';
import { useState } from 'react';
import { Area, AreaChart, Bar, BarChart, CartesianGrid, Cell, Pie, PieChart, XAxis, YAxis } from 'recharts';

import { ChartContainer, ChartTooltip, ChartTooltipContent, type ChartConfig } from '@/components/ui/chart';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { cn } from '@/lib/utils';

export type GrowthCurrency = 'NGN' | 'USD';

export interface GrowthData {
    date_range: string;
    currency: GrowthCurrency;
    ribbon: {
        signups: {
            total: number;
            founders: number;
            investors: number;
            subscribers: number;
            this_month: number;
            change_pct: number | null;
        };
        paid: {
            total: number;
            diagnostics_total: number;
            conversion_pct: number;
            this_month: number;
            change_pct: number | null;
        };
        revenue: {
            total: number;
            this_month: number;
            change_pct: number | null;
        };
        contacted: {
            total: number;
            scans: number;
            inquiries: number;
            calls: number;
            this_month: number;
            change_pct: number | null;
        };
    };
    trajectory: {
        month: string;
        short_month: string;
        diagnostics: number;
        founders: number;
        investors: number;
        subscribers: number;
        paid: number;
    }[];
    funnel: { stage: string; count: number; color: string }[];
    plan_mix: { label: string; count: number; revenue: number; color: string }[];
    outreach_breakdown: { label: string; value: number; color: string }[];
    ecosystem_mix: { label: string; value: number; color: string }[];
    score_bands: { label: string; value: number; color: string }[];
    top_sectors: { name: string; count: number }[];
    top_countries: { name: string; count: number }[];
}

const EXPORT_DATASETS = [
    { id: 'summary', label: 'Executive summary', hint: 'KPIs, funnel & plan mix' },
    { id: 'founders', label: 'Founders & signups', hint: 'Accounts, scores & audit state' },
    { id: 'payments', label: 'Payments & revenue', hint: 'Transactions by tier & currency' },
    { id: 'outreach', label: 'Outreach & leads', hint: 'PIA, assessments & contact forms' },
    { id: 'investors', label: 'Investor pipeline', hint: 'KYC status & deal interests' },
];

const TRAJECTORY_SERIES = [
    { key: 'diagnostics', label: 'Self-scans', color: '#3A54A5' },
    { key: 'founders', label: 'Founders', color: '#0EA5E9' },
    { key: 'paid', label: 'Paid', color: '#10B981' },
    { key: 'investors', label: 'Investors', color: '#F59E0B' },
] as const;

const trajectoryConfig: ChartConfig = {
    diagnostics: { label: 'Self-scans', color: '#3A54A5' },
    founders: { label: 'Founders', color: '#0EA5E9' },
    paid: { label: 'Paid', color: '#10B981' },
    investors: { label: 'Investors', color: '#F59E0B' },
};

const scoreBandConfig: ChartConfig = {
    value: { label: 'Diagnostics', color: '#3A54A5' },
};

function fmtCurrency(amount: number, currency: GrowthCurrency): string {
    return new Intl.NumberFormat(currency === 'NGN' ? 'en-NG' : 'en-US', {
        style: 'currency',
        currency,
        maximumFractionDigits: 0,
    }).format(amount);
}

function fmtNum(n: number): string {
    return new Intl.NumberFormat('en-US').format(n);
}

function CardShell({ children, className }: { children: React.ReactNode; className?: string }) {
    return (
        <div className={cn('overflow-hidden rounded-xl border border-zinc-200/70 bg-white shadow-[0_4px_24px_-8px_rgba(15,23,42,0.08)]', className)}>
            {children}
        </div>
    );
}

export function GrowthExportMenu({ dateRange, currency }: { dateRange: string; currency: GrowthCurrency }) {
    const pdfUrl = (dataset: string) =>
        `/admin/growth/export-pdf?dataset=${encodeURIComponent(dataset)}&date_range=${encodeURIComponent(dateRange)}&currency=${encodeURIComponent(currency)}`;

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <button
                    type="button"
                    className="inline-flex items-center gap-1.5 rounded-xl border border-zinc-200/70 bg-white px-3.5 py-2.5 text-[13px] font-semibold text-zinc-800 shadow-[0_4px_24px_-8px_rgba(15,23,42,0.08)] transition-colors hover:bg-zinc-50"
                >
                    <Icon icon="solar:download-minimalistic-linear" className="size-4 text-zinc-600" />
                    Export PDF
                </button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-64">
                <DropdownMenuLabel className="text-[11px] font-semibold tracking-wide text-zinc-400 uppercase">
                    Download PDF report
                </DropdownMenuLabel>
                <DropdownMenuSeparator />
                {EXPORT_DATASETS.map((ds) => (
                    <DropdownMenuItem key={ds.id} asChild>
                        <a href={pdfUrl(ds.id)} className="flex cursor-pointer flex-col items-start gap-0.5 py-2">
                            <span className="text-[13px] font-semibold text-zinc-900">{ds.label}</span>
                            <span className="text-[11px] text-zinc-500">{ds.hint}</span>
                        </a>
                    </DropdownMenuItem>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

export function GrowthPulseCard({ data }: { data: GrowthData }) {
    const { ribbon } = data;
    return (
        <CardShell className="mb-6">
            <div className="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-100 px-5 py-4">
                <div>
                    <h2 className="text-[15px] font-semibold text-zinc-950">Growth &amp; outreach pulse</h2>
                    <p className="mt-0.5 text-[12px] text-zinc-500">Signups, paid conversion rate, and people contacted</p>
                </div>
            </div>
            <div className="grid grid-cols-1 divide-y divide-zinc-100 sm:grid-cols-3 sm:divide-x sm:divide-y-0">
                <div className="p-5">
                    <p className="text-[11px] font-semibold tracking-wide text-zinc-500 uppercase">Total signups</p>
                    <p className="mt-2 text-[22px] font-semibold tracking-tight text-zinc-950 tabular-nums">{fmtNum(ribbon.signups.total)}</p>
                    <p className="mt-1 text-[11.5px] text-zinc-500 tabular-nums">
                        {ribbon.signups.founders} founders · {ribbon.signups.investors} investors · {ribbon.signups.subscribers} subscribers
                    </p>
                </div>
                <div className="p-5">
                    <p className="text-[11px] font-semibold tracking-wide text-zinc-500 uppercase">Paid conversion</p>
                    <p className="mt-2 text-[22px] font-semibold tracking-tight text-zinc-950 tabular-nums">
                        {fmtNum(ribbon.paid.total)}{' '}
                        <span className="text-[13px] font-semibold text-emerald-600">({ribbon.paid.conversion_pct}%)</span>
                    </p>
                    <p className="mt-1 text-[11.5px] text-zinc-500 tabular-nums">
                        From {fmtNum(ribbon.paid.diagnostics_total)} completed self-scans
                    </p>
                </div>
                <div className="p-5">
                    <p className="text-[11px] font-semibold tracking-wide text-zinc-500 uppercase">People contacted</p>
                    <p className="mt-2 text-[22px] font-semibold tracking-tight text-zinc-950 tabular-nums">{fmtNum(ribbon.contacted.total)}</p>
                    <p className="mt-1 text-[11.5px] text-zinc-500 tabular-nums">
                        {ribbon.contacted.scans} scans · {ribbon.contacted.inquiries} inquiries · {ribbon.contacted.calls} calls
                    </p>
                </div>
            </div>
        </CardShell>
    );
}

export function MonthlyGrowthCard({ data }: { data: GrowthData }) {
    const [chartMode, setChartMode] = useState<'area' | 'bar'>('area');
    const [visibleSeries, setVisibleSeries] = useState<Record<(typeof TRAJECTORY_SERIES)[number]['key'], boolean>>({
        diagnostics: true,
        founders: true,
        paid: true,
        investors: true,
    });

    const toggleSeries = (key: (typeof TRAJECTORY_SERIES)[number]['key']) => {
        setVisibleSeries((prev) => {
            const next = { ...prev, [key]: !prev[key] };
            return Object.values(next).some(Boolean) ? next : prev;
        });
    };

    return (
        <CardShell className="p-5 sm:p-6">
            <div className="mb-4 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 className="text-[15px] font-semibold text-zinc-950">Monthly growth</h2>
                    <p className="mt-0.5 text-[12px] text-zinc-500">Self-scans, founder signups, paid customers, and investors (last 6 months)</p>
                </div>
                <div className="flex items-center gap-1 rounded-lg bg-[#F4F6FA] p-0.5">
                    {(['area', 'bar'] as const).map((mode) => (
                        <button
                            key={mode}
                            type="button"
                            onClick={() => setChartMode(mode)}
                            className={cn(
                                'rounded-md px-2.5 py-1 text-[11.5px] font-medium capitalize transition-colors',
                                chartMode === mode ? 'bg-white font-semibold text-zinc-950 shadow-2xs' : 'text-zinc-500 hover:text-zinc-900',
                            )}
                        >
                            {mode}
                        </button>
                    ))}
                </div>
            </div>

            <div className="mb-4 flex flex-wrap items-center gap-2">
                {TRAJECTORY_SERIES.map((s) => {
                    const active = visibleSeries[s.key];
                    return (
                        <button
                            key={s.key}
                            type="button"
                            onClick={() => toggleSeries(s.key)}
                            className={cn(
                                'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[11.5px] font-medium transition-colors',
                                active
                                    ? 'border-zinc-200 bg-white text-zinc-800 shadow-2xs'
                                    : 'border-transparent bg-zinc-100/70 text-zinc-400 hover:text-zinc-600',
                            )}
                        >
                            <span
                                className="size-2 rounded-full transition-opacity"
                                style={{ backgroundColor: s.color, opacity: active ? 1 : 0.35 }}
                            />
                            <span>{s.label}</span>
                        </button>
                    );
                })}
            </div>

            <ChartContainer config={trajectoryConfig} className="h-[240px] w-full">
                {chartMode === 'area' ? (
                    <AreaChart data={data.trajectory} margin={{ top: 10, right: 8, left: -12, bottom: 0 }}>
                        <defs>
                            {TRAJECTORY_SERIES.map((s) => (
                                <linearGradient key={s.key} id={`growthGrad-${s.key}`} x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="5%" stopColor={s.color} stopOpacity={0.24} />
                                    <stop offset="95%" stopColor={s.color} stopOpacity={0.01} />
                                </linearGradient>
                            ))}
                        </defs>
                        <CartesianGrid strokeDasharray="3 3" vertical={false} stroke="#E4E4E7" opacity={0.65} />
                        <XAxis
                            dataKey="short_month"
                            tick={{ fill: '#71717A', fontSize: 11 }}
                            axisLine={false}
                            tickLine={false}
                            tickMargin={8}
                        />
                        <YAxis
                            allowDecimals={false}
                            tick={{ fill: '#A1A1AA', fontSize: 10.5 }}
                            axisLine={false}
                            tickLine={false}
                            width={34}
                        />
                        <ChartTooltip content={<ChartTooltipContent />} />
                        {TRAJECTORY_SERIES.map(
                            (s) =>
                                visibleSeries[s.key] && (
                                    <Area
                                        key={s.key}
                                        type="monotone"
                                        dataKey={s.key}
                                        stroke={s.color}
                                        strokeWidth={2.25}
                                        fill={`url(#growthGrad-${s.key})`}
                                        dot={{ r: 3, fill: s.color, strokeWidth: 0 }}
                                        activeDot={{ r: 5, fill: s.color, stroke: '#ffffff', strokeWidth: 2 }}
                                    />
                                ),
                        )}
                    </AreaChart>
                ) : (
                    <BarChart data={data.trajectory} margin={{ top: 10, right: 8, left: -12, bottom: 0 }} barGap={4}>
                        <CartesianGrid strokeDasharray="3 3" vertical={false} stroke="#E4E4E7" opacity={0.65} />
                        <XAxis
                            dataKey="short_month"
                            tick={{ fill: '#71717A', fontSize: 11 }}
                            axisLine={false}
                            tickLine={false}
                            tickMargin={8}
                        />
                        <YAxis
                            allowDecimals={false}
                            tick={{ fill: '#A1A1AA', fontSize: 10.5 }}
                            axisLine={false}
                            tickLine={false}
                            width={34}
                        />
                        <ChartTooltip content={<ChartTooltipContent />} />
                        {TRAJECTORY_SERIES.map(
                            (s) =>
                                visibleSeries[s.key] && (
                                    <Bar key={s.key} dataKey={s.key} fill={s.color} radius={[4, 4, 0, 0]} />
                                ),
                        )}
                    </BarChart>
                )}
            </ChartContainer>
        </CardShell>
    );
}

export function EcosystemFunnelCard({ funnel }: { funnel: GrowthData['funnel'] }) {
    const funnelMax = Math.max(...funnel.map((f) => f.count), 1);

    return (
        <CardShell className="p-5 sm:p-6">
            <div className="mb-5 flex items-center justify-between">
                <div>
                    <h2 className="text-[15px] font-semibold text-zinc-950">Conversion funnel</h2>
                    <p className="mt-0.5 text-[12px] text-zinc-500">From initial self-scan to investor interest</p>
                </div>
                <Icon icon="solar:filter-linear" className="size-4 text-zinc-400" />
            </div>

            <div className="space-y-3.5">
                {funnel.map((step, idx) => {
                    const pct = Math.max(Math.round((step.count / funnelMax) * 100), step.count > 0 ? 4 : 0);
                    const prevCount = idx > 0 ? funnel[idx - 1].count : null;
                    const stepRate = prevCount && prevCount > 0 ? Math.round((step.count / prevCount) * 100) : null;

                    return (
                        <div key={step.stage}>
                            <div className="mb-1.5 flex items-end justify-between gap-2">
                                <span className="text-[13px] font-semibold text-zinc-900">{step.stage}</span>
                                <div className="flex items-center gap-2 tabular-nums">
                                    {stepRate !== null && <span className="text-[11px] font-medium text-zinc-500">{stepRate}% from prev</span>}
                                    <span className="text-[13px] font-semibold text-zinc-950">{fmtNum(step.count)}</span>
                                </div>
                            </div>
                            <div className="h-1.5 w-full overflow-hidden rounded-full bg-zinc-100">
                                <div className="h-full rounded-full transition-all duration-500" style={{ width: `${pct}%`, backgroundColor: step.color }} />
                            </div>
                        </div>
                    );
                })}
            </div>
        </CardShell>
    );
}

export function ReadinessBandsCard({ scoreBands }: { scoreBands: GrowthData['score_bands'] }) {
    return (
        <CardShell className="p-5 sm:p-6">
            <div className="mb-5 flex items-center justify-between">
                <div>
                    <h2 className="text-[15px] font-semibold text-zinc-950">Diagnostic readiness bands</h2>
                    <p className="mt-0.5 text-[12px] text-zinc-500">Score distribution across completed self-scans</p>
                </div>
                <Icon icon="solar:chart-square-linear" className="size-4 text-zinc-400" />
            </div>
            <ChartContainer config={scoreBandConfig} className="h-44 w-full">
                <BarChart data={scoreBands} barCategoryGap="36%" margin={{ top: 10, right: 0, left: 0, bottom: 0 }}>
                    <CartesianGrid vertical={false} stroke="#E4E4E7" opacity={0.5} />
                    <XAxis dataKey="label" tick={{ fill: '#71717A', fontSize: 11 }} axisLine={false} tickLine={false} />
                    <YAxis hide />
                    <ChartTooltip content={<ChartTooltipContent hideLabel />} />
                    <Bar dataKey="value" radius={[5, 5, 0, 0]}>
                        {scoreBands.map((entry, i) => (
                            <Cell key={i} fill={entry.color} />
                        ))}
                    </Bar>
                </BarChart>
            </ChartContainer>
        </CardShell>
    );
}

export function DonutBreakdownCard({
    title,
    subtitle,
    centerValue,
    centerLabel,
    items,
    formatRight,
}: {
    title: string;
    subtitle: string;
    centerValue: number;
    centerLabel: string;
    items: { label: string; value: number; color: string; extra?: string }[];
    formatRight?: (item: { label: string; value: number; color: string; extra?: string }) => React.ReactNode;
}) {
    const config: ChartConfig = Object.fromEntries(items.map((d) => [d.label, { label: d.label, color: d.color }]));

    return (
        <CardShell className="p-5 sm:p-6">
            <div className="mb-5 flex items-start justify-between gap-2">
                <div>
                    <h2 className="text-[14px] font-semibold text-zinc-950">{title}</h2>
                    <p className="mt-0.5 text-[12px] text-zinc-500">{subtitle}</p>
                </div>
                <Icon icon="solar:pie-chart-2-linear" className="size-4 shrink-0 text-zinc-400" />
            </div>

            <div className="flex flex-col items-center gap-5 xl:flex-row">
                <div className="relative h-32 w-32 shrink-0">
                    <div className="pointer-events-none absolute inset-0 flex flex-col items-center justify-center">
                        <span className="text-[22px] leading-none font-semibold text-zinc-950 tabular-nums">{fmtNum(centerValue)}</span>
                        <span className="mt-1 text-[10.5px] font-medium text-zinc-400">{centerLabel}</span>
                    </div>
                    <ChartContainer config={config} className="h-full w-full">
                        <PieChart>
                            <Pie
                                data={centerValue > 0 ? items : [{ label: 'Empty', value: 1, color: '#E4E4E7' }]}
                                dataKey="value"
                                nameKey="label"
                                cx="50%"
                                cy="50%"
                                innerRadius={44}
                                outerRadius={56}
                                paddingAngle={centerValue > 0 ? 4 : 0}
                                stroke="none"
                            >
                                {(centerValue > 0 ? items : [{ color: '#E4E4E7' }]).map((entry, i) => (
                                    <Cell key={i} fill={entry.color} />
                                ))}
                            </Pie>
                            {centerValue > 0 && <ChartTooltip content={<ChartTooltipContent nameKey="label" hideLabel />} />}
                        </PieChart>
                    </ChartContainer>
                </div>

                <div className="w-full min-w-0 flex-1 space-y-2.5">
                    {items.map((item) => (
                        <div key={item.label} className="flex items-center justify-between gap-2">
                            <div className="flex min-w-0 items-center gap-2">
                                <span className="size-2 shrink-0 rounded-full" style={{ background: item.color }} />
                                <span className="truncate text-[12.5px] font-medium text-zinc-600">{item.label}</span>
                            </div>
                            <span className="shrink-0 text-[12.5px] font-semibold text-zinc-950 tabular-nums">
                                {formatRight ? formatRight(item) : fmtNum(item.value)}
                            </span>
                        </div>
                    ))}
                </div>
            </div>
        </CardShell>
    );
}

export function CohortsAndAudienceCard({ data }: { data: GrowthData }) {
    const [tab, setTab] = useState<'audience' | 'sectors' | 'countries'>('audience');
    const rows = tab === 'sectors' ? data.top_sectors : data.top_countries;
    const max = Math.max(...rows.map((r) => r.count), 1);

    return (
        <CardShell>
            <div className="flex items-center justify-between gap-2 border-b border-zinc-100 px-5 py-4">
                <h2 className="text-[15px] font-semibold text-zinc-950">Cohorts</h2>
                <div className="flex items-center gap-1 rounded-lg bg-[#F4F6FA] p-0.5">
                    {(['audience', 'sectors', 'countries'] as const).map((t) => (
                        <button
                            key={t}
                            type="button"
                            onClick={() => setTab(t)}
                            className={cn(
                                'rounded-md px-2 py-1 text-[11px] font-medium capitalize transition-colors',
                                tab === t ? 'bg-white font-semibold text-zinc-950 shadow-2xs' : 'text-zinc-500 hover:text-zinc-900',
                            )}
                        >
                            {t}
                        </button>
                    ))}
                </div>
            </div>

            {tab === 'audience' ? (
                <div className="divide-y divide-zinc-100 p-2">
                    {data.ecosystem_mix.map((item) => (
                        <div key={item.label} className="flex items-center justify-between px-3 py-3">
                            <div className="flex items-center gap-2.5">
                                <span className="size-2 rounded-full" style={{ backgroundColor: item.color }} />
                                <p className="text-[13px] font-medium text-zinc-600">{item.label}</p>
                            </div>
                            <p className="text-[15px] font-semibold tracking-tight text-zinc-950 tabular-nums">{fmtNum(item.value)}</p>
                        </div>
                    ))}
                </div>
            ) : (
                <div className="p-5">
                    {rows.length === 0 ? (
                        <p className="py-6 text-center text-[12.5px] text-zinc-400">No {tab} recorded yet.</p>
                    ) : (
                        <div className="space-y-3">
                            {rows.map((row) => (
                                <div key={row.name}>
                                    <div className="mb-1 flex items-center justify-between text-[13px]">
                                        <span className="truncate font-medium text-zinc-700">{row.name}</span>
                                        <span className="font-semibold text-zinc-950 tabular-nums">{row.count}</span>
                                    </div>
                                    <div className="h-1.5 w-full overflow-hidden rounded-full bg-zinc-100">
                                        <div
                                            className="h-full rounded-full bg-[#3A54A5]"
                                            style={{ width: `${Math.round((row.count / max) * 100)}%` }}
                                        />
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </div>
            )}
        </CardShell>
    );
}

export function formatGrowthCurrency(amount: number, currency: GrowthCurrency): string {
    return fmtCurrency(amount, currency);
}

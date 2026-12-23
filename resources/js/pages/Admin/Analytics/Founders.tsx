import { useState } from 'react';

import AnalyticsShell, { AnalyticsCard } from '@/components/admin/AnalyticsShell';
import {
    DonutBreakdownCard,
    EcosystemFunnelCard,
    ReadinessBandsCard,
    type GrowthCurrency,
} from '@/components/admin/GrowthInsightsSection';

interface FounderRow {
    id: number;
    name: string;
    company: string;
    email: string;
    sector: string;
    score: number | null;
    tier: string;
    audit_status: string;
    joined_at: string | null;
}

interface PageProps {
    date_range: string;
    currency: GrowthCurrency;
    summary: {
        completed_scans: number;
        avg_score: number;
        audits_complete: number;
        published_profiles: number;
    };
    score_bands: { label: string; value: number; color: string }[];
    audit_pipeline: { label: string; value: number; color: string }[];
    funnel: { stage: string; count: number; color: string }[];
    founders: FounderRow[];
}

export default function FoundersAnalytics({
    date_range,
    currency,
    summary,
    score_bands,
    audit_pipeline,
    funnel,
    founders,
}: PageProps) {
    const [search, setSearch] = useState('');
    const pipelineTotal = audit_pipeline.reduce((s, p) => s + p.value, 0);

    const filtered = founders.filter((f) => {
        if (!search.trim()) return true;
        const q = search.toLowerCase();
        return f.company.toLowerCase().includes(q) || f.name.toLowerCase().includes(q) || f.email.toLowerCase().includes(q);
    });

    return (
        <AnalyticsShell
            title="Founder performance"
            subtitle="Assessment completion, readiness distribution, audit pipeline, and Spotlight publication progress"
            activeTab="founders"
            dateRange={date_range}
            currency={currency}
        >
            <AnalyticsCard className="mb-6">
                <div className="grid grid-cols-2 divide-y divide-zinc-100 sm:grid-cols-4 sm:divide-x sm:divide-y-0">
                    <div className="p-5">
                        <p className="text-[11px] font-semibold tracking-wide text-zinc-500 uppercase">Completed scans</p>
                        <p className="mt-2 text-[24px] font-semibold text-zinc-950 tabular-nums">{summary.completed_scans}</p>
                        <p className="mt-1 text-[11.5px] text-zinc-500">Diagnostics finished</p>
                    </div>
                    <div className="p-5">
                        <p className="text-[11px] font-semibold tracking-wide text-zinc-500 uppercase">Average score</p>
                        <p className="mt-2 text-[24px] font-semibold text-zinc-950 tabular-nums">{summary.avg_score}</p>
                        <p className="mt-1 text-[11.5px] text-zinc-500">Out of 100</p>
                    </div>
                    <div className="p-5">
                        <p className="text-[11px] font-semibold tracking-wide text-zinc-500 uppercase">Audits finished</p>
                        <p className="mt-2 text-[24px] font-semibold text-emerald-600 tabular-nums">{summary.audits_complete}</p>
                        <p className="mt-1 text-[11.5px] text-zinc-500">PARAGON verified</p>
                    </div>
                    <div className="p-5">
                        <p className="text-[11px] font-semibold tracking-wide text-zinc-500 uppercase">Published profiles</p>
                        <p className="mt-2 text-[24px] font-semibold text-zinc-950 tabular-nums">{summary.published_profiles}</p>
                        <p className="mt-1 text-[11.5px] text-zinc-500">Visible on Spotlight</p>
                    </div>
                </div>
            </AnalyticsCard>

            <div className="mb-6 grid grid-cols-1 gap-4 lg:grid-cols-3">
                <div className="flex flex-col gap-4 lg:col-span-2">
                    <ReadinessBandsCard scoreBands={score_bands} />
                    <EcosystemFunnelCard funnel={funnel} />
                </div>

                <DonutBreakdownCard
                    title="Audit pipeline"
                    subtitle="Current stage of paid founder audits"
                    centerValue={pipelineTotal}
                    centerLabel="Audits"
                    items={audit_pipeline}
                />
            </div>

            <AnalyticsCard>
                <div className="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-100 px-5 py-4">
                    <div>
                        <h2 className="text-[15px] font-semibold text-zinc-950">Founder pipeline</h2>
                        <p className="mt-0.5 text-[12px] text-zinc-500">Readiness scores, plan tiers, and audit status</p>
                    </div>
                    <input
                        type="search"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Search founders..."
                        className="rounded-lg border border-zinc-200 bg-white px-3 py-1.5 text-[12.5px] text-zinc-900 placeholder:text-zinc-400 focus:border-[#3A54A5] focus:outline-none"
                    />
                </div>
                {filtered.length === 0 ? (
                    <div className="px-5 py-10 text-center text-[13px] text-zinc-500">No founders match your search.</div>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-[12.5px]">
                            <thead className="border-b border-zinc-100 bg-zinc-50/60">
                                <tr>
                                    {['Company', 'Sector', 'Score', 'Plan', 'Audit Status', 'Joined'].map((h) => (
                                        <th key={h} className="px-5 py-3 text-[11px] font-semibold tracking-wider text-zinc-500 uppercase">
                                            {h}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-zinc-100">
                                {filtered.map((f) => (
                                    <tr key={f.id} className="hover:bg-[#FAFBFD]">
                                        <td className="px-5 py-3">
                                            <p className="font-semibold text-zinc-950">{f.company || f.name}</p>
                                            <p className="text-[11.5px] text-zinc-500">{f.email}</p>
                                        </td>
                                        <td className="px-5 py-3 text-zinc-700">{f.sector}</td>
                                        <td className="px-5 py-3 font-semibold text-zinc-950 tabular-nums">{f.score ?? '—'}</td>
                                        <td className="px-5 py-3 text-zinc-700">{f.tier}</td>
                                        <td className="px-5 py-3 capitalize text-zinc-600">{f.audit_status.replace('_', ' ')}</td>
                                        <td className="px-5 py-3 text-zinc-600">{f.joined_at ?? '—'}</td>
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

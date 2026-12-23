import { Icon } from '@iconify/react';
import { Head, Link, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';

import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AdminLayout from '@/layouts/admin-layout';
import { paginationLabel } from '@/lib/pagination';
import { cn } from '@/lib/utils';

interface SelfScanRow {
    id: number;
    name: string | null;
    email: string;
    company_name: string | null;
    country: string | null;
    sector: string | null;
    growth_stage: string | null;
    looking_to_raise: string | null;
    score: number | null;
    score_band: string | null;
    score_band_label: string;
    qualifies_for_assessment: boolean;
    cooldown: {
        is_on_cooldown: boolean;
        days_remaining: number;
        cooldown_until: string | null;
    };
    payment: {
        state: 'paid' | 'pia_pending' | 'unpaid';
        tier_label: string | null;
        paid_at: string | null;
    };
    validity_status: 'pending' | 'valid' | 'invalid';
    validity_note: string | null;
    is_contacted: boolean;
    contacted_at: string | null;
    founder_id: string | null;
    completed_at: string | null;
    completed_at_human: string | null;
}

interface Totals {
    total: number;
    pending_validity: number;
    valid: number;
    invalid: number;
    not_contacted: number;
    qualified: number;
    cooldown: number;
}

interface PaginatedData<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: { url: string | null; label: string; active: boolean }[];
}

interface PageProps {
    sessions: PaginatedData<SelfScanRow>;
    totals: Totals;
    filters: {
        validity: string;
        contacted: string;
        band: string;
        eligibility: string;
        search: string;
    };
}

function bandChip(band: string | null): string {
    switch (band) {
        case 'high':
            return 'border-emerald-200/80 bg-emerald-50 text-emerald-700';
        case 'mid_high':
            return 'border-[#3A54A5]/25 bg-[#3A54A5]/10 text-[#3A54A5]';
        case 'mid_low':
            return 'border-amber-200/80 bg-amber-50 text-amber-700';
        case 'low':
        default:
            return 'border-rose-200/80 bg-rose-50 text-rose-700';
    }
}

function ValidityBadge({ status }: { status: 'pending' | 'valid' | 'invalid' }) {
    if (status === 'valid') {
        return (
            <span className="inline-flex items-center gap-1.5 rounded-full border border-emerald-200/80 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">
                <span className="h-1.5 w-1.5 rounded-full bg-emerald-600" />
                Valid
            </span>
        );
    }
    if (status === 'invalid') {
        return (
            <span className="inline-flex items-center gap-1.5 rounded-full border border-rose-200/80 bg-rose-50 px-2.5 py-0.5 text-[11px] font-semibold text-rose-700">
                <span className="h-1.5 w-1.5 rounded-full bg-rose-600" />
                Invalid
            </span>
        );
    }
    return (
        <span className="inline-flex items-center gap-1.5 rounded-full border border-zinc-200/80 bg-zinc-50 px-2.5 py-0.5 text-[11px] font-medium text-zinc-600">
            <span className="h-1.5 w-1.5 rounded-full bg-zinc-300" />
            Unreviewed
        </span>
    );
}

function ProgressionCell({ row }: { row: SelfScanRow }) {
    if (row.qualifies_for_assessment) {
        if (row.payment.state === 'paid') {
            return (
                <span className="inline-flex items-center gap-1.5 rounded-full border border-emerald-200/80 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">
                    <Icon icon="solar:check-circle-bold" className="size-3.5" />
                    Paid{row.payment.tier_label ? ` · ${row.payment.tier_label}` : ''}
                </span>
            );
        }
        if (row.payment.state === 'pia_pending') {
            return (
                <span className="inline-flex items-center gap-1.5 rounded-full border border-blue-200/80 bg-blue-50 px-2.5 py-0.5 text-[11px] font-semibold text-blue-700">
                    <Icon icon="solar:clock-circle-linear" className="size-3.5" />
                    Payment Pending
                </span>
            );
        }
        return (
            <span className="inline-flex items-center gap-1.5 rounded-full border border-amber-200/80 bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-700">
                <Icon icon="solar:wallet-money-linear" className="size-3.5" />
                Not Yet Paid
            </span>
        );
    }

    if (row.cooldown.is_on_cooldown) {
        return (
            <span className="inline-flex items-center gap-1.5 rounded-full border border-zinc-200/80 bg-zinc-50 px-2.5 py-0.5 text-[11px] font-semibold text-zinc-700">
                <Icon icon="solar:hourglass-line-linear" className="size-3.5 text-amber-600" />
                {row.cooldown.days_remaining} {row.cooldown.days_remaining === 1 ? 'day' : 'days'} left
            </span>
        );
    }

    return (
        <span className="inline-flex items-center gap-1.5 rounded-full border border-zinc-200/80 bg-white px-2.5 py-0.5 text-[11px] font-medium text-zinc-600">
            <Icon icon="solar:refresh-linear" className="size-3.5 text-emerald-600" />
            Eligible for rescan
        </span>
    );
}

export default function AdminSelfScansIndex({ sessions, totals, filters }: PageProps) {
    const [search, setSearch] = useState(filters.search ?? '');

    useEffect(() => {
        setSearch(filters.search ?? '');
    }, [filters.search]);

    function updateFilter(patch: Partial<PageProps['filters']>) {
        router.get(
            '/admin/founder/self-scans',
            {
                ...filters,
                ...patch,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }

    function handleSearchSubmit(e: React.FormEvent) {
        e.preventDefault();
        updateFilter({ search: search.trim() });
    }

    const statCards = [
        { label: 'Total Scans', value: totals.total, onClick: () => updateFilter({ validity: 'all', contacted: 'all', eligibility: 'all', band: 'all' }) },
        { label: 'Unreviewed', value: totals.pending_validity, onClick: () => updateFilter({ validity: 'pending' }) },
        { label: 'Valid', value: totals.valid, onClick: () => updateFilter({ validity: 'valid' }) },
        { label: 'Invalid', value: totals.invalid, onClick: () => updateFilter({ validity: 'invalid' }) },
        { label: 'Not Contacted', value: totals.not_contacted, onClick: () => updateFilter({ contacted: 'not_contacted' }) },
        { label: 'Assessment Qualified', value: totals.qualified, onClick: () => updateFilter({ eligibility: 'qualified' }) },
    ];

    return (
        <AdminLayout>
            <Head title="Self-Scans · Founder Desk" />

            <div className="space-y-5 pb-8">
                {/* Header */}
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p className="text-[11px] font-bold tracking-[0.14em] text-zinc-400 uppercase">Founder Desk</p>
                        <h1 className="mt-1 text-2xl font-bold tracking-tight text-zinc-950">PARAGON Self-Scans</h1>
                        <p className="mt-1 text-sm text-zinc-500">
                            Review completed self-scans, verify validity, track assessment payment or rescan cooldown, and reach out to founders.
                        </p>
                    </div>
                </div>

                {/* Quick Metric Pills */}
                <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                    {statCards.map((card) => (
                        <button
                            key={card.label}
                            type="button"
                            onClick={card.onClick}
                            className="group rounded-2xl border border-zinc-200/80 bg-white p-4 text-left shadow-2xs transition-all hover:border-zinc-300 hover:shadow-xs"
                        >
                            <p className="text-[11px] font-semibold tracking-wider text-zinc-400 uppercase">{card.label}</p>
                            <p className="mt-1.5 font-mono text-2xl font-bold text-zinc-950 tabular-nums">{card.value}</p>
                        </button>
                    ))}
                </div>

                {/* Filters */}
                <div className="flex flex-col gap-3 rounded-2xl border border-zinc-200/80 bg-white p-4 shadow-2xs lg:flex-row lg:items-center">
                    <form onSubmit={handleSearchSubmit} className="relative flex-1">
                        <Icon icon="solar:magnifer-linear" className="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-zinc-400" />
                        <input
                            type="text"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Search by founder name, company, email, sector, or country..."
                            className="h-10 w-full rounded-xl border border-zinc-200 bg-zinc-50/70 pr-20 pl-10 text-sm text-zinc-900 placeholder:text-zinc-400 focus:border-zinc-400 focus:bg-white focus:outline-none"
                        />
                        {search && (
                            <button
                                type="button"
                                onClick={() => {
                                    setSearch('');
                                    updateFilter({ search: '' });
                                }}
                                className="absolute top-1/2 right-14 -translate-y-1/2 text-xs font-medium text-zinc-400 hover:text-zinc-700"
                            >
                                Clear
                            </button>
                        )}
                        <button
                            type="submit"
                            className="absolute top-1/2 right-1.5 -translate-y-1/2 rounded-lg bg-zinc-950 px-2.5 py-1 text-xs font-semibold text-white hover:bg-zinc-800"
                        >
                            Go
                        </button>
                    </form>

                    <div className="grid grid-cols-2 gap-2 sm:grid-cols-4 lg:flex lg:items-center">
                        <Select value={filters.validity} onValueChange={(v) => updateFilter({ validity: v })}>
                            <SelectTrigger className="h-10 w-full rounded-xl border-zinc-200 text-xs font-medium lg:w-36">
                                <SelectValue placeholder="Validity" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">All validity</SelectItem>
                                <SelectItem value="pending">Unreviewed</SelectItem>
                                <SelectItem value="valid">Valid</SelectItem>
                                <SelectItem value="invalid">Invalid</SelectItem>
                            </SelectContent>
                        </Select>

                        <Select value={filters.contacted} onValueChange={(v) => updateFilter({ contacted: v })}>
                            <SelectTrigger className="h-10 w-full rounded-xl border-zinc-200 text-xs font-medium lg:w-36">
                                <SelectValue placeholder="Contacted" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">All contact</SelectItem>
                                <SelectItem value="contacted">Contacted</SelectItem>
                                <SelectItem value="not_contacted">Not contacted</SelectItem>
                            </SelectContent>
                        </Select>

                        <Select value={filters.eligibility} onValueChange={(v) => updateFilter({ eligibility: v })}>
                            <SelectTrigger className="h-10 w-full rounded-xl border-zinc-200 text-xs font-medium lg:w-40">
                                <SelectValue placeholder="Eligibility" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">All outcomes</SelectItem>
                                <SelectItem value="qualified">Qualified (&ge; 75)</SelectItem>
                                <SelectItem value="cooldown">Below threshold</SelectItem>
                            </SelectContent>
                        </Select>

                        <Select value={filters.band} onValueChange={(v) => updateFilter({ band: v })}>
                            <SelectTrigger className="h-10 w-full rounded-xl border-zinc-200 text-xs font-medium lg:w-36">
                                <SelectValue placeholder="Score Band" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">All bands</SelectItem>
                                <SelectItem value="high">Investor Ready</SelectItem>
                                <SelectItem value="mid_high">Getting Closer</SelectItem>
                                <SelectItem value="mid_low">Early Stage</SelectItem>
                                <SelectItem value="low">Not Ready</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                </div>

                {/* Table */}
                <div className="overflow-hidden rounded-2xl border border-zinc-200/80 bg-white shadow-2xs">
                    {sessions.data.length === 0 ? (
                        <div className="flex flex-col items-center justify-center px-6 py-16 text-center">
                            <div className="flex h-12 w-12 items-center justify-center rounded-2xl bg-zinc-100 text-zinc-400">
                                <Icon icon="solar:radar-2-linear" className="size-6" />
                            </div>
                            <p className="mt-3 text-sm font-semibold text-zinc-900">No Self-Scans match these filters</p>
                            <p className="mt-1 text-xs text-zinc-500">Try clearing the search or switching filters.</p>
                        </div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead>
                                    <tr className="border-b border-zinc-100 bg-zinc-50/70 text-[11px] font-bold tracking-wider text-zinc-400 uppercase">
                                        <th className="px-5 py-3.5">Founder / Company</th>
                                        <th className="px-4 py-3.5">Score &amp; Band</th>
                                        <th className="px-4 py-3.5">Payment / Cooldown</th>
                                        <th className="px-4 py-3.5">Validity</th>
                                        <th className="px-4 py-3.5">Contacted</th>
                                        <th className="px-4 py-3.5">Completed</th>
                                        <th className="px-5 py-3.5 text-right">Details</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-zinc-100">
                                    {sessions.data.map((row) => (
                                        <tr
                                            key={row.id}
                                            onClick={() => router.visit(`/admin/founder/self-scans/${row.id}`)}
                                            className="group cursor-pointer transition-colors hover:bg-[#F8F9FC]"
                                        >
                                            <td className="px-5 py-3.5">
                                                <div className="min-w-0">
                                                    <p className="truncate font-semibold text-zinc-950">
                                                        {row.company_name || row.name || 'Unnamed Startup'}
                                                    </p>
                                                    <p className="mt-0.5 truncate text-xs text-zinc-500">
                                                        {row.name ? `${row.name} · ` : ''}
                                                        {row.email}
                                                    </p>
                                                    {(row.sector || row.country) && (
                                                        <p className="mt-0.5 truncate text-[11px] text-zinc-400">
                                                            {[row.sector, row.country].filter(Boolean).join(' · ')}
                                                        </p>
                                                    )}
                                                </div>
                                            </td>
                                            <td className="px-4 py-3.5">
                                                <div className="flex items-center gap-2">
                                                    <span className="font-mono text-sm font-bold text-zinc-950 tabular-nums">
                                                        {row.score ?? '—'}
                                                        <span className="text-[11px] font-normal text-zinc-400">/100</span>
                                                    </span>
                                                    <span
                                                        className={cn(
                                                            'inline-flex rounded-full border px-2 py-0.5 text-[10.5px] font-semibold',
                                                            bandChip(row.score_band),
                                                        )}
                                                    >
                                                        {row.score_band_label}
                                                    </span>
                                                </div>
                                            </td>
                                            <td className="px-4 py-3.5">
                                                <ProgressionCell row={row} />
                                            </td>
                                            <td className="px-4 py-3.5">
                                                <ValidityBadge status={row.validity_status} />
                                            </td>
                                            <td className="px-4 py-3.5">
                                                {row.is_contacted ? (
                                                    <span className="inline-flex items-center gap-1.5 rounded-full border border-emerald-200/80 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">
                                                        <Icon icon="solar:chat-round-check-linear" className="size-3.5" />
                                                        Contacted
                                                    </span>
                                                ) : (
                                                    <span className="inline-flex items-center gap-1.5 rounded-full border border-zinc-200/80 bg-zinc-50 px-2.5 py-0.5 text-[11px] font-medium text-zinc-500">
                                                        Not yet
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-4 py-3.5 text-xs text-zinc-500">
                                                <p className="font-medium text-zinc-700">{row.completed_at_human ?? '—'}</p>
                                                <p className="text-[11px] text-zinc-400">{row.completed_at}</p>
                                            </td>
                                            <td className="px-5 py-3.5 text-right" onClick={(e) => e.stopPropagation()}>
                                                <Link
                                                    href={`/admin/founder/self-scans/${row.id}`}
                                                    className="inline-flex items-center gap-1 rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-zinc-700 transition-colors group-hover:border-zinc-300 group-hover:bg-zinc-950 group-hover:text-white"
                                                >
                                                    <span>Open</span>
                                                    <Icon icon="solar:alt-arrow-right-linear" className="size-3.5" />
                                                </Link>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}

                    {/* Pagination */}
                    {sessions.last_page > 1 && (
                        <div className="flex flex-wrap items-center justify-between gap-3 border-t border-zinc-100 px-5 py-3.5 text-xs text-zinc-500">
                            <span>
                                Showing {sessions.from ?? 0}–{sessions.to ?? 0} of {sessions.total}
                            </span>
                            <div className="flex items-center gap-1">
                                {sessions.links.map((link, idx) => (
                                    <button
                                        key={idx}
                                        type="button"
                                        disabled={!link.url || link.active}
                                        onClick={() => link.url && router.visit(link.url, { preserveScroll: true })}
                                        className={cn(
                                            'rounded-lg px-2.5 py-1 text-xs font-medium transition-colors',
                                            link.active
                                                ? 'bg-zinc-950 text-white'
                                                : link.url
                                                  ? 'text-zinc-700 hover:bg-zinc-100'
                                                  : 'cursor-not-allowed text-zinc-300',
                                        )}
                                    >
                                        {paginationLabel(link.label)}
                                    </button>
                                ))}
                            </div>
                        </div>
                    )}
                </div>
            </div>
        </AdminLayout>
    );
}

import { Head, Link, router } from '@inertiajs/react';
import { Activity, CalendarDays, Search, ShieldAlert, Sun, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';

import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from '@/components/ui/sheet';
import AdminLayout from '@/layouts/admin-layout';
import { cn } from '@/lib/utils';

interface LogRow {
    id: number;
    actor: string;
    actor_email: string | null;
    label: string;
    area: string;
    subject: string | null;
    route: string;
    method: string | null;
    ip_address: string | null;
    user_agent: string | null;
    date: string;
    clock: string;
    ago: string;
    sensitive: boolean;
}

interface Filters {
    q: string;
    member: number | string | null;
    area: string | null;
    from: string;
    to: string;
}

interface PageProps {
    logs: {
        data: LogRow[];
        current_page: number;
        last_page: number;
        total: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    kpis: { total: number; today: number; week: number; sensitive_week: number };
    members: { id: number; name: string }[];
    areas: { value: string; label: string }[];
    filters: Filters;
}

const areaColors: Record<string, string> = {
    login: 'bg-sky-500',
    team: 'bg-violet-500',
    assessments: 'bg-emerald-500',
    'pia-requests': 'bg-amber-500',
    founders: 'bg-[#3A54A5]',
    growth: 'bg-teal-500',
    revenue: 'bg-teal-500',
    'investor-kyc': 'bg-rose-500',
};

const triggerClass =
    'h-10 w-44 shrink-0 rounded-xl border-zinc-200 bg-white px-3 text-[13px] font-semibold text-zinc-800 shadow-xs focus:ring-4 focus:ring-[#3A54A5]/10 focus:ring-offset-0';
const itemClass = 'cursor-pointer rounded-lg py-2 text-[13px] font-medium focus:bg-[#3A54A5]/10';
const dateClass =
    'h-10 w-40 shrink-0 rounded-xl border border-zinc-200 bg-white px-3 text-[13px] font-medium text-zinc-800 shadow-xs outline-none focus:border-[#3A54A5]/50 focus:ring-4 focus:ring-[#3A54A5]/10';

function initials(name: string) {
    return name
        .split(/\s+/)
        .slice(0, 2)
        .map((p) => p[0]?.toUpperCase())
        .join('');
}

function Kpi({ label, value, icon: Icon, tone }: { label: string; value: number; icon: typeof Activity; tone: string }) {
    return (
        <div className="flex items-center gap-4 rounded-2xl border border-zinc-200/80 bg-white p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)]">
            <span className={cn('flex size-10 shrink-0 items-center justify-center rounded-xl', tone)}>
                <Icon className="size-[18px]" aria-hidden />
            </span>
            <div className="min-w-0">
                <p className="text-[11.5px] font-semibold text-zinc-500">{label}</p>
                <p className="text-2xl leading-tight font-bold tracking-tight text-zinc-950 tabular-nums">{value.toLocaleString()}</p>
            </div>
        </div>
    );
}

function Detail({ label, children, mono }: { label: string; children: React.ReactNode; mono?: boolean }) {
    return (
        <div className="border-b border-zinc-100 py-3 last:border-0">
            <dt className="text-[11px] font-bold tracking-wider text-zinc-400 uppercase">{label}</dt>
            <dd className={cn('mt-1 text-[13px] break-words text-zinc-800', mono && 'font-mono text-[12px]')}>{children}</dd>
        </div>
    );
}

export default function AdminActivityIndex({ logs, kpis, members, areas, filters }: PageProps) {
    const [search, setSearch] = useState(filters.q);
    const [selected, setSelected] = useState<LogRow | null>(null);
    const first = useRef(true);
    const areaLabel = (value: string) => areas.find((a) => a.value === value)?.label ?? 'Other';

    function apply(next: Partial<Filters>) {
        const merged = { ...filters, ...next };
        const query = Object.fromEntries(Object.entries(merged).filter(([, v]) => v !== null && v !== ''));
        router.get(route('admin.activity.index'), query, { preserveState: true, preserveScroll: true, replace: true });
    }

    useEffect(() => {
        if (first.current) {
            first.current = false;
            return;
        }
        const t = setTimeout(() => apply({ q: search }), 400);
        return () => clearTimeout(t);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search]);

    const hasFilters = Boolean(filters.q || filters.member || filters.area || filters.from || filters.to);
    const perPage = 25;
    const start = logs.total === 0 ? 0 : (logs.current_page - 1) * perPage + 1;

    return (
        <AdminLayout>
            <Head title="Team Activity — Admin" />

            <div className="flex h-full min-w-0 flex-1 flex-col gap-4 overflow-hidden">
                <div className="grid shrink-0 grid-cols-2 gap-3 xl:grid-cols-4">
                    <Kpi label="Total events" value={kpis.total} icon={Activity} tone="bg-[#3A54A5]/10 text-[#3A54A5]" />
                    <Kpi label="Events today" value={kpis.today} icon={Sun} tone="bg-amber-50 text-amber-600" />
                    <Kpi label="Last 7 days" value={kpis.week} icon={CalendarDays} tone="bg-emerald-50 text-emerald-600" />
                    <Kpi label="Sensitive actions (7 days)" value={kpis.sensitive_week} icon={ShieldAlert} tone="bg-rose-50 text-rose-600" />
                </div>

                <div className="flex min-h-0 flex-1 flex-col overflow-hidden rounded-2xl border border-zinc-200/80 bg-white shadow-[0_1px_3px_rgba(0,0,0,0.03)] lg:rounded-[22px]">
                    <div className="flex shrink-0 flex-wrap items-center gap-2 border-b border-zinc-100 px-6 py-4">
                        <div className="relative min-w-48 flex-1 basis-48">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-zinc-400" aria-hidden />
                            <input
                                type="search"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Search member, description or IP address"
                                aria-label="Search activity"
                                className={cn(dateClass, '!w-full pl-9')}
                            />
                        </div>
                        <Select
                            value={filters.member ? String(filters.member) : 'all'}
                            onValueChange={(v) => apply({ member: v === 'all' ? null : v })}
                        >
                            <SelectTrigger aria-label="Filter by member" className={triggerClass}>
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent className="rounded-xl border-zinc-200 p-1.5 shadow-xl">
                                <SelectItem value="all" className={itemClass}>
                                    All members
                                </SelectItem>
                                {members.map((m) => (
                                    <SelectItem key={m.id} value={String(m.id)} className={itemClass}>
                                        {m.name}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <Select value={filters.area ?? 'all'} onValueChange={(v) => apply({ area: v === 'all' ? null : v })}>
                            <SelectTrigger aria-label="Filter by area" className={triggerClass}>
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent className="rounded-xl border-zinc-200 p-1.5 shadow-xl">
                                <SelectItem value="all" className={itemClass}>
                                    All areas
                                </SelectItem>
                                {areas.map((a) => (
                                    <SelectItem key={a.value} value={a.value} className={itemClass}>
                                        {a.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <input
                            type="date"
                            aria-label="From date"
                            value={filters.from}
                            max={filters.to || undefined}
                            onChange={(e) => apply({ from: e.target.value })}
                            className={dateClass}
                        />
                        <input
                            type="date"
                            aria-label="To date"
                            value={filters.to}
                            min={filters.from || undefined}
                            onChange={(e) => apply({ to: e.target.value })}
                            className={dateClass}
                        />
                        {hasFilters && (
                            <button
                                type="button"
                                onClick={() => {
                                    setSearch('');
                                    router.get(route('admin.activity.index'), {}, { preserveState: true, replace: true });
                                }}
                                className="inline-flex h-10 items-center gap-1.5 rounded-xl px-3 text-[13px] font-semibold text-zinc-600 hover:bg-zinc-100"
                            >
                                <X className="size-4" aria-hidden /> Reset
                            </button>
                        )}
                    </div>

                    <div className="min-h-0 flex-1 overflow-auto">
                        {logs.data.length === 0 ? (
                            <div className="flex flex-col items-center justify-center px-6 py-20 text-center">
                                <h3 className="text-sm font-bold text-zinc-900">No activity found</h3>
                                <p className="mt-1 max-w-sm text-[12.5px] text-zinc-500">Try a different search or widen the date range.</p>
                            </div>
                        ) : (
                            <table className="w-full min-w-[820px] border-collapse text-left text-xs">
                                <thead className="sticky top-0 z-10 border-b border-zinc-200/80 bg-zinc-50/95 backdrop-blur-xs">
                                    <tr>
                                        {['Time', 'Action', 'Description', 'Member', 'IP address'].map((h) => (
                                            <th key={h} className="px-6 py-3 text-[11px] font-bold tracking-wider text-zinc-400 uppercase">
                                                {h}
                                            </th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-zinc-100">
                                    {logs.data.map((r) => (
                                        <tr
                                            key={r.id}
                                            tabIndex={0}
                                            onClick={() => setSelected(r)}
                                            onKeyDown={(e) => e.key === 'Enter' && setSelected(r)}
                                            className="cursor-pointer transition-colors duration-150 outline-none hover:bg-[#F9F9FB] focus-visible:bg-[#3A54A5]/5"
                                        >
                                            <td className="px-6 py-3 whitespace-nowrap tabular-nums">
                                                <p className="text-[12.5px] font-semibold text-zinc-800">{r.date}</p>
                                                <p className="text-[11.5px] text-zinc-400">{r.clock}</p>
                                            </td>
                                            <td className="px-6 py-3">
                                                <p className="flex items-center gap-1.5 text-[12.5px] font-semibold text-zinc-900">
                                                    {r.label}
                                                    {r.sensitive && (
                                                        <span className="rounded-full bg-rose-50 px-1.5 py-0.5 text-[10px] font-bold text-rose-600">
                                                            Sensitive
                                                        </span>
                                                    )}
                                                </p>
                                                <p className="mt-0.5 flex items-center gap-1.5 text-[11.5px] text-zinc-400">
                                                    <span className={cn('size-1.5 rounded-full', areaColors[r.area] ?? 'bg-zinc-400')} aria-hidden />
                                                    {areaLabel(r.area)}
                                                </p>
                                            </td>
                                            <td className="max-w-64 truncate px-6 py-3 text-[12.5px] text-zinc-500" title={r.subject ?? undefined}>
                                                {r.subject ?? '—'}
                                            </td>
                                            <td className="px-6 py-3">
                                                <span className="flex items-center gap-2.5">
                                                    <span className="flex size-7 shrink-0 items-center justify-center rounded-full bg-[#3A54A5]/10 text-[10.5px] font-bold text-[#3A54A5]">
                                                        {initials(r.actor)}
                                                    </span>
                                                    <span className="text-[12.5px] font-semibold whitespace-nowrap text-zinc-900">{r.actor}</span>
                                                </span>
                                            </td>
                                            <td className="px-6 py-3 font-mono text-[11.5px] text-zinc-400">{r.ip_address ?? '—'}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        )}
                    </div>

                    <div className="flex shrink-0 items-center justify-between border-t border-zinc-100 px-6 py-3">
                        <p className="text-[12px] text-zinc-500">
                            Page {logs.current_page} of {logs.last_page} · {logs.total.toLocaleString()} event{logs.total === 1 ? '' : 's'}
                            {logs.total > 0 && ` · showing ${start}–${start + logs.data.length - 1}`}
                        </p>
                        <div className="flex gap-2">
                            {[
                                { label: 'Previous', url: logs.prev_page_url },
                                { label: 'Next', url: logs.next_page_url },
                            ].map((b) => (
                                <Link
                                    key={b.label}
                                    href={b.url ?? '#'}
                                    preserveScroll
                                    preserveState
                                    aria-disabled={!b.url}
                                    className={cn(
                                        'rounded-lg border border-zinc-200 px-3.5 py-1.5 text-[12.5px] font-semibold text-zinc-700 hover:bg-zinc-50',
                                        !b.url && 'pointer-events-none opacity-40',
                                    )}
                                >
                                    {b.label}
                                </Link>
                            ))}
                        </div>
                    </div>
                </div>
            </div>

            <Sheet open={selected !== null} onOpenChange={(open) => !open && setSelected(null)}>
                <SheetContent className="w-full overflow-y-auto sm:max-w-md">
                    {selected && (
                        <>
                            <SheetHeader>
                                <SheetTitle>{selected.label}</SheetTitle>
                                <SheetDescription>
                                    {selected.date} at {selected.clock} · {selected.ago}
                                </SheetDescription>
                            </SheetHeader>
                            <dl className="px-4 pb-6">
                                <Detail label="Member">
                                    {selected.actor}
                                    {selected.actor_email && <span className="block text-zinc-500">{selected.actor_email}</span>}
                                </Detail>
                                <Detail label="Area">{areaLabel(selected.area)}</Detail>
                                <Detail label="Regarding">{selected.subject ?? '—'}</Detail>
                                <Detail label="Route" mono>
                                    {selected.method ? `${selected.method} ` : ''}
                                    {selected.route}
                                </Detail>
                                <Detail label="IP address" mono>
                                    {selected.ip_address ?? '—'}
                                </Detail>
                                <Detail label="Device">{selected.user_agent ?? '—'}</Detail>
                            </dl>
                        </>
                    )}
                </SheetContent>
            </Sheet>
        </AdminLayout>
    );
}

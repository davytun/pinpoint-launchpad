import { Head, Link, router } from '@inertiajs/react';

import AdminLayout from '@/layouts/admin-layout';
import { cn } from '@/lib/utils';

interface LogRow {
    id: number;
    actor: string;
    label: string;
    area: string;
    subject: string | null;
    ip_address: string | null;
    time: string;
    ago: string;
}

interface PageProps {
    logs: { data: LogRow[]; links: { url: string | null; label: string; active: boolean }[]; total: number };
    summary: { member: string; actions: number; last_active: string }[];
    members: { id: number; name: string }[];
    areas: string[];
    filters: { member: number | string | null; area: string | null; range: string };
}

const ranges = [
    { value: '1d', label: 'Last 24 hours' },
    { value: '7d', label: 'Last 7 days' },
    { value: '30d', label: 'Last 30 days' },
    { value: 'all', label: 'All time' },
];

const selectClass =
    'rounded-xl border border-zinc-200 bg-white px-3 py-2 text-xs font-semibold text-zinc-700 shadow-xs focus:border-[#3A54A5]/60 focus:outline-none focus:ring-2 focus:ring-[#3A54A5]/10';

export default function AdminActivityIndex({ logs, summary, members, areas, filters }: PageProps) {
    function apply(next: Partial<PageProps['filters']>) {
        const merged = { ...filters, ...next };
        const query = Object.fromEntries(Object.entries(merged).filter(([, v]) => v !== null && v !== ''));
        router.get(route('admin.activity.index'), query, { preserveState: true, preserveScroll: true });
    }

    return (
        <AdminLayout>
            <Head title="Team Activity — Admin" />

            <div className="flex h-full max-h-full min-w-0 flex-1 flex-col overflow-hidden rounded-2xl border border-zinc-200/80 bg-white shadow-[0_1px_3px_rgba(0,0,0,0.03)] lg:rounded-[22px]">
                <div className="flex shrink-0 flex-col gap-4 border-b border-zinc-100 px-6 py-4 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <h1 className="text-[16.5px] font-bold tracking-tight text-zinc-950">Team activity</h1>
                        <p className="mt-0.5 text-[12px] text-zinc-500">{logs.total} event{logs.total !== 1 ? 's' : ''}</p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <select className={selectClass} value={filters.member ?? ''} onChange={(e) => apply({ member: e.target.value || null })}>
                            <option value="">All members</option>
                            {members.map((m) => (
                                <option key={m.id} value={m.id}>
                                    {m.name}
                                </option>
                            ))}
                        </select>
                        <select className={selectClass} value={filters.area ?? ''} onChange={(e) => apply({ area: e.target.value || null })}>
                            <option value="">All areas</option>
                            {areas.map((a) => (
                                <option key={a} value={a}>
                                    {a.replace(/-/g, ' ')}
                                </option>
                            ))}
                        </select>
                        <select className={selectClass} value={filters.range} onChange={(e) => apply({ range: e.target.value })}>
                            {ranges.map((r) => (
                                <option key={r.value} value={r.value}>
                                    {r.label}
                                </option>
                            ))}
                        </select>
                    </div>
                </div>

                {summary.length > 0 && (
                    <div className="flex shrink-0 gap-3 overflow-x-auto border-b border-zinc-100 bg-zinc-50/50 px-6 py-3">
                        {summary.map((s) => (
                            <div key={s.member} className="min-w-36 rounded-xl border border-zinc-200/80 bg-white px-3.5 py-2.5">
                                <p className="truncate text-[12px] font-semibold text-zinc-900">{s.member}</p>
                                <p className="text-[11px] text-zinc-500">
                                    {s.actions} action{s.actions !== 1 ? 's' : ''} · {s.last_active}
                                </p>
                            </div>
                        ))}
                    </div>
                )}

                <div className="min-h-0 flex-1 overflow-auto">
                    {logs.data.length === 0 ? (
                        <p className="py-20 text-center text-sm font-semibold text-zinc-500">No activity for these filters.</p>
                    ) : (
                        <table className="w-full border-collapse text-left text-xs">
                            <thead className="sticky top-0 z-10 border-b border-zinc-200/80 bg-zinc-50/95 backdrop-blur-xs">
                                <tr>
                                    {['Member', 'Action', 'Regarding', 'When', 'IP'].map((h) => (
                                        <th key={h} className="px-6 py-3 text-[11px] font-bold tracking-wider text-zinc-400 uppercase">
                                            {h}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-zinc-100">
                                {logs.data.map((l) => (
                                    <tr key={l.id} className="hover:bg-[#F9F9FB]">
                                        <td className="px-6 py-3.5 text-[13px] font-semibold text-zinc-950">{l.actor}</td>
                                        <td className="px-6 py-3.5 text-[12.5px] text-zinc-700">{l.label}</td>
                                        <td className="px-6 py-3.5 text-[12.5px] text-zinc-500">{l.subject ?? '—'}</td>
                                        <td className="px-6 py-3.5 text-[12.5px] whitespace-nowrap text-zinc-600" title={l.time}>
                                            {l.ago}
                                        </td>
                                        <td className="px-6 py-3.5 font-mono text-[11.5px] text-zinc-400">{l.ip_address ?? '—'}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    )}
                </div>

                {logs.links.length > 3 && (
                    <div className="flex shrink-0 flex-wrap justify-center gap-1 border-t border-zinc-100 px-6 py-3">
                        {logs.links.map((link, i) => (
                            <Link
                                key={i}
                                href={link.url ?? '#'}
                                preserveScroll
                                className={cn(
                                    'rounded-lg px-3 py-1.5 text-xs font-semibold',
                                    link.active ? 'bg-zinc-900 text-white' : 'text-zinc-600 hover:bg-zinc-100',
                                    !link.url && 'pointer-events-none opacity-40',
                                )}
                                dangerouslySetInnerHTML={{ __html: link.label }}
                            />
                        ))}
                    </div>
                )}
            </div>
        </AdminLayout>
    );
}

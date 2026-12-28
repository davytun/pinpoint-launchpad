import { Head, Link, router } from '@inertiajs/react';

import { ClockBadge, type Clock } from '@/components/partner/work-order-clock';
import AdminLayout from '@/layouts/admin-layout';

interface Row {
    id: string;
    reference: string;
    firm: string;
    client: string;
    stage_label: string;
    accepted_at: string;
    clock: Clock;
    memo: string;
    invoice: string;
}

interface PageProps {
    rows: Row[];
    firms: { id: string; name: string }[];
    filters: { firm: string | null; state: string | null };
}

const states = [
    { value: '', label: 'All states' },
    { value: 'overdue', label: 'Overdue' },
    { value: 'due_soon', label: 'Due soon' },
    { value: 'on_track', label: 'On track' },
    { value: 'paused', label: 'Paused' },
    { value: 'submitted', label: 'Submitted' },
];

const memoLabel: Record<string, string> = {
    not_submitted: 'Not submitted',
    under_review: 'Under review',
    returned: 'Returned',
    accepted: 'Accepted',
};
const field = 'h-9 rounded-lg border border-zinc-200 bg-white px-3 text-xs text-zinc-900';

export default function PartnerClocksIndex({ rows, firms, filters }: PageProps) {
    function filter(next: Partial<{ firm: string; state: string }>) {
        const merged = { firm: filters.firm ?? '', state: filters.state ?? '', ...next };
        router.get(route('admin.partner-clocks.index'), Object.fromEntries(Object.entries(merged).filter(([, v]) => v !== '')), {
            preserveState: true,
        });
    }

    return (
        <AdminLayout>
            <Head title="Turnaround clocks — Admin" />

            <div className="flex h-full max-h-full min-w-0 flex-1 flex-col overflow-hidden rounded-2xl border border-zinc-200/80 bg-white shadow-[0_1px_3px_rgba(0,0,0,0.03)] lg:rounded-[22px]">
                <div className="flex shrink-0 flex-col justify-between gap-3 border-b border-zinc-100 px-6 py-4 sm:flex-row sm:items-center">
                    <div>
                        <h1 className="text-[16.5px] font-bold tracking-tight text-zinc-950">Turnaround clocks</h1>
                        <p className="mt-0.5 text-[12px] text-zinc-500">
                            Accepted Work Orders across all firms, most urgent first. Calendar days, paused during information requests.
                        </p>
                    </div>
                    <div className="flex gap-2">
                        <select aria-label="Firm" value={filters.firm ?? ''} onChange={(e) => filter({ firm: e.target.value })} className={field}>
                            <option value="">All firms</option>
                            {firms.map((f) => (
                                <option key={f.id} value={f.id}>
                                    {f.name}
                                </option>
                            ))}
                        </select>
                        <select aria-label="State" value={filters.state ?? ''} onChange={(e) => filter({ state: e.target.value })} className={field}>
                            {states.map((s) => (
                                <option key={s.value} value={s.value}>
                                    {s.label}
                                </option>
                            ))}
                        </select>
                    </div>
                </div>

                <div className="min-h-0 flex-1 overflow-auto">
                    {rows.length === 0 ? (
                        <div className="py-20 text-center text-sm text-zinc-500">No running clocks match.</div>
                    ) : (
                        <table className="w-full border-collapse text-left text-xs">
                            <thead className="sticky top-0 z-10 border-b border-zinc-200/80 bg-zinc-50/95 backdrop-blur-xs">
                                <tr>
                                    {['Clock', 'Work Order', 'Client', 'Firm', 'Stage', 'Accepted', 'Memo', 'Invoice'].map((h) => (
                                        <th key={h} className="px-6 py-3 text-[11px] font-bold tracking-wider text-zinc-400 uppercase">
                                            {h}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-zinc-100">
                                {rows.map((r) => (
                                    <tr key={r.id} className="hover:bg-[#F9F9FB]">
                                        <td className="px-6 py-3">
                                            <ClockBadge clock={r.clock} />
                                        </td>
                                        <td className="px-6 py-3">
                                            <Link
                                                href={route('admin.partner-work-orders.show', { partnerWorkOrder: r.id })}
                                                className="font-semibold text-zinc-950 hover:text-[#3A54A5]"
                                            >
                                                {r.reference}
                                            </Link>
                                        </td>
                                        <td className="px-6 py-3 text-zinc-700">{r.client}</td>
                                        <td className="px-6 py-3 text-zinc-600">{r.firm}</td>
                                        <td className="px-6 py-3 text-zinc-600">{r.stage_label}</td>
                                        <td className="px-6 py-3 text-zinc-500">{r.accepted_at}</td>
                                        <td className="px-6 py-3 text-zinc-600">{memoLabel[r.memo] ?? r.memo}</td>
                                        <td className="px-6 py-3 text-zinc-600">{r.invoice}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    )}
                </div>
            </div>
        </AdminLayout>
    );
}

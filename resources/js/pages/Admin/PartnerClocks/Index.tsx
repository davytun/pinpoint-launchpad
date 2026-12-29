import { Head, Link, router } from '@inertiajs/react';

import { ClockBadge, type Clock } from '@/components/partner/work-order-clock';
import { AdminEmpty, AdminSurface, adminTableHead, AdminSelect } from '@/components/admin/ui';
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

            <AdminSurface
                title="Turnaround clocks"
                subtitle="Accepted Work Orders across all firms, most urgent first. Calendar days, paused during information requests."
                actions={
                    <>
                        <AdminSelect
                            compact
                            ariaLabel="Firm"
                            value={filters.firm ?? ''}
                            onChange={(v) => filter({ firm: v })}
                            options={[{ value: '', label: 'All firms' }, ...firms.map((f) => ({ value: f.id, label: f.name }))]}
                        />
                        <AdminSelect
                            compact
                            ariaLabel="State"
                            value={filters.state ?? ''}
                            onChange={(v) => filter({ state: v })}
                            options={states.map((s) => ({ value: s.value, label: s.label }))}
                        />
                    </>
                }
            >
                {rows.length === 0 ? (
                    <AdminEmpty>No running clocks match.</AdminEmpty>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[860px] border-collapse text-left">
                            <thead>
                                <tr className="border-b border-zinc-200">
                                    {['Clock', 'Work Order', 'Client', 'Firm', 'Stage', 'Accepted', 'Memo', 'Invoice'].map((h) => (
                                        <th key={h} className={adminTableHead}>
                                            {h}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                {rows.map((r) => (
                                    <tr key={r.id} className="border-b border-zinc-100 hover:bg-zinc-50/60">
                                        <td className="px-3 py-3.5 align-middle">
                                            <ClockBadge clock={r.clock} />
                                        </td>
                                        <td className="px-3 py-3.5 align-middle">
                                            <Link
                                                href={route('admin.partner-work-orders.show', { partnerWorkOrder: r.id })}
                                                className="font-semibold text-zinc-950 hover:text-[#3A54A5]"
                                            >
                                                {r.reference}
                                            </Link>
                                        </td>
                                        <td className="px-3 py-3.5 align-middle text-[13px] text-zinc-700">{r.client}</td>
                                        <td className="px-3 py-3.5 align-middle text-[13px] text-zinc-600">{r.firm}</td>
                                        <td className="px-3 py-3.5 align-middle text-[13px] text-zinc-600">{r.stage_label}</td>
                                        <td className="px-3 py-3.5 align-middle text-[13px] text-zinc-500">{r.accepted_at}</td>
                                        <td className="px-3 py-3.5 align-middle text-[13px] text-zinc-600">{memoLabel[r.memo] ?? r.memo}</td>
                                        <td className="px-3 py-3.5 align-middle text-[13px] text-zinc-600">{r.invoice}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </AdminSurface>
        </AdminLayout>
    );
}

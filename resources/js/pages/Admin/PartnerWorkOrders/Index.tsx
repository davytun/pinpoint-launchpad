import { Head, Link, router } from '@inertiajs/react';
import { Plus } from 'lucide-react';

import { AdminEmpty, AdminSurface, adminTableHead } from '@/components/admin/ui';
import { WorkOrderStatusBadge, type WorkOrderStatus } from '@/components/partner/work-order-status';
import AdminLayout from '@/layouts/admin-layout';
import { cn } from '@/lib/utils';

interface Order {
    id: string;
    reference: string;
    firm: string;
    client: string;
    stage_label: string;
    fee: string;
    target_turnaround_days: number;
    status: WorkOrderStatus;
    issued_at: string | null;
}

interface PageProps {
    orders: { data: Order[]; links: { url: string | null; label: string; active: boolean }[] };
    status: string | null;
}

const filters: { value: string; label: string }[] = [
    { value: '', label: 'All' },
    { value: 'held', label: 'Held' },
    { value: 'issued', label: 'Awaiting response' },
    { value: 'accepted', label: 'Accepted' },
    { value: 'declined', label: 'Declined' },
    { value: 'cancelled', label: 'Cancelled' },
];

export default function PartnerWorkOrdersIndex({ orders, status }: PageProps) {
    return (
        <AdminLayout>
            <Head title="Work Orders — Admin" />

            <AdminSurface
                title="Work Orders"
                subtitle="Legal review instructions issued to partner firms"
                actions={
                    <Link
                        href={route('admin.partner-work-orders.create')}
                        className="inline-flex items-center gap-1.5 rounded-xl bg-zinc-950 px-3.5 py-1.5 text-xs font-semibold text-white shadow-2xs transition-all hover:bg-zinc-800"
                    >
                        <Plus className="size-3.5" />
                        <span>Issue Work Order</span>
                    </Link>
                }
            >
                <div className="flex flex-wrap items-center gap-5">
                    {filters.map((f) => (
                        <button
                            key={f.value}
                            type="button"
                            onClick={() => router.get(route('admin.partner-work-orders.index'), f.value ? { status: f.value } : {}, { preserveState: true })}
                            className={cn(
                                'border-b-2 pb-1 text-[13px] font-medium transition-colors',
                                (status ?? '') === f.value ? 'border-[#3A54A5] text-zinc-950' : 'border-transparent text-zinc-500 hover:text-zinc-800',
                            )}
                        >
                            {f.label}
                        </button>
                    ))}
                </div>

                {orders.data.length === 0 ? (
                    <AdminEmpty>No Work Orders. Issue one to send a paid assessment to a partner firm.</AdminEmpty>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[920px] border-collapse text-left">
                            <thead>
                                <tr className="border-b border-zinc-200">
                                    {['Reference', 'Client', 'Firm', 'Stage', 'Fee', 'Target', 'Status', 'Issued'].map((h) => (
                                        <th key={h} className={adminTableHead}>
                                            {h}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                {orders.data.map((o) => (
                                    <tr key={o.id} className="border-b border-zinc-100 hover:bg-zinc-50/60">
                                        <td className="px-3 py-3.5 align-middle">
                                            <Link href={route('admin.partner-work-orders.show', { partnerWorkOrder: o.id })} className="text-[14px] font-semibold text-zinc-950 hover:text-[#3A54A5]">
                                                {o.reference}
                                            </Link>
                                        </td>
                                        <td className="px-3 py-3.5 align-middle text-[13px] text-zinc-900">{o.client}</td>
                                        <td className="px-3 py-3.5 align-middle text-[13px] text-zinc-600">{o.firm}</td>
                                        <td className="px-3 py-3.5 align-middle text-[13px] text-zinc-600">{o.stage_label}</td>
                                        <td className="px-3 py-3.5 align-middle text-[13px] tabular-nums text-zinc-600">{o.fee}</td>
                                        <td className="px-3 py-3.5 align-middle text-[13px] text-zinc-600">{o.target_turnaround_days} days</td>
                                        <td className="px-3 py-3.5 align-middle">
                                            <WorkOrderStatusBadge status={o.status} />
                                        </td>
                                        <td className="px-3 py-3.5 align-middle text-[12px] text-zinc-500">{o.issued_at ?? '—'}</td>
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

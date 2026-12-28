import { Head, Link, router } from '@inertiajs/react';
import { Plus } from 'lucide-react';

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

            <div className="flex h-full max-h-full min-w-0 flex-1 flex-col overflow-hidden rounded-2xl border border-zinc-200/80 bg-white shadow-[0_1px_3px_rgba(0,0,0,0.03)] lg:rounded-[22px]">
                <div className="flex shrink-0 flex-col justify-between gap-4 border-b border-zinc-100 px-6 py-4 sm:flex-row sm:items-center">
                    <div>
                        <h1 className="text-[16.5px] font-bold tracking-tight text-zinc-950">Work Orders</h1>
                        <p className="mt-0.5 text-[12px] text-zinc-500">Legal review instructions issued to partner firms</p>
                    </div>
                    <Link
                        href={route('admin.partner-work-orders.create')}
                        className="flex items-center justify-center gap-2 rounded-xl bg-zinc-900 px-4 py-2 text-xs font-semibold text-white shadow-2xs transition-colors hover:bg-zinc-800"
                    >
                        <Plus className="size-4" />
                        <span>Issue Work Order</span>
                    </Link>
                </div>

                <div className="flex shrink-0 flex-wrap gap-1.5 border-b border-zinc-100 px-6 py-3">
                    {filters.map((f) => (
                        <button
                            key={f.value}
                            onClick={() =>
                                router.get(route('admin.partner-work-orders.index'), f.value ? { status: f.value } : {}, { preserveState: true })
                            }
                            className={cn(
                                'rounded-full px-3 py-1 text-[12px] font-semibold transition-colors',
                                (status ?? '') === f.value ? 'bg-zinc-900 text-white' : 'bg-zinc-100 text-zinc-600 hover:bg-zinc-200',
                            )}
                        >
                            {f.label}
                        </button>
                    ))}
                </div>

                <div className="min-h-0 flex-1 overflow-auto">
                    {orders.data.length === 0 ? (
                        <div className="flex flex-col items-center justify-center py-20 text-center">
                            <h3 className="text-sm font-bold text-zinc-900">No Work Orders</h3>
                            <p className="mt-1 text-xs text-zinc-500">Issue one to send a paid assessment to a partner firm.</p>
                        </div>
                    ) : (
                        <table className="w-full border-collapse text-left text-xs">
                            <thead className="sticky top-0 z-10 border-b border-zinc-200/80 bg-zinc-50/95 backdrop-blur-xs">
                                <tr>
                                    {['Reference', 'Client', 'Firm', 'Stage', 'Fee', 'Target', 'Status', 'Issued'].map((h) => (
                                        <th key={h} className="px-6 py-3 text-[11px] font-bold tracking-wider text-zinc-400 uppercase">
                                            {h}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-zinc-100">
                                {orders.data.map((o) => (
                                    <tr key={o.id} className="transition-colors hover:bg-[#F9F9FB]">
                                        <td className="px-6 py-4">
                                            <Link
                                                href={route('admin.partner-work-orders.show', { partnerWorkOrder: o.id })}
                                                className="text-[13px] font-semibold text-zinc-950 hover:text-[#3A54A5]"
                                            >
                                                {o.reference}
                                            </Link>
                                        </td>
                                        <td className="px-6 py-4 text-[12.5px] font-medium text-zinc-700">{o.client}</td>
                                        <td className="px-6 py-4 text-[12.5px] text-zinc-600">{o.firm}</td>
                                        <td className="px-6 py-4 text-[12.5px] text-zinc-600">{o.stage_label}</td>
                                        <td className="px-6 py-4 text-[12.5px] text-zinc-600">{o.fee}</td>
                                        <td className="px-6 py-4 text-[12.5px] text-zinc-600">{o.target_turnaround_days} days</td>
                                        <td className="px-6 py-4">
                                            <WorkOrderStatusBadge status={o.status} />
                                        </td>
                                        <td className="px-6 py-4 text-[12.5px] text-zinc-500">{o.issued_at ?? '—'}</td>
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

import { AdminEmpty } from '@/components/admin/ui';
import { PartnerPage, partnerTableHead } from '@/components/partner/ui';
import { ClockBadge, type Clock } from '@/components/partner/work-order-clock';
import { WorkOrderStatusBadge, type WorkOrderStatus } from '@/components/partner/work-order-status';
import PartnerLayout from '@/layouts/partner-layout';
import { Head, Link } from '@inertiajs/react';

interface WorkOrderRow {
    id: string;
    reference: string;
    client: string;
    stage_label: string;
    jurisdictions: string[];
    target_turnaround_days: number;
    status: WorkOrderStatus;
    issued_at: string | null;
    clock: Clock | null;
}

interface DashboardProps {
    firm: { name: string };
    work_orders: WorkOrderRow[];
}

function formatDate(value: string | null) {
    return value ? new Date(value).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }) : '';
}

export default function PartnerDashboard({ firm, work_orders }: DashboardProps) {
    const awaiting = work_orders.filter((o) => o.status === 'issued').length;

    return (
        <PartnerLayout>
            <Head title="Work Orders — Pinpoint partners" />
            <PartnerPage
                title="Work Orders"
                description={`Work Orders issued to ${firm.name}. You only ever see the matters Pinpoint has instructed you on.`}
                meta={
                    <>
                        {awaiting > 0 && (
                            <span>
                                <span className="font-semibold text-zinc-900">{awaiting}</span> awaiting your response
                            </span>
                        )}
                        <span>
                            <span className="font-semibold text-zinc-900">{work_orders.length}</span>{' '}
                            {work_orders.length === 1 ? 'Work Order' : 'Work Orders'}
                        </span>
                    </>
                }
            >
                {work_orders.length === 0 ? (
                    <AdminEmpty>No Work Orders yet. When Pinpoint issues you one, you will be emailed and it will appear here.</AdminEmpty>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[760px] border-collapse text-left">
                            <thead>
                                <tr className="border-b border-zinc-200">
                                    {['Reference', 'Client', 'Stage', 'Jurisdictions', 'Target', 'Status', 'Issued'].map((h) => (
                                        <th key={h} className={partnerTableHead}>
                                            {h}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                {work_orders.map((o) => (
                                    <tr key={o.id} className="border-b border-zinc-100 hover:bg-zinc-50/60">
                                        <td className="px-3 py-3.5 align-middle">
                                            <Link
                                                href={route('partner.work-orders.show', { workOrder: o.id })}
                                                className="text-[14px] font-semibold text-zinc-950 hover:text-[#3A54A5]"
                                            >
                                                {o.reference}
                                            </Link>
                                        </td>
                                        <td className="px-3 py-3.5 align-middle text-[13px] text-zinc-900">{o.client}</td>
                                        <td className="px-3 py-3.5 align-middle text-[13px] text-zinc-600">{o.stage_label}</td>
                                        <td className="px-3 py-3.5 align-middle text-[13px] text-zinc-600">{o.jurisdictions.join(', ')}</td>
                                        <td className="px-3 py-3.5 align-middle text-[13px] text-zinc-600">{o.target_turnaround_days} days</td>
                                        <td className="px-3 py-3.5 align-middle">
                                            <div className="flex flex-wrap items-center gap-1.5">
                                                <WorkOrderStatusBadge status={o.status} />
                                                {o.clock && <ClockBadge clock={o.clock} />}
                                            </div>
                                        </td>
                                        <td className="px-3 py-3.5 align-middle text-[12px] text-zinc-500">{formatDate(o.issued_at)}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </PartnerPage>
        </PartnerLayout>
    );
}

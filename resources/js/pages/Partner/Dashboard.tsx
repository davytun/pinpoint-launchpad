import { ClockBadge, type Clock } from '@/components/partner/work-order-clock';
import { WorkOrderStatusBadge, type WorkOrderStatus } from '@/components/partner/work-order-status';
import PartnerLayout from '@/layouts/partner-layout';
import { Head, Link } from '@inertiajs/react';
import { ChevronRight, Inbox } from 'lucide-react';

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
            <h1 className="text-2xl font-black tracking-tight">Work Orders</h1>
            <p className="mt-2 text-sm leading-6 text-zinc-600">
                Work Orders issued to {firm.name}. You only ever see the matters Pinpoint has instructed you on.
                {awaiting > 0 ? ` ${awaiting} awaiting your response.` : ''}
            </p>

            {work_orders.length === 0 ? (
                <section className="mt-8 flex flex-col items-center gap-3 rounded-2xl border border-white/80 bg-white p-12 text-center shadow-[0_20px_55px_rgba(33,56,120,0.10)]">
                    <div className="flex size-11 items-center justify-center rounded-xl bg-[#3A54A5]/10 text-[#3A54A5]">
                        <Inbox aria-hidden="true" />
                    </div>
                    <h2 className="text-base font-semibold">No Work Orders yet</h2>
                    <p className="max-w-sm text-sm leading-6 text-zinc-600">
                        When Pinpoint issues you a Work Order you will be notified by email and it will appear in this inbox.
                    </p>
                </section>
            ) : (
                <ul className="mt-8 space-y-3">
                    {work_orders.map((o) => (
                        <li key={o.id}>
                            <Link
                                href={route('partner.work-orders.show', { workOrder: o.id })}
                                className="flex items-center justify-between gap-4 rounded-2xl border border-white/80 bg-white p-5 shadow-[0_12px_35px_rgba(33,56,120,0.08)] transition hover:border-[#3A54A5]/30"
                            >
                                <div className="min-w-0">
                                    <div className="flex flex-wrap items-center gap-3">
                                        <span className="text-sm font-bold text-zinc-950">{o.reference}</span>
                                        <WorkOrderStatusBadge status={o.status} />
                                        {o.clock && <ClockBadge clock={o.clock} />}
                                    </div>
                                    <p className="mt-1 truncate text-sm font-semibold text-zinc-800">{o.client}</p>
                                    <p className="mt-0.5 text-xs text-zinc-500">
                                        {o.stage_label} · {o.jurisdictions.join(', ')} · {o.target_turnaround_days}-day target · Issued{' '}
                                        {formatDate(o.issued_at)}
                                    </p>
                                </div>
                                <ChevronRight className="size-5 shrink-0 text-zinc-400" aria-hidden="true" />
                            </Link>
                        </li>
                    ))}
                </ul>
            )}
        </PartnerLayout>
    );
}

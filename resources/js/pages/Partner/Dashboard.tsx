import { PartnerEmpty, PartnerPage } from '@/components/partner/ui';
import { ClockBadge, type Clock } from '@/components/partner/work-order-clock';
import { WorkOrderStatusBadge, type WorkOrderStatus } from '@/components/partner/work-order-status';
import PartnerLayout from '@/layouts/partner-layout';
import { Head, Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';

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
                eyebrow="Partner portal"
                title="Work Orders"
                description={`Work Orders issued to ${firm.name}. You only ever see the matters Pinpoint has instructed you on.`}
                meta={
                    <>
                        {awaiting > 0 && (
                            <span>
                                <span className="font-mono font-semibold text-zinc-900">{awaiting}</span> awaiting your response
                            </span>
                        )}
                        <span>
                            <span className="font-mono font-semibold text-zinc-900">{work_orders.length}</span>{' '}
                            {work_orders.length === 1 ? 'Work Order' : 'Work Orders'}
                        </span>
                    </>
                }
            >
                {work_orders.length === 0 ? (
                    <PartnerEmpty title="No Work Orders yet">
                        When Pinpoint issues you a Work Order you will be notified by email and it will appear in this inbox.
                    </PartnerEmpty>
                ) : (
                    <div className="space-y-3">
                        {work_orders.map((o) => (
                            <Link
                                key={o.id}
                                href={route('partner.work-orders.show', { workOrder: o.id })}
                                className="group grid gap-4 rounded-xl border border-zinc-200 bg-white px-4 py-6 transition-colors hover:border-zinc-300 hover:shadow-sm sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center"
                            >
                                <div className="min-w-0">
                                    <div className="flex flex-wrap items-center gap-3">
                                        <h2 className="font-mono text-base font-semibold text-zinc-950">{o.reference}</h2>
                                        <WorkOrderStatusBadge status={o.status} />
                                        {o.clock && <ClockBadge clock={o.clock} />}
                                    </div>
                                    <p className="mt-1.5 truncate text-sm font-semibold text-zinc-800">{o.client}</p>
                                    <p className="mt-1 text-sm text-zinc-500">
                                        {o.stage_label} · {o.jurisdictions.join(', ')} · {o.target_turnaround_days}-day target · Issued{' '}
                                        {formatDate(o.issued_at)}
                                    </p>
                                </div>
                                <span className="inline-flex items-center gap-1.5 text-sm font-semibold text-zinc-900">
                                    Open <ArrowRight className="size-4 transition-transform group-hover:translate-x-1" />
                                </span>
                            </Link>
                        ))}
                    </div>
                )}
            </PartnerPage>
        </PartnerLayout>
    );
}

import { ClarificationThread, type ThreadMessage } from '@/components/partner/clarification-thread';
import { ClockPanel, type Clock } from '@/components/partner/work-order-clock';
import { WorkOrderStatusBadge, type WorkOrderStatus } from '@/components/partner/work-order-status';
import { Button } from '@/components/ui/button';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import PartnerLayout from '@/layouts/partner-layout';
import { cn } from '@/lib/utils';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { ArrowLeft, ChevronRight, FileText, LoaderCircle } from 'lucide-react';
import { useState, type FormEvent, type ReactNode } from 'react';

interface Order {
    id: string;
    reference: string;
    client: string;
    stage_label: string;
    scope: string;
    jurisdictions: string[];
    fee_amount: number;
    currency: string;
    target_turnaround_days: number;
    hours_guide: number | null;
    status: WorkOrderStatus;
    issued_at: string | null;
    responded_at: string | null;
    accepted_at: string | null;
    responded_by: string | null;
    conflict_confirmed_at: string | null;
    decline_reason: string | null;
    clock: Clock | null;
}

const dateTime = (value: string | null) =>
    value ? new Date(value).toLocaleString('en-GB', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : '';

function Row({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="grid gap-1 py-3 sm:grid-cols-[170px_1fr]">
            <dt className="text-[12px] font-bold tracking-wide text-zinc-500 uppercase">{label}</dt>
            <dd className="text-sm text-zinc-900">{children}</dd>
        </div>
    );
}

interface DocumentRow {
    id: string;
    name: string;
    category: string;
    page_count: number | null;
    viewable: boolean;
}

interface ShowProps {
    order: Order;
    can_respond: boolean;
    documents: DocumentRow[];
    access_ends_at: string | null;
    access_closed: boolean;
    memo: { state: 'not_submitted' | 'under_review' | 'returned' | 'accepted'; at: string | null };
    invoice: { status: string; label: string; reference: string | null; updated_at: string | null };
    thread: ThreadMessage[];
    thread_open: boolean;
}

export default function PartnerWorkOrderShow({
    order,
    can_respond,
    documents,
    access_ends_at,
    access_closed,
    memo,
    invoice,
    thread,
    thread_open,
}: ShowProps) {
    const { flash } = usePage<{ flash: { success?: string; error?: string } }>().props;
    const [mode, setMode] = useState<'accept' | 'decline' | null>(null);
    const accept = useForm({ conflict_check: false as boolean });
    const decline = useForm({ reason: '' });

    function submitAccept(e: FormEvent) {
        e.preventDefault();
        accept.post(route('partner.work-orders.accept', { workOrder: order.id }), { preserveScroll: true, onSuccess: () => setMode(null) });
    }

    function submitDecline(e: FormEvent) {
        e.preventDefault();
        decline.post(route('partner.work-orders.decline', { workOrder: order.id }), { preserveScroll: true, onSuccess: () => setMode(null) });
    }

    return (
        <PartnerLayout>
            <Head title={`${order.reference} — Pinpoint partners`} />

            <Link
                href={route('partner.dashboard')}
                className="inline-flex items-center gap-2 text-sm font-semibold text-zinc-600 transition-colors hover:text-zinc-950"
            >
                <ArrowLeft className="size-4" /> All Work Orders
            </Link>

            <div className="mt-5 flex flex-wrap items-center justify-between gap-3">
                <div className="flex items-center gap-3">
                    <h1 className="text-2xl font-black tracking-tight">{order.reference}</h1>
                    <WorkOrderStatusBadge status={order.status} />
                </div>
                {can_respond && (
                    <div className="flex gap-2">
                        <Button variant="outline" onClick={() => setMode('decline')}>
                            Decline
                        </Button>
                        <Button onClick={() => setMode('accept')}>Accept</Button>
                    </div>
                )}
            </div>

            {(flash?.success || flash?.error) && (
                <p
                    role="status"
                    className={cn(
                        'mt-4 rounded-xl px-4 py-2.5 text-sm font-semibold',
                        flash.error ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700',
                    )}
                >
                    {flash.success ?? flash.error}
                </p>
            )}

            {order.status === 'issued' && !can_respond && (
                <p role="note" className="mt-4 rounded-xl bg-[#3A54A5]/10 px-4 py-3 text-sm text-[#2D4182]">
                    A firm admin or supervising lawyer needs to accept or decline this Work Order.
                </p>
            )}

            <dl className="mt-6 divide-y divide-zinc-100 rounded-2xl border border-white/80 bg-white px-5 shadow-[0_20px_55px_rgba(33,56,120,0.10)] sm:px-6">
                <Row label="Client">{order.client}</Row>
                <Row label="Stage">
                    {order.stage_label}
                    {order.hours_guide ? <span className="text-zinc-500"> · about {order.hours_guide} hours per market</span> : null}
                </Row>
                <Row label="Jurisdictions">{order.jurisdictions.join(', ')}</Row>
                <Row label="Scope">
                    <p className="whitespace-pre-line">{order.scope}</p>
                </Row>
                <Row label="Fee">
                    {order.fee_amount.toLocaleString('en-GB')} {order.currency}
                </Row>
                <Row label="Target turnaround">{order.target_turnaround_days} days from acceptance</Row>
                <Row label="Issued">{dateTime(order.issued_at)}</Row>
                {order.status === 'accepted' && (
                    <>
                        <Row label="Accepted">
                            {dateTime(order.accepted_at)} by {order.responded_by}
                        </Row>
                        <Row label="Conflict check">Confirmed {dateTime(order.conflict_confirmed_at)}</Row>
                    </>
                )}
                {order.status === 'declined' && (
                    <>
                        <Row label="Declined">
                            {dateTime(order.responded_at)} by {order.responded_by}
                        </Row>
                        <Row label="Reason">{order.decline_reason}</Row>
                    </>
                )}
            </dl>

            {order.status === 'accepted' && (
                <Link
                    href={route('partner.work-orders.findings.index', { workOrder: order.id })}
                    className="mt-6 flex items-center justify-between gap-3 rounded-2xl border border-white/80 bg-white p-5 shadow-[0_12px_35px_rgba(33,56,120,0.08)] transition hover:border-[#3A54A5]/30"
                >
                    <span>
                        <span className="block text-sm font-bold text-zinc-950">Findings and sign-off</span>
                        <span className="block text-xs text-zinc-500">
                            Rate each legal matter, get it signed off, then submit to Pinpoint. You can also raise a red flag here.
                        </span>
                    </span>
                    <ChevronRight className="size-5 shrink-0 text-zinc-400" aria-hidden="true" />
                </Link>
            )}

            {order.status === 'accepted' && (
                <section className="mt-6 rounded-2xl border border-white/80 bg-white p-5 shadow-[0_12px_35px_rgba(33,56,120,0.08)] sm:p-6">
                    <h2 className="text-sm font-bold text-zinc-950">Turnaround, memo and invoice</h2>
                    {order.clock && (
                        <div className="mt-3">
                            <ClockPanel clock={order.clock} />
                        </div>
                    )}
                    <dl className="mt-4 grid gap-3 sm:grid-cols-2">
                        <div>
                            <dt className="text-[11px] font-bold tracking-wide text-zinc-500 uppercase">Findings memo</dt>
                            <dd className="mt-0.5 text-sm text-zinc-900">
                                {
                                    {
                                        not_submitted: 'Not submitted yet',
                                        under_review: 'Submitted, under Pinpoint review',
                                        returned: 'Returned for changes',
                                        accepted: 'Accepted by Pinpoint',
                                    }[memo.state]
                                }
                                {memo.state === 'accepted' && memo.at ? `, ${dateTime(memo.at)}` : ''}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-[11px] font-bold tracking-wide text-zinc-500 uppercase">Invoice</dt>
                            <dd className="mt-0.5 text-sm text-zinc-900">
                                {invoice.label}
                                {invoice.reference ? ` · ${invoice.reference}` : ''}
                            </dd>
                        </div>
                    </dl>
                </section>
            )}

            {access_closed && (
                <p role="note" className="mt-6 rounded-xl bg-zinc-100 px-4 py-3 text-sm text-zinc-700">
                    Document access for this Work Order has ended. Your findings remain on record.
                </p>
            )}

            {order.status === 'accepted' && !access_closed && (
                <section className="mt-6 rounded-2xl border border-white/80 bg-white p-5 shadow-[0_20px_55px_rgba(33,56,120,0.10)] sm:p-6">
                    <div className="flex flex-wrap items-baseline justify-between gap-2">
                        <h2 className="text-sm font-bold text-zinc-950">Client documents</h2>
                        {access_ends_at && <p className="text-xs text-zinc-500">Access ends {dateTime(access_ends_at)}</p>}
                    </div>
                    <p className="mt-1 text-xs leading-relaxed text-zinc-500">
                        View-only. Every page is watermarked with your name and firm, and each time you open a document it is logged. Do not
                        photograph or share the screen.
                    </p>
                    {documents.length === 0 ? (
                        <p className="mt-4 text-sm text-zinc-500">
                            Pinpoint has not attached any documents yet. You will be emailed when they are ready.
                        </p>
                    ) : (
                        <ul className="mt-4 divide-y divide-zinc-100">
                            {documents.map((d) => (
                                <li key={d.id}>
                                    {d.viewable ? (
                                        <Link
                                            href={route('partner.work-orders.documents.show', { workOrder: order.id, attachment: d.id })}
                                            className="flex items-center justify-between gap-3 py-3 hover:text-[#3A54A5]"
                                        >
                                            <span className="flex min-w-0 items-center gap-3">
                                                <FileText className="size-4 shrink-0 text-zinc-400" aria-hidden="true" />
                                                <span className="min-w-0">
                                                    <span className="block truncate text-sm font-semibold">{d.name}</span>
                                                    <span className="block text-xs text-zinc-500">
                                                        {d.category}
                                                        {d.page_count ? ` · ${d.page_count} pages` : ''}
                                                    </span>
                                                </span>
                                            </span>
                                            <ChevronRight className="size-4 shrink-0 text-zinc-400" aria-hidden="true" />
                                        </Link>
                                    ) : (
                                        <div className="flex items-center gap-3 py-3 opacity-60">
                                            <FileText className="size-4 shrink-0 text-zinc-400" aria-hidden="true" />
                                            <span className="min-w-0">
                                                <span className="block truncate text-sm font-semibold">{d.name}</span>
                                                <span className="block text-xs text-zinc-500">Being prepared by Pinpoint</span>
                                            </span>
                                        </div>
                                    )}
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            )}

            {(order.status === 'issued' || order.status === 'accepted' || thread.length > 0) && (
                <div className="mt-6">
                    <ClarificationThread
                        messages={thread}
                        postUrl={route('partner.work-orders.clarifications.store', { workOrder: order.id })}
                        side="firm"
                        open={thread_open}
                        canRequest={order.status === 'accepted' && memo.state !== 'under_review' && memo.state !== 'accepted'}
                    />
                </div>
            )}

            <Dialog open={mode === 'accept'} onOpenChange={(open) => !open && setMode(null)}>
                <DialogContent>
                    <form onSubmit={submitAccept} className="space-y-4">
                        <DialogHeader>
                            <DialogTitle>Accept {order.reference}</DialogTitle>
                            <DialogDescription>Accepting starts your turnaround clock and opens the matter for review.</DialogDescription>
                        </DialogHeader>
                        <label className="flex items-start gap-3 text-sm text-zinc-800">
                            <input
                                type="checkbox"
                                checked={accept.data.conflict_check}
                                onChange={(e) => accept.setData('conflict_check', e.target.checked)}
                                className="mt-0.5 size-4 accent-[#3A54A5]"
                            />
                            <span>
                                I confirm our firm has run its conflict check for {order.client} and found no conflict. Our name and the time of
                                acceptance are recorded.
                            </span>
                        </label>
                        {accept.errors.conflict_check && (
                            <p role="alert" className="text-xs font-semibold text-rose-600">
                                {accept.errors.conflict_check}
                            </p>
                        )}
                        <DialogFooter>
                            <DialogClose asChild>
                                <Button type="button" variant="outline">
                                    Cancel
                                </Button>
                            </DialogClose>
                            <Button type="submit" disabled={accept.processing || !accept.data.conflict_check}>
                                {accept.processing && <LoaderCircle data-icon="inline-start" className="animate-spin" />}
                                Accept Work Order
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog open={mode === 'decline'} onOpenChange={(open) => !open && setMode(null)}>
                <DialogContent>
                    <form onSubmit={submitDecline} className="space-y-4">
                        <DialogHeader>
                            <DialogTitle>Decline {order.reference}</DialogTitle>
                            <DialogDescription>Pinpoint is told straight away and will reassign the review.</DialogDescription>
                        </DialogHeader>
                        <div>
                            <label htmlFor="decline_reason" className="mb-1.5 block text-[12px] font-bold tracking-wide text-zinc-600 uppercase">
                                Reason
                            </label>
                            <textarea
                                id="decline_reason"
                                value={decline.data.reason}
                                onChange={(e) => decline.setData('reason', e.target.value)}
                                rows={3}
                                maxLength={500}
                                required
                                className="w-full rounded-xl border border-zinc-200 bg-white px-3.5 py-2.5 text-sm text-zinc-950"
                            />
                            {decline.errors.reason && (
                                <p role="alert" className="mt-1.5 text-xs font-semibold text-rose-600">
                                    {decline.errors.reason}
                                </p>
                            )}
                        </div>
                        <DialogFooter>
                            <DialogClose asChild>
                                <Button type="button" variant="outline">
                                    Cancel
                                </Button>
                            </DialogClose>
                            <Button type="submit" variant="destructive" disabled={decline.processing}>
                                {decline.processing && <LoaderCircle data-icon="inline-start" className="animate-spin" />}
                                Decline Work Order
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </PartnerLayout>
    );
}

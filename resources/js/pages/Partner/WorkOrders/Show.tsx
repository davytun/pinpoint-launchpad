import { ClarificationThread, type ThreadMessage } from '@/components/partner/clarification-thread';
import { PartnerButton as Button, PartnerCard, PartnerNotice, PartnerPage, partnerField, partnerLabel } from '@/components/partner/ui';
import { ClockPanel, type Clock } from '@/components/partner/work-order-clock';
import { WorkOrderStatusBadge, type WorkOrderStatus } from '@/components/partner/work-order-status';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import PartnerLayout from '@/layouts/partner-layout';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { ArrowRight, FileText, LoaderCircle } from 'lucide-react';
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
            <dt className="text-[12px] font-semibold text-zinc-500">{label}</dt>
            <dd className="text-[13px] text-zinc-900">{children}</dd>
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
    matters: { name: string; stage: number }[];
    document_summary: { count: number; pages: number };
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
    matters,
    document_summary,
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

            <PartnerPage
                eyebrow="Work Order"
                title={order.reference}
                back={{ href: route('partner.dashboard'), label: 'All Work Orders' }}
                meta={<WorkOrderStatusBadge status={order.status} />}
                actions={
                    can_respond ? (
                        <>
                            <Button variant="outline" onClick={() => setMode('decline')}>
                                Decline
                            </Button>
                            <Button onClick={() => setMode('accept')}>Accept</Button>
                        </>
                    ) : undefined
                }
            >
                {(flash?.success || flash?.error) && (
                    <PartnerNotice tone={flash.error ? 'error' : 'success'}>{flash.success ?? flash.error}</PartnerNotice>
                )}

                {order.status === 'issued' && !can_respond && (
                    <PartnerNotice>A firm admin or supervising lawyer needs to accept or decline this Work Order.</PartnerNotice>
                )}

                <PartnerCard title="Details">
                    <dl className="-mt-1 divide-y divide-zinc-100">
                        <Row label="Client">{order.client}</Row>
                        <Row label="Stage">
                            {order.stage_label}
                            {order.hours_guide ? <span className="text-zinc-500"> · about {order.hours_guide} hours per market</span> : null}
                        </Row>
                        <Row label="Jurisdictions">{order.jurisdictions.join(', ')}</Row>
                        <Row label="Scope">
                            <p className="whitespace-pre-line">{order.scope}</p>
                        </Row>
                        <Row label="Documents">
                            {document_summary.count === 0 ? (
                                <span className="text-zinc-500">None attached yet. Pinpoint adds them as the review goes on.</span>
                            ) : (
                                <>
                                    {document_summary.count} {document_summary.count === 1 ? 'document' : 'documents'}
                                    {document_summary.pages > 0 && `, ${document_summary.pages} ${document_summary.pages === 1 ? 'page' : 'pages'}`}
                                    <span className="text-zinc-500"> · you can open them once you accept</span>
                                </>
                            )}
                        </Row>
                        <Row label="Fee">
                            <span className="font-mono">
                                {order.fee_amount.toLocaleString('en-GB')} {order.currency}
                            </span>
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
                </PartnerCard>

                <PartnerCard title={`Matters you will rate (${matters.length})`}>
                    <ul className="grid gap-x-8 gap-y-1.5 text-[13px] text-zinc-800 sm:grid-cols-2">
                        {matters.map((m) => (
                            <li key={m.name} className="flex gap-2">
                                <span className="mt-[7px] size-1 shrink-0 rounded-full bg-zinc-400" aria-hidden="true" />
                                {m.name}
                            </li>
                        ))}
                    </ul>
                    <p className="mt-3 text-xs text-zinc-500">
                        Each matter gets a rating and a short finding of up to 40 words, then a supervising lawyer signs off.
                    </p>
                </PartnerCard>

                {order.status === 'accepted' && (
                    <Link
                        href={route('partner.work-orders.findings.index', { workOrder: order.id })}
                        className="group flex items-center justify-between gap-4 rounded-2xl border border-zinc-200/80 bg-white px-5 py-4 shadow-2xs transition-colors hover:bg-zinc-50/60"
                    >
                        <span>
                            <span className="block text-[14px] font-semibold text-zinc-950">Findings and sign-off</span>
                            <span className="mt-1 block text-[13px] text-zinc-500">
                                Rate each legal matter, get it signed off, then submit to Pinpoint. You can also raise a red flag here.
                            </span>
                        </span>
                        <span className="inline-flex shrink-0 items-center gap-1.5 text-[13px] font-semibold text-zinc-900">
                            Open <ArrowRight className="size-4 transition-transform group-hover:translate-x-1" />
                        </span>
                    </Link>
                )}

                {order.status === 'accepted' && (
                    <PartnerCard title="Turnaround, memo and invoice">
                        {order.clock && <ClockPanel clock={order.clock} />}
                        <dl className="mt-4 grid gap-4 sm:grid-cols-2">
                            <div>
                                <dt className="text-[12px] font-semibold text-zinc-500">Findings memo</dt>
                                <dd className="mt-0.5 text-[13px] text-zinc-900">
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
                                <dt className="text-[12px] font-semibold text-zinc-500">Invoice</dt>
                                <dd className="mt-0.5 text-[13px] text-zinc-900">
                                    {invoice.label}
                                    {invoice.reference ? ` · ${invoice.reference}` : ''}
                                </dd>
                            </div>
                        </dl>
                    </PartnerCard>
                )}

                {access_closed && (
                    <PartnerNotice tone="warning">Document access for this Work Order has ended. Your findings remain on record.</PartnerNotice>
                )}

                {order.status === 'accepted' && !access_closed && (
                    <PartnerCard
                        title="Client documents"
                        badge={access_ends_at ? <span className="text-xs text-zinc-500">Access ends {dateTime(access_ends_at)}</span> : undefined}
                    >
                        <p className="text-xs leading-relaxed text-zinc-500">
                            View-only. Every page is watermarked with your name and firm, and each time you open a document it is logged. Do not
                            photograph or share the screen.
                        </p>
                        {documents.length === 0 ? (
                            <p className="mt-4 text-[13px] text-zinc-500">
                                Pinpoint has not attached any documents yet. You will be emailed when they are ready.
                            </p>
                        ) : (
                            <ul className="mt-3 divide-y divide-zinc-100">
                                {documents.map((d) => (
                                    <li key={d.id}>
                                        {d.viewable ? (
                                            <Link
                                                href={route('partner.work-orders.documents.show', { workOrder: order.id, attachment: d.id })}
                                                className="group flex items-center justify-between gap-3 py-3 hover:text-[#3A54A5]"
                                            >
                                                <span className="flex min-w-0 items-center gap-3">
                                                    <span className="flex size-9 shrink-0 items-center justify-center rounded-lg bg-zinc-100 text-zinc-600">
                                                        <FileText className="size-4" aria-hidden="true" />
                                                    </span>
                                                    <span className="min-w-0">
                                                        <span className="block truncate text-[13px] font-semibold text-zinc-900">{d.name}</span>
                                                        <span className="block text-xs text-zinc-500">
                                                            {d.category}
                                                            {d.page_count ? ` · ${d.page_count} ${d.page_count === 1 ? 'page' : 'pages'}` : ''}
                                                        </span>
                                                    </span>
                                                </span>
                                                <span className="inline-flex shrink-0 items-center gap-1.5 text-[13px] font-semibold text-zinc-900">
                                                    View <ArrowRight className="size-4 transition-transform group-hover:translate-x-1" />
                                                </span>
                                            </Link>
                                        ) : (
                                            <div className="flex items-center gap-3 py-3 opacity-60">
                                                <span className="flex size-9 shrink-0 items-center justify-center rounded-lg bg-zinc-100 text-zinc-600">
                                                    <FileText className="size-4" aria-hidden="true" />
                                                </span>
                                                <span className="min-w-0">
                                                    <span className="block truncate text-[13px] font-semibold text-zinc-900">{d.name}</span>
                                                    <span className="block text-xs text-zinc-500">Being prepared by Pinpoint</span>
                                                </span>
                                            </div>
                                        )}
                                    </li>
                                ))}
                            </ul>
                        )}
                    </PartnerCard>
                )}

                {(order.status === 'issued' || order.status === 'accepted' || thread.length > 0) && (
                    <ClarificationThread
                        messages={thread}
                        postUrl={route('partner.work-orders.clarifications.store', { workOrder: order.id })}
                        side="firm"
                        open={thread_open}
                        canRequest={order.status === 'accepted' && memo.state !== 'under_review' && memo.state !== 'accepted'}
                    />
                )}
            </PartnerPage>

            <Dialog open={mode === 'accept'} onOpenChange={(open) => !open && setMode(null)}>
                <DialogContent>
                    <form onSubmit={submitAccept} className="space-y-4">
                        <DialogHeader>
                            <DialogTitle>Accept {order.reference}</DialogTitle>
                            <DialogDescription>Accepting starts your turnaround clock and opens the matter for review.</DialogDescription>
                        </DialogHeader>
                        <label className="flex items-start gap-3 text-[13px] text-zinc-800">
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
                                {accept.processing && <LoaderCircle className="size-3.5 animate-spin" />}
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
                            <label htmlFor="decline_reason" className={partnerLabel}>
                                Reason
                            </label>
                            <textarea
                                id="decline_reason"
                                value={decline.data.reason}
                                onChange={(e) => decline.setData('reason', e.target.value)}
                                rows={3}
                                maxLength={500}
                                required
                                className={partnerField}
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
                                {decline.processing && <LoaderCircle className="size-3.5 animate-spin" />}
                                Decline Work Order
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </PartnerLayout>
    );
}

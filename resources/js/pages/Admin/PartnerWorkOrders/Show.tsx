import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { ArrowLeft, LoaderCircle } from 'lucide-react';
import { useState, type FormEvent } from 'react';

import { WorkOrderDocuments, type AttachedDocument, type AvailableDocument } from '@/components/admin/work-order-documents';
import { WorkOrderFindingsReview, type FindingRow, type RedFlagRow } from '@/components/admin/work-order-findings-review';
import { ClarificationThread, type ThreadMessage } from '@/components/partner/clarification-thread';
import { ClockPanel, type Clock } from '@/components/partner/work-order-clock';
import { WorkOrderStatusBadge, type WorkOrderStatus } from '@/components/partner/work-order-status';
import { Button } from '@/components/ui/button';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import AdminLayout from '@/layouts/admin-layout';
import { cn } from '@/lib/utils';

interface Order {
    id: string;
    reference: string;
    firm: string;
    firm_id: string;
    client: string;
    stage_label: string;
    fee: string;
    target_turnaround_days: number;
    status: WorkOrderStatus;
    issued_at: string | null;
    accepted_at: string | null;
    scope: string;
    jurisdictions: string[];
    hours_guide: number | null;
    issued_by: string | null;
    is_related_party: boolean | null;
    founder_notified_at: string | null;
    release_after: string | null;
    founder_response: 'proceed' | 'different_firm' | null;
    founder_responded_at: string | null;
    founder_response_note: string | null;
    released_via: string | null;
    responded_by: string | null;
    responded_at: string | null;
    conflict_confirmed_at: string | null;
    decline_reason: string | null;
    cancelled_at: string | null;
    cancel_reason: string | null;
    is_open: boolean;
    access_ends_at: string | null;
    access_open: boolean;
    review_state: 'in_progress' | 'submitted' | 'accepted';
    findings_return_note: string | null;
    findings_submitted_at: string | null;
    findings_accepted_at: string | null;
}

interface InvoiceData {
    status: string;
    reference: string | null;
    updated_at: string | null;
    options: Record<string, string>;
}

function Row({ label, children }: { label: string; children: React.ReactNode }) {
    return (
        <div className="grid gap-1 py-3 sm:grid-cols-[180px_1fr]">
            <dt className="text-[12px] font-bold tracking-wide text-zinc-500 uppercase">{label}</dt>
            <dd className="text-sm text-zinc-900">{children}</dd>
        </div>
    );
}

export default function PartnerWorkOrderShow({
    order,
    attached_documents,
    available_documents,
    findings,
    red_flags,
    clock,
    memo,
    invoice,
    thread,
    thread_open,
}: {
    order: Order;
    attached_documents: AttachedDocument[];
    available_documents: AvailableDocument[];
    findings: FindingRow[];
    red_flags: RedFlagRow[];
    clock: Clock | null;
    memo: { state: string; at: string | null };
    invoice: InvoiceData;
    thread: ThreadMessage[];
    thread_open: boolean;
}) {
    const invoiceForm = useForm({ invoice_status: invoice.status, invoice_reference: invoice.reference ?? '' });
    const { flash, errors } = usePage<{ flash: { success?: string; error?: string; info?: string }; errors: Record<string, string> }>().props;
    const [cancelling, setCancelling] = useState(false);
    const [busy, setBusy] = useState(false);
    const cancelForm = useForm({ reason: '' });

    function cancel(e: FormEvent) {
        e.preventDefault();
        cancelForm.post(route('admin.partner-work-orders.cancel', { partnerWorkOrder: order.id }), {
            preserveScroll: true,
            onSuccess: () => setCancelling(false),
        });
    }

    // Releasing early, or against the founder's wish for a different firm, needs an explicit override.
    const needsOverride = order.founder_response === 'different_firm' || (order.founder_response === null && order.release_after !== null);

    function release() {
        if (needsOverride && !window.confirm('Release this order to the firm without the founder\'s go-ahead? This is recorded as an override.')) {
            return;
        }

        router.post(
            route('admin.partner-work-orders.release', { partnerWorkOrder: order.id }),
            needsOverride ? { override: true } : {},
            { preserveScroll: true, onStart: () => setBusy(true), onFinish: () => setBusy(false) },
        );
    }

    return (
        <AdminLayout>
            <Head title={`${order.reference} — Work Orders`} />

            <div className="mx-auto w-full max-w-4xl space-y-6 px-4 py-6 sm:px-6 lg:py-8">
                <Link
                    href={route('admin.partner-work-orders.index')}
                    className="inline-flex items-center gap-2 text-sm font-semibold text-zinc-600 transition-colors hover:text-zinc-950"
                >
                    <ArrowLeft className="size-4" /> Back to Work Orders
                </Link>

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div className="flex items-center gap-3">
                        <h1 className="text-2xl font-extrabold tracking-tight text-zinc-950">{order.reference}</h1>
                        <WorkOrderStatusBadge status={order.status} />
                    </div>
                    <div className="flex gap-2">
                        {order.status === 'held' && (
                            <Button onClick={release} disabled={busy}>
                                {busy && <LoaderCircle data-icon="inline-start" className="animate-spin" />}
                                {needsOverride ? 'Release anyway' : 'Release to firm'}
                            </Button>
                        )}
                        {order.is_open && (
                            <Button variant="outline" onClick={() => setCancelling(true)}>
                                Cancel order
                            </Button>
                        )}
                    </div>
                </div>

                {(flash?.success || flash?.error || flash?.info) && (
                    <p
                        role="status"
                        className={cn(
                            'rounded-xl px-4 py-2.5 text-sm font-semibold',
                            flash.error ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700',
                        )}
                    >
                        {flash.success ?? flash.error ?? flash.info}
                    </p>
                )}

                {errors?.general && (
                    <p role="alert" className="rounded-xl bg-rose-50 px-4 py-2.5 text-sm font-semibold text-rose-700">
                        {errors.general}
                    </p>
                )}

                {order.is_related_party && order.founder_notified_at && (
                    <div role="note" className="rounded-xl bg-amber-50 px-4 py-3 text-sm leading-relaxed text-amber-900">
                        <p className="font-bold">Related-party firm: founder disclosure</p>
                        <p>Founder told on {order.founder_notified_at}.</p>
                        {order.founder_response === 'proceed' && <p>Founder chose to continue on {order.founder_responded_at}.</p>}
                        {order.founder_response === 'different_firm' && (
                            <p className="font-semibold">
                                Founder asked for a different firm on {order.founder_responded_at}.
                                {order.founder_response_note ? ` Note: "${order.founder_response_note}"` : ''} Cancel this order and issue it to another
                                firm.
                            </p>
                        )}
                        {order.founder_response === null && order.status === 'held' && (
                            <p>No answer yet. If there is none by {order.release_after}, the order goes to the firm automatically.</p>
                        )}
                        {order.released_via && order.status !== 'held' && <p>Released to the firm: {order.released_via.replace(/_/g, ' ')}.</p>}
                    </div>
                )}

                <dl className="divide-y divide-zinc-100 rounded-2xl border border-zinc-200/80 bg-white px-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] sm:px-6">
                    <Row label="Client">{order.client}</Row>
                    <Row label="Firm">
                        <Link
                            href={route('admin.partner-firms.show', { partnerFirm: order.firm_id })}
                            className="font-semibold text-[#3A54A5] hover:underline"
                        >
                            {order.firm}
                        </Link>
                    </Row>
                    <Row label="Stage">
                        {order.stage_label}
                        {order.hours_guide ? <span className="text-zinc-500"> · about {order.hours_guide}h per market</span> : null}
                    </Row>
                    <Row label="Jurisdictions">{order.jurisdictions.join(', ')}</Row>
                    <Row label="Scope">
                        <p className="whitespace-pre-line">{order.scope}</p>
                    </Row>
                    <Row label="Fee">{order.fee}</Row>
                    <Row label="Target turnaround">{order.target_turnaround_days} days from acceptance</Row>
                    <Row label="Issued">
                        {order.issued_at ?? 'Not yet'}
                        {order.issued_by ? ` by ${order.issued_by}` : ''}
                    </Row>
                    {order.status === 'accepted' && (
                        <>
                            <Row label="Accepted">
                                {order.responded_at} by {order.responded_by}
                            </Row>
                            <Row label="Conflict check">Confirmed {order.conflict_confirmed_at}</Row>
                        </>
                    )}
                    {order.status === 'declined' && (
                        <>
                            <Row label="Declined">
                                {order.responded_at} by {order.responded_by}
                            </Row>
                            <Row label="Reason">{order.decline_reason}</Row>
                        </>
                    )}
                    {order.status === 'cancelled' && (
                        <>
                            <Row label="Cancelled">{order.cancelled_at}</Row>
                            <Row label="Reason">{order.cancel_reason}</Row>
                        </>
                    )}
                </dl>

                {order.status === 'accepted' && (
                    <section className="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] sm:p-6">
                        <h2 className="text-sm font-bold text-zinc-950">Turnaround and invoice</h2>
                        {clock && (
                            <div className="mt-3">
                                <ClockPanel clock={clock} />
                            </div>
                        )}
                        <p className="mt-3 text-xs text-zinc-500">Memo: {memo.state.replace('_', ' ')}</p>
                        <form
                            onSubmit={(e: FormEvent) => {
                                e.preventDefault();
                                invoiceForm.patch(route('admin.partner-work-orders.invoice.update', { partnerWorkOrder: order.id }), {
                                    preserveScroll: true,
                                });
                            }}
                            className="mt-4 flex flex-wrap items-end gap-3 border-t border-zinc-100 pt-4"
                        >
                            <div>
                                <label htmlFor="invoice_status" className="mb-1.5 block text-[12px] font-bold tracking-wide text-zinc-600 uppercase">
                                    Invoice status
                                </label>
                                <select
                                    id="invoice_status"
                                    value={invoiceForm.data.invoice_status}
                                    onChange={(e) => invoiceForm.setData('invoice_status', e.target.value)}
                                    className="h-10 rounded-xl border border-zinc-200 bg-white px-3 text-sm text-zinc-900"
                                >
                                    {Object.entries(invoice.options).map(([value, label]) => (
                                        <option key={value} value={value}>
                                            {label}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div>
                                <label
                                    htmlFor="invoice_reference"
                                    className="mb-1.5 block text-[12px] font-bold tracking-wide text-zinc-600 uppercase"
                                >
                                    Invoice reference
                                </label>
                                <input
                                    id="invoice_reference"
                                    value={invoiceForm.data.invoice_reference}
                                    maxLength={60}
                                    onChange={(e) => invoiceForm.setData('invoice_reference', e.target.value)}
                                    className="h-10 rounded-xl border border-zinc-200 bg-white px-3 text-sm text-zinc-900"
                                />
                            </div>
                            <Button type="submit" disabled={invoiceForm.processing || !invoiceForm.isDirty}>
                                Save
                            </Button>
                            {invoice.updated_at && <p className="text-xs text-zinc-500">Updated {invoice.updated_at}</p>}
                        </form>
                    </section>
                )}

                {thread_open && (
                    <ClarificationThread
                        messages={thread}
                        postUrl={route('admin.partner-work-orders.clarifications.store', { partnerWorkOrder: order.id })}
                        resolveUrl={(id) =>
                            route('admin.partner-work-orders.clarifications.resolve', { partnerWorkOrder: order.id, clarification: id })
                        }
                        side="pinpoint"
                        open
                        canRequest={false}
                    />
                )}

                {(order.status === 'accepted' || red_flags.length > 0) && (
                    <WorkOrderFindingsReview
                        orderId={order.id}
                        state={order.review_state}
                        findings={findings}
                        redFlags={red_flags}
                        submittedAt={order.findings_submitted_at}
                        acceptedAt={order.findings_accepted_at}
                        returnNote={order.findings_return_note}
                        canReview
                    />
                )}

                <WorkOrderDocuments
                    orderId={order.id}
                    isOpen={order.is_open}
                    attached={attached_documents}
                    available={available_documents}
                    accessEndsAt={order.access_ends_at}
                    accessOpen={order.access_open}
                />
            </div>

            <Dialog open={cancelling} onOpenChange={setCancelling}>
                <DialogContent>
                    <form onSubmit={cancel} className="space-y-4">
                        <DialogHeader>
                            <DialogTitle>Cancel {order.reference}?</DialogTitle>
                            <DialogDescription>The firm loses access immediately. The reason is kept on record.</DialogDescription>
                        </DialogHeader>
                        <div>
                            <label htmlFor="cancel_reason" className="mb-1.5 block text-[12px] font-bold tracking-wide text-zinc-600 uppercase">
                                Reason
                            </label>
                            <textarea
                                id="cancel_reason"
                                value={cancelForm.data.reason}
                                onChange={(e) => cancelForm.setData('reason', e.target.value)}
                                rows={3}
                                maxLength={500}
                                required
                                className="w-full rounded-xl border border-zinc-200 bg-white px-3.5 py-2.5 text-sm text-zinc-950"
                            />
                            {cancelForm.errors.reason && (
                                <p role="alert" className="mt-1.5 text-xs font-semibold text-rose-600">
                                    {cancelForm.errors.reason}
                                </p>
                            )}
                        </div>
                        <DialogFooter>
                            <DialogClose asChild>
                                <Button type="button" variant="outline">
                                    Keep order
                                </Button>
                            </DialogClose>
                            <Button type="submit" variant="destructive" disabled={cancelForm.processing}>
                                {cancelForm.processing && <LoaderCircle data-icon="inline-start" className="animate-spin" />}
                                Cancel order
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </AdminLayout>
    );
}

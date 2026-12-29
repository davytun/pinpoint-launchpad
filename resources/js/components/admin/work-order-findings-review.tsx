import { AdminButton as Button } from '@/components/admin/ui';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { cn } from '@/lib/utils';
import { router, useForm } from '@inertiajs/react';
import { Flag, LoaderCircle } from 'lucide-react';
import { type FormEvent, useState } from 'react';

export interface FindingRow {
    name: string;
    dimension: string;
    rating: string | null;
    rating_label: string | null;
    finding: string | null;
    evidence: string | null;
    drafted_by: string | null;
    signed_off_by: string | null;
    signed_off_at: string | null;
}

export interface RedFlagRow {
    id: string;
    matter: string | null;
    summary: string;
    raised_by: string | null;
    raised_at: string;
    is_restricted: boolean;
    alert_delivered: boolean;
    status: string;
}

const ratingStyle: Record<string, string> = {
    verified: 'bg-emerald-50 text-emerald-700',
    minor_gap: 'bg-amber-50 text-amber-700',
    material_gap: 'bg-orange-50 text-orange-700',
    red_flag: 'bg-rose-50 text-rose-700',
    not_verifiable: 'bg-zinc-100 text-zinc-600',
};

const stateLabel = { in_progress: 'In progress', submitted: 'Submitted, awaiting your review', accepted: 'Accepted' } as const;

export function WorkOrderFindingsReview({
    orderId,
    state,
    findings,
    redFlags,
    submittedAt,
    acceptedAt,
    returnNote,
    canReview,
}: {
    orderId: string;
    state: keyof typeof stateLabel;
    findings: FindingRow[];
    redFlags: RedFlagRow[];
    submittedAt: string | null;
    acceptedAt: string | null;
    returnNote: string | null;
    canReview: boolean;
}) {
    const [returning, setReturning] = useState(false);
    const [accepting, setAccepting] = useState(false);
    const returnForm = useForm({ note: '' });
    const recorded = findings.filter((f) => f.rating).length;
    const signed = findings.filter((f) => f.signed_off_at).length;

    function accept() {
        router.post(
            route('admin.partner-work-orders.findings.accept', { partnerWorkOrder: orderId }),
            {},
            { preserveScroll: true, onStart: () => setAccepting(true), onFinish: () => setAccepting(false) },
        );
    }

    function sendBack(e: FormEvent) {
        e.preventDefault();
        returnForm.post(route('admin.partner-work-orders.findings.return', { partnerWorkOrder: orderId }), {
            preserveScroll: true,
            onSuccess: () => {
                returnForm.reset();
                setReturning(false);
            },
        });
    }

    return (
        <>
            {redFlags.length > 0 && (
                <section className="rounded-2xl border border-zinc-200/80 border-l-2 border-l-rose-500 bg-white p-5 shadow-2xs">
                    <h2 className="flex items-center gap-2 text-xs font-bold tracking-wider text-rose-900 uppercase">
                        <Flag className="size-4" aria-hidden="true" /> Red flags ({redFlags.length})
                    </h2>
                    <ul className="mt-3 space-y-3">
                        {redFlags.map((f) => (
                            <li key={f.id} className="text-[13px] text-rose-950">
                                <p className="font-semibold">
                                    {f.raised_at} · {f.raised_by ?? 'Firm user'}
                                    {f.matter ? ` · ${f.matter}` : ''}
                                    {f.is_restricted && (
                                        <span className="ml-2 rounded-full bg-rose-600 px-2 py-0.5 text-[10px] font-bold text-white">RESTRICTED</span>
                                    )}
                                    {!f.alert_delivered && (
                                        <span className="ml-2 rounded-full bg-amber-200 px-2 py-0.5 text-[10px] font-bold text-amber-900">
                                            Email alert failed. Check mail settings
                                        </span>
                                    )}
                                </p>
                                <p className="mt-0.5">{f.summary}</p>
                            </li>
                        ))}
                    </ul>
                    <p className="mt-3 text-xs text-rose-800">
                        Deciding to proceed, ask the founder for evidence, or close the engagement comes with the scoring phase.
                    </p>
                </section>
            )}

            <section className="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-2xs">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 className="text-xs font-bold tracking-wider text-zinc-950 uppercase">Findings</h2>
                        <p className="mt-0.5 text-xs text-zinc-500">
                            {stateLabel[state]} · {recorded} of {findings.length} recorded · {signed} signed off
                            {submittedAt && state === 'submitted' ? ` · submitted ${submittedAt}` : ''}
                            {acceptedAt ? ` · accepted ${acceptedAt}` : ''}
                        </p>
                    </div>
                    {canReview && state === 'submitted' && (
                        <div className="flex gap-2">
                            <Button variant="outline" onClick={() => setReturning(true)}>
                                Return to firm
                            </Button>
                            <Button onClick={accept} disabled={accepting}>
                                {accepting && <LoaderCircle data-icon="inline-start" className="animate-spin" />}
                                Accept findings
                            </Button>
                        </div>
                    )}
                </div>

                {returnNote && state === 'in_progress' && (
                    <p className="mt-3 border-l-2 border-amber-500 bg-amber-50/60 px-3 py-2 text-[13px] font-medium text-amber-800">Returned to the firm: {returnNote}</p>
                )}

                <ul className="mt-4 divide-y divide-zinc-100">
                    {findings.map((f) => (
                        <li key={f.name} className="py-3">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <p className="text-[13px] font-semibold text-zinc-900">
                                    {f.name} <span className="font-normal text-zinc-400">· {f.dimension}</span>
                                </p>
                                {f.rating ? (
                                    <span className={cn('rounded-full px-2.5 py-0.5 text-[11px] font-bold', ratingStyle[f.rating])}>
                                        {f.rating_label}
                                    </span>
                                ) : (
                                    <span className="rounded-full bg-zinc-100 px-2.5 py-0.5 text-[11px] font-bold text-zinc-500">Not recorded</span>
                                )}
                            </div>
                            {f.finding && (
                                <div className="mt-1.5 space-y-1 text-[13px] text-zinc-700">
                                    <p>{f.finding}</p>
                                    <p className="text-xs text-zinc-500">Evidence: {f.evidence}</p>
                                    <p className="text-xs text-zinc-400">
                                        Drafted by {f.drafted_by}
                                        {f.signed_off_at ? ` · signed off by ${f.signed_off_by}, ${f.signed_off_at}` : ' · not signed off'}
                                    </p>
                                </div>
                            )}
                        </li>
                    ))}
                </ul>
            </section>

            <Dialog open={returning} onOpenChange={setReturning}>
                <DialogContent>
                    <form onSubmit={sendBack} className="space-y-4">
                        <DialogHeader>
                            <DialogTitle>Return findings to the firm</DialogTitle>
                            <DialogDescription>The firm can edit again and every sign-off is withdrawn. Tell them what to change.</DialogDescription>
                        </DialogHeader>
                        <textarea
                            aria-label="Note to the firm"
                            value={returnForm.data.note}
                            onChange={(e) => returnForm.setData('note', e.target.value)}
                            rows={4}
                            maxLength={1000}
                            required
                            className="w-full rounded-xl border border-zinc-200 bg-white px-3.5 py-2.5 text-[13px] text-zinc-950"
                        />
                        {returnForm.errors.note && (
                            <p role="alert" className="text-xs font-semibold text-rose-600">
                                {returnForm.errors.note}
                            </p>
                        )}
                        <DialogFooter>
                            <DialogClose asChild>
                                <Button type="button" variant="outline">
                                    Cancel
                                </Button>
                            </DialogClose>
                            <Button type="submit" disabled={returnForm.processing}>
                                {returnForm.processing && <LoaderCircle data-icon="inline-start" className="animate-spin" />}
                                Return findings
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}

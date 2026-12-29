import { PartnerButton as Button, PartnerCard, PartnerNotice, PartnerPage, PartnerSelect, partnerField, partnerLabel } from '@/components/partner/ui';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import PartnerLayout from '@/layouts/partner-layout';
import { cn } from '@/lib/utils';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { Check, Flag, LoaderCircle } from 'lucide-react';
import { type FormEvent, useState } from 'react';

interface FindingData {
    rating: string;
    finding: string;
    evidence: string;
    signed_off: boolean;
    signed_off_by: string | null;
    signed_off_at: string | null;
    is_restricted: boolean;
}

interface Matter {
    key: string;
    name: string;
    stage: number;
    finding: FindingData | null;
}

interface RedFlagRow {
    id: string;
    matter: string | null;
    summary: string;
    raised_at: string;
    is_restricted: boolean;
}

interface PageProps {
    order: { id: string; reference: string; client: string; stage_label: string };
    matters: Matter[];
    ratings: Record<string, string>;
    max_words: number;
    editable: boolean;
    review_state: 'in_progress' | 'submitted' | 'accepted';
    return_note: string | null;
    can_sign: boolean;
    red_flags: RedFlagRow[];
}

const ratingStyle: Record<string, string> = {
    verified: 'border-emerald-200 bg-emerald-50 text-emerald-800',
    minor_gap: 'border-amber-200 bg-amber-50 text-amber-800',
    material_gap: 'border-orange-200 bg-orange-50 text-orange-800',
    red_flag: 'border-rose-200 bg-rose-50 text-rose-700',
    not_verifiable: 'border-zinc-200 bg-zinc-100 text-zinc-600',
};

const input = partnerField;

const words = (text: string) => (text.match(/\S+/gu) ?? []).length;
const stamp = (value: string) =>
    new Date(value).toLocaleString('en-GB', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });

function MatterCard({
    orderId,
    matter,
    ratings,
    maxWords,
    editable,
    canSign,
}: {
    orderId: string;
    matter: Matter;
    ratings: Record<string, string>;
    maxWords: number;
    editable: boolean;
    canSign: boolean;
}) {
    const saved = matter.finding;
    const form = useForm({
        rating: saved?.rating ?? '',
        finding: saved?.finding ?? '',
        evidence: saved?.evidence ?? '',
        restricted: (saved?.is_restricted ?? false) as boolean,
    });
    const [signing, setSigning] = useState(false);
    const count = words(form.data.finding);
    const over = count > maxWords;
    const params = { workOrder: orderId, matter: matter.key };

    function save(e: FormEvent) {
        e.preventDefault();
        form.put(route('partner.work-orders.findings.save', params), { preserveScroll: true, onSuccess: () => form.setDefaults() });
    }

    function signOff() {
        router.post(
            route('partner.work-orders.findings.sign-off', params),
            {},
            { preserveScroll: true, onStart: () => setSigning(true), onFinish: () => setSigning(false) },
        );
    }

    return (
        <li className="rounded-xl border border-zinc-200 bg-white p-5 shadow-sm sm:p-6">
            <div className="flex flex-wrap items-start justify-between gap-2">
                <h3 className="text-base font-semibold tracking-tight text-zinc-950">{matter.name}</h3>
                <div className="flex items-center gap-2">
                    {saved && (
                        <span className={cn('rounded-full border px-2.5 py-0.5 text-xs font-semibold', ratingStyle[saved.rating])}>
                            {ratings[saved.rating]}
                        </span>
                    )}
                    {saved?.signed_off ? (
                        <span className="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">
                            <Check className="size-3" aria-hidden="true" /> Signed off
                        </span>
                    ) : saved ? (
                        <span className="rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                            Awaiting sign-off
                        </span>
                    ) : (
                        <span className="rounded-full border border-zinc-200 bg-zinc-100 px-2.5 py-0.5 text-xs font-semibold text-zinc-600">
                            Not started
                        </span>
                    )}
                </div>
            </div>

            {editable ? (
                <form onSubmit={save} className="mt-4 space-y-4">
                    <div>
                        <label htmlFor={`rating-${matter.key}`} className={partnerLabel}>
                            Rating
                        </label>
                        <PartnerSelect
                            id={`rating-${matter.key}`}
                            ariaLabel="Rating"
                            invalid={!!form.errors.rating}
                            value={form.data.rating}
                            onChange={(v) => form.setData('rating', v)}
                            options={[
                                { value: '', label: 'Choose a rating' },
                                ...Object.entries(ratings).map(([value, label]) => ({ value, label })),
                            ]}
                        />
                        {form.errors.rating && (
                            <p role="alert" className="mt-1.5 text-xs font-semibold text-rose-600">
                                {form.errors.rating}
                            </p>
                        )}
                    </div>

                    {form.data.rating === 'red_flag' && (
                        <div
                            role="note"
                            className="space-y-2 border-l-2 border-rose-500 bg-rose-50/60 px-3 py-2 text-xs leading-relaxed text-rose-800"
                        >
                            <p>
                                <strong>Saving this raises a red flag.</strong> Pinpoint leadership is alerted by email and in the portal straight
                                away, and the report goes on hold.
                            </p>
                            <label className="flex items-start gap-2">
                                <input
                                    type="checkbox"
                                    checked={form.data.restricted}
                                    onChange={(e) => form.setData('restricted', e.target.checked)}
                                    className="mt-0.5 size-4 accent-rose-600"
                                />
                                <span>Restricted: fraud, sanctions or money laundering. Only compliance will handle it.</span>
                            </label>
                        </div>
                    )}

                    <div>
                        <label
                            htmlFor={`finding-${matter.key}`}
                            className="mb-1.5 flex items-baseline justify-between text-[12px] font-semibold text-zinc-600"
                        >
                            <span>Finding (written for Pinpoint)</span>
                            <span className={cn('font-semibold normal-case', over ? 'text-rose-600' : 'text-zinc-400')}>
                                {count} / {maxWords} words
                            </span>
                        </label>
                        <textarea
                            id={`finding-${matter.key}`}
                            value={form.data.finding}
                            onChange={(e) => form.setData('finding', e.target.value)}
                            rows={3}
                            className={input}
                            required
                        />
                        {form.errors.finding && (
                            <p role="alert" className="mt-1.5 text-xs font-semibold text-rose-600">
                                {form.errors.finding}
                            </p>
                        )}
                    </div>

                    <div>
                        <label htmlFor={`evidence-${matter.key}`} className={partnerLabel}>
                            Evidence relied on
                        </label>
                        <textarea
                            id={`evidence-${matter.key}`}
                            value={form.data.evidence}
                            onChange={(e) => form.setData('evidence', e.target.value)}
                            rows={2}
                            className={input}
                            placeholder="Documents, registry searches or what was missing"
                            required
                        />
                        {form.errors.evidence && (
                            <p role="alert" className="mt-1.5 text-xs font-semibold text-rose-600">
                                {form.errors.evidence}
                            </p>
                        )}
                    </div>

                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <p className="text-xs text-zinc-500">
                            {saved?.signed_off
                                ? `Signed off by ${saved.signed_off_by}. Saving changes withdraws the sign-off.`
                                : 'Save first, then a supervising lawyer signs it off.'}
                        </p>
                        <div className="flex gap-2">
                            {canSign && saved && !saved.signed_off && !form.isDirty && (
                                <Button type="button" variant="outline" onClick={signOff} disabled={signing}>
                                    {signing && <LoaderCircle className="size-3.5 animate-spin" />}
                                    Sign off
                                </Button>
                            )}
                            <Button type="submit" disabled={form.processing || over || !form.isDirty}>
                                {form.processing && <LoaderCircle className="size-3.5 animate-spin" />}
                                Save
                            </Button>
                        </div>
                    </div>
                </form>
            ) : saved ? (
                <dl className="mt-3 space-y-3 text-sm">
                    <div>
                        <dt className="text-[12px] font-semibold text-zinc-500">Finding</dt>
                        <dd className="text-zinc-900">{saved.finding}</dd>
                    </div>
                    <div>
                        <dt className="text-[12px] font-semibold text-zinc-500">Evidence relied on</dt>
                        <dd className="text-zinc-900">{saved.evidence}</dd>
                    </div>
                    {saved.signed_off_at && (
                        <p className="text-xs text-zinc-500">
                            Signed off by {saved.signed_off_by}, {stamp(saved.signed_off_at)}
                        </p>
                    )}
                </dl>
            ) : (
                <p className="mt-3 text-sm text-zinc-500">No finding recorded.</p>
            )}
        </li>
    );
}

export default function PartnerFindings({ order, matters, ratings, max_words, editable, review_state, return_note, can_sign, red_flags }: PageProps) {
    const { flash, errors } = usePage<{ flash: { success?: string; error?: string }; errors: Record<string, string> }>().props;
    const [flagging, setFlagging] = useState(false);
    const [submitting, setSubmitting] = useState(false);
    const flag = useForm({ summary: '', restricted: false as boolean, matter_key: '' });

    const done = matters.filter((m) => m.finding).length;
    const signed = matters.filter((m) => m.finding?.signed_off).length;
    const ready = done === matters.length && signed === matters.length;

    function submitFindings() {
        router.post(
            route('partner.work-orders.findings.submit', { workOrder: order.id }),
            {},
            { preserveScroll: true, onStart: () => setSubmitting(true), onFinish: () => setSubmitting(false) },
        );
    }

    function raiseFlag(e: FormEvent) {
        e.preventDefault();
        flag.post(route('partner.work-orders.red-flags.store', { workOrder: order.id }), {
            preserveScroll: true,
            onSuccess: () => {
                flag.reset();
                setFlagging(false);
            },
        });
    }

    return (
        <PartnerLayout>
            <Head title={`Findings ${order.reference} — Pinpoint partners`} />

            <PartnerPage
                eyebrow="Findings and sign-off"
                title={order.reference}
                description={`${order.stage_label} · ${order.client}`}
                back={{ href: route('partner.work-orders.show', { workOrder: order.id }), label: `${order.reference} · ${order.client}` }}
                meta={
                    <span>
                        <span className="font-mono font-semibold text-zinc-900">{done}</span> of {matters.length} recorded ·{' '}
                        <span className="font-mono font-semibold text-zinc-900">{signed}</span> signed off
                    </span>
                }
                actions={
                    <Button
                        variant="ghost"
                        onClick={() => setFlagging(true)}
                        className="border border-rose-200 text-rose-700 hover:bg-rose-50 hover:text-rose-800"
                    >
                        <Flag className="size-4" /> Raise red flag
                    </Button>
                }
            >
                {(flash?.success || flash?.error || errors?.submit) && (
                    <PartnerNotice tone={flash.error || errors?.submit ? 'error' : 'success'}>
                        {errors?.submit ?? flash.success ?? flash.error}
                    </PartnerNotice>
                )}

                {return_note && (
                    <PartnerNotice tone="warning">
                        <strong>Pinpoint returned these findings:</strong> {return_note}. Every sign-off was withdrawn, so amend and sign off again.
                    </PartnerNotice>
                )}
                {review_state === 'submitted' && <PartnerNotice>Submitted to Pinpoint and locked while under review.</PartnerNotice>}
                {review_state === 'accepted' && (
                    <PartnerNotice tone="success">
                        Pinpoint accepted these findings. They are locked, and document access ends 30 days after acceptance.
                    </PartnerNotice>
                )}

                {red_flags.length > 0 && (
                    <PartnerCard title="Red flags raised" tone="danger">
                        <ul className="space-y-1.5 text-sm text-zinc-800">
                            {red_flags.map((f) => (
                                <li key={f.id}>
                                    {stamp(f.raised_at)}
                                    {f.matter ? ` · ${f.matter}` : ''}
                                    {f.is_restricted ? ' · Restricted' : ''}: {f.summary}
                                </li>
                            ))}
                        </ul>
                    </PartnerCard>
                )}

                <ul className="space-y-4">
                    {matters.map((m) => (
                        <MatterCard
                            key={m.key}
                            orderId={order.id}
                            matter={m}
                            ratings={ratings}
                            maxWords={max_words}
                            editable={editable}
                            canSign={can_sign}
                        />
                    ))}
                </ul>

                {editable && (
                    <PartnerCard>
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <p className="text-sm text-zinc-600">
                                {can_sign
                                    ? ready
                                        ? 'Every matter is recorded and signed off. You can submit.'
                                        : 'Submit once every matter is recorded and signed off.'
                                    : 'A supervising lawyer submits the findings once every matter is signed off.'}
                            </p>
                            {can_sign && (
                                <Button onClick={submitFindings} disabled={!ready || submitting}>
                                    {submitting && <LoaderCircle className="size-3.5 animate-spin" />}
                                    Submit findings to Pinpoint
                                </Button>
                            )}
                        </div>
                    </PartnerCard>
                )}
            </PartnerPage>

            <Dialog open={flagging} onOpenChange={setFlagging}>
                <DialogContent>
                    <form onSubmit={raiseFlag} className="space-y-4">
                        <DialogHeader>
                            <DialogTitle>Raise a red flag</DialogTitle>
                            <DialogDescription>
                                Pinpoint&apos;s COO and CCO are alerted immediately by email and in the portal, with the time. Use it for a serious
                                problem that should not wait for the full findings.
                            </DialogDescription>
                        </DialogHeader>
                        <div>
                            <label htmlFor="flag_matter" className={partnerLabel}>
                                Matter (optional)
                            </label>
                            <PartnerSelect
                                id="flag_matter"
                                ariaLabel="Matter"
                                value={flag.data.matter_key}
                                onChange={(v) => flag.setData('matter_key', v)}
                                options={[{ value: '', label: 'Not tied to one matter' }, ...matters.map((m) => ({ value: m.key, label: m.name }))]}
                            />
                        </div>
                        <div>
                            <label htmlFor="flag_summary" className={partnerLabel}>
                                What did you find?
                            </label>
                            <textarea
                                id="flag_summary"
                                value={flag.data.summary}
                                onChange={(e) => flag.setData('summary', e.target.value)}
                                rows={4}
                                maxLength={1000}
                                className={input}
                                required
                            />
                            {flag.errors.summary && (
                                <p role="alert" className="mt-1.5 text-xs font-semibold text-rose-600">
                                    {flag.errors.summary}
                                </p>
                            )}
                        </div>
                        <label className="flex items-start gap-2 text-sm text-zinc-800">
                            <input
                                type="checkbox"
                                checked={flag.data.restricted}
                                onChange={(e) => flag.setData('restricted', e.target.checked)}
                                className="mt-0.5 size-4 accent-rose-600"
                            />
                            <span>Restricted: fraud, sanctions or money laundering. Only compliance will handle it.</span>
                        </label>
                        <DialogFooter>
                            <DialogClose asChild>
                                <Button type="button" variant="outline">
                                    Cancel
                                </Button>
                            </DialogClose>
                            <Button type="submit" variant="destructive" disabled={flag.processing}>
                                {flag.processing && <LoaderCircle className="size-3.5 animate-spin" />}
                                Raise red flag now
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </PartnerLayout>
    );
}

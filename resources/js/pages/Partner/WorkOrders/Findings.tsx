import { Button } from '@/components/ui/button';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import PartnerLayout from '@/layouts/partner-layout';
import { cn } from '@/lib/utils';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { ArrowLeft, Check, Flag, LoaderCircle } from 'lucide-react';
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
    verified: 'bg-emerald-50 text-emerald-700',
    minor_gap: 'bg-amber-50 text-amber-700',
    material_gap: 'bg-orange-50 text-orange-700',
    red_flag: 'bg-rose-50 text-rose-700',
    not_verifiable: 'bg-zinc-100 text-zinc-600',
};

const input =
    'w-full rounded-xl border border-zinc-200 bg-white px-3.5 py-2.5 text-sm text-zinc-950 shadow-xs placeholder:text-zinc-400 focus:border-[#3A54A5] focus:ring-4 focus:ring-[#3A54A5]/10 focus:outline-none';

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
        <li className="rounded-2xl border border-white/80 bg-white p-5 shadow-[0_12px_35px_rgba(33,56,120,0.08)]">
            <div className="flex flex-wrap items-start justify-between gap-2">
                <h3 className="text-sm font-bold text-zinc-950">{matter.name}</h3>
                <div className="flex items-center gap-2">
                    {saved && (
                        <span className={cn('rounded-full px-2.5 py-0.5 text-[11px] font-bold', ratingStyle[saved.rating])}>
                            {ratings[saved.rating]}
                        </span>
                    )}
                    {saved?.signed_off ? (
                        <span className="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">
                            <Check className="size-3" aria-hidden="true" /> Signed off
                        </span>
                    ) : saved ? (
                        <span className="rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-bold text-amber-700">Awaiting sign-off</span>
                    ) : (
                        <span className="rounded-full bg-zinc-100 px-2.5 py-0.5 text-[11px] font-bold text-zinc-500">Not started</span>
                    )}
                </div>
            </div>

            {editable ? (
                <form onSubmit={save} className="mt-4 space-y-4">
                    <div>
                        <label htmlFor={`rating-${matter.key}`} className="mb-1.5 block text-[12px] font-bold tracking-wide text-zinc-600 uppercase">
                            Rating
                        </label>
                        <select
                            id={`rating-${matter.key}`}
                            value={form.data.rating}
                            onChange={(e) => form.setData('rating', e.target.value)}
                            className={cn(input, 'h-11 py-0')}
                            required
                        >
                            <option value="">Choose a rating</option>
                            {Object.entries(ratings).map(([value, label]) => (
                                <option key={value} value={value}>
                                    {label}
                                </option>
                            ))}
                        </select>
                        {form.errors.rating && (
                            <p role="alert" className="mt-1.5 text-xs font-semibold text-rose-600">
                                {form.errors.rating}
                            </p>
                        )}
                    </div>

                    {form.data.rating === 'red_flag' && (
                        <div role="note" className="space-y-2 rounded-xl bg-rose-50 px-4 py-3 text-xs leading-relaxed text-rose-800">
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
                            className="mb-1.5 flex items-baseline justify-between text-[12px] font-bold tracking-wide text-zinc-600 uppercase"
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
                        <label
                            htmlFor={`evidence-${matter.key}`}
                            className="mb-1.5 block text-[12px] font-bold tracking-wide text-zinc-600 uppercase"
                        >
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
                                    {signing && <LoaderCircle data-icon="inline-start" className="animate-spin" />}
                                    Sign off
                                </Button>
                            )}
                            <Button type="submit" disabled={form.processing || over || !form.isDirty}>
                                {form.processing && <LoaderCircle data-icon="inline-start" className="animate-spin" />}
                                Save
                            </Button>
                        </div>
                    </div>
                </form>
            ) : saved ? (
                <dl className="mt-3 space-y-2 text-sm">
                    <div>
                        <dt className="text-[11px] font-bold tracking-wide text-zinc-500 uppercase">Finding</dt>
                        <dd className="text-zinc-900">{saved.finding}</dd>
                    </div>
                    <div>
                        <dt className="text-[11px] font-bold tracking-wide text-zinc-500 uppercase">Evidence relied on</dt>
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

            <Link
                href={route('partner.work-orders.show', { workOrder: order.id })}
                className="inline-flex items-center gap-2 text-sm font-semibold text-zinc-600 transition-colors hover:text-zinc-950"
            >
                <ArrowLeft className="size-4" /> {order.reference} · {order.client}
            </Link>

            <div className="mt-4 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h1 className="text-2xl font-black tracking-tight">Findings</h1>
                    <p className="mt-1 text-sm text-zinc-600">
                        {order.stage_label} · {done} of {matters.length} matters recorded · {signed} signed off
                    </p>
                </div>
                <Button variant="outline" onClick={() => setFlagging(true)} className="border-rose-200 text-rose-700 hover:bg-rose-50">
                    <Flag data-icon="inline-start" /> Raise red flag
                </Button>
            </div>

            {(flash?.success || flash?.error || errors?.submit) && (
                <p
                    role="status"
                    className={cn(
                        'mt-4 rounded-xl px-4 py-2.5 text-sm font-semibold',
                        flash.error || errors?.submit ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700',
                    )}
                >
                    {errors?.submit ?? flash.success ?? flash.error}
                </p>
            )}

            {return_note && (
                <p role="note" className="mt-4 rounded-xl bg-amber-50 px-4 py-3 text-sm leading-relaxed text-amber-900">
                    <strong>Pinpoint returned these findings:</strong> {return_note}. Every sign-off was withdrawn, so amend and sign off again.
                </p>
            )}
            {review_state === 'submitted' && (
                <p role="note" className="mt-4 rounded-xl bg-[#3A54A5]/10 px-4 py-3 text-sm text-[#2D4182]">
                    Submitted to Pinpoint and locked while under review.
                </p>
            )}
            {review_state === 'accepted' && (
                <p role="note" className="mt-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    Pinpoint accepted these findings. They are locked, and document access ends 30 days after acceptance.
                </p>
            )}

            {red_flags.length > 0 && (
                <section className="mt-4 rounded-xl border border-rose-200 bg-rose-50/60 px-4 py-3">
                    <h2 className="text-xs font-bold tracking-wide text-rose-800 uppercase">Red flags raised</h2>
                    <ul className="mt-2 space-y-1.5 text-sm text-rose-900">
                        {red_flags.map((f) => (
                            <li key={f.id}>
                                {stamp(f.raised_at)}
                                {f.matter ? ` · ${f.matter}` : ''}
                                {f.is_restricted ? ' · Restricted' : ''}: {f.summary}
                            </li>
                        ))}
                    </ul>
                </section>
            )}

            <ul className="mt-6 space-y-4">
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
                <div className="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-white/80 bg-white p-5 shadow-[0_12px_35px_rgba(33,56,120,0.08)]">
                    <p className="text-sm text-zinc-600">
                        {can_sign
                            ? ready
                                ? 'Every matter is recorded and signed off. You can submit.'
                                : 'Submit once every matter is recorded and signed off.'
                            : 'A supervising lawyer submits the findings once every matter is signed off.'}
                    </p>
                    {can_sign && (
                        <Button onClick={submitFindings} disabled={!ready || submitting}>
                            {submitting && <LoaderCircle data-icon="inline-start" className="animate-spin" />}
                            Submit findings to Pinpoint
                        </Button>
                    )}
                </div>
            )}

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
                            <label htmlFor="flag_matter" className="mb-1.5 block text-[12px] font-bold tracking-wide text-zinc-600 uppercase">
                                Matter (optional)
                            </label>
                            <select
                                id="flag_matter"
                                value={flag.data.matter_key}
                                onChange={(e) => flag.setData('matter_key', e.target.value)}
                                className={cn(input, 'h-11 py-0')}
                            >
                                <option value="">Not tied to one matter</option>
                                {matters.map((m) => (
                                    <option key={m.key} value={m.key}>
                                        {m.name}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <label htmlFor="flag_summary" className="mb-1.5 block text-[12px] font-bold tracking-wide text-zinc-600 uppercase">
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
                                {flag.processing && <LoaderCircle data-icon="inline-start" className="animate-spin" />}
                                Raise red flag now
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </PartnerLayout>
    );
}

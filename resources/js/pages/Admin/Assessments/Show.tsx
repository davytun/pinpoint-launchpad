import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { ArrowLeft, LoaderCircle, Plus, X } from 'lucide-react';
import { useState, type FormEvent } from 'react';

import { Button } from '@/components/ui/button';
import AdminLayout from '@/layouts/admin-layout';

interface Summary {
    stage: number;
    version: number;
    status: string;
    dimension_scores: Record<string, { score: number; matters: number; not_verified: number; red_flags: number }>;
    overall_score: number | null;
    band: string | null;
    weights_missing: boolean;
    on_hold: boolean;
}

interface Row {
    id: string;
    label: string;
    dimension: string;
    market: string | null;
    source: string;
    rating: string;
    rating_label: string;
    original_label: string | null;
    points: number | null;
    pending: boolean;
    overridable: boolean;
}

interface Override {
    id: string;
    matter: string;
    from: string;
    to: string;
    reason: string;
    status: 'pending' | 'approved' | 'rejected';
    requested_by: string | null;
    requested_at: string;
    decided_by: string | null;
    decision_note: string | null;
    can_decide: boolean;
}

interface Hold {
    state: string;
    active: boolean;
    round: number;
    restricted: boolean;
    can_decide: boolean;
    options: Record<string, string>;
    decisions: { by: string | null; decision: string; reason: string; at: string }[];
}

interface PageProps {
    report: { blockers: string[]; open: string | null };
    hold: Hold;
    rows: Row[];
    overrides: Override[];
    rating_options: Record<string, string>;
    founder: { id: string; company: string };
    assessment: Summary;
    matters: { key: string; name: string; dimension: string; rating: string | null }[];
    extras: { label: string; rating: string }[];
    max_extras: number;
    ratings: Record<string, string>;
    sources: { source: string; count: number }[];
    editable: boolean;
}

const sourceLabels: Record<string, string> = { legal: 'Law firm findings', commercial: 'Analyst ratings', self_scan: 'Founder Self-Scan' };

export default function AssessmentShow({ report, hold, rows, overrides, rating_options, founder, assessment, matters, extras, max_extras, ratings, sources, editable }: PageProps) {
    const { flash, errors } = usePage<{ flash: { success?: string }; errors: Record<string, string> }>().props;
    const form = useForm<{ ratings: Record<string, string>; extras: { label: string; rating: string }[] }>({
        ratings: Object.fromEntries(matters.map((m) => [m.key, m.rating ?? ''])),
        extras: extras.map((e) => ({ label: e.label, rating: e.rating })),
    });

    const [requesting, setRequesting] = useState<Row | null>(null);
    const overrideForm = useForm({ rating_id: '', to_rating: '', reason: '' });
    const holdForm = useForm({ decision: '', reason: '' });
    const [rejecting, setRejecting] = useState<string | null>(null);
    const [rejectNote, setRejectNote] = useState('');

    function requestChange(e: FormEvent) {
        e.preventDefault();
        overrideForm.post(route('admin.founders.assessment.overrides.store', { founder: founder.id }), {
            preserveScroll: true,
            onSuccess: () => {
                setRequesting(null);
                overrideForm.reset();
            },
        });
    }

    function decide(id: string, approve: boolean, note?: string) {
        router.post(
            route(approve ? 'admin.assessment-overrides.approve' : 'admin.assessment-overrides.reject', { override: id }),
            { note: note ?? '' },
            { preserveScroll: true, onSuccess: () => setRejecting(null) },
        );
    }

    function submit(e: FormEvent) {
        e.preventDefault();
        form.transform((data) => ({
            ...data,
            ratings: Object.fromEntries(Object.entries(data.ratings).map(([k, v]) => [k, v === '' ? null : v])),
        }));
        form.put(route('admin.founders.assessment.commercial', { founder: founder.id }), { preserveScroll: true });
    }

    return (
        <AdminLayout>
            <Head title={`Assessment ratings — ${founder.company}`} />

            <div className="mx-auto w-full max-w-3xl space-y-6 px-4 py-6 sm:px-6 lg:py-8">
                <Link
                    href={route('admin.founders.show', { founder: founder.id })}
                    className="inline-flex items-center gap-2 text-sm font-semibold text-zinc-600 hover:text-zinc-950"
                >
                    <ArrowLeft className="size-4" /> Back to {founder.company}
                </Link>

                <div>
                    <h1 className="text-2xl font-extrabold tracking-tight text-zinc-950">Assessment ratings</h1>
                    <p className="mt-1 text-sm text-zinc-600">
                        Stage {assessment.stage} · version {assessment.version} · {founder.company}
                    </p>
                </div>

                {flash?.success && (
                    <p role="status" className="rounded-xl bg-emerald-50 px-4 py-2.5 text-sm font-semibold text-emerald-700">
                        {flash.success}
                    </p>
                )}
                {errors?.general && (
                    <p role="alert" className="rounded-xl bg-rose-50 px-4 py-2.5 text-sm font-semibold text-rose-700">
                        {errors.general}
                    </p>
                )}
                {assessment.on_hold && (
                    <section role="note" className="space-y-3 rounded-2xl border border-amber-200 bg-amber-50/60 p-5 sm:p-6">
                        <h2 className="text-sm font-bold text-amber-900">
                            {hold.state === 'awaiting_founder' ? 'On hold: waiting for the founder' : 'On hold: red flag'}
                            {hold.restricted && <span className="ml-2 rounded-full bg-rose-100 px-2 py-0.5 text-[11px] text-rose-700">Restricted</span>}
                        </h2>
                        {hold.restricted && (
                            <p className="text-xs text-amber-900">The firm marked a flag as restricted (fraud, sanctions or AML). Handle it through compliance only.</p>
                        )}
                        {hold.state === 'on_hold' && (
                            <p className="text-sm text-amber-900">The report stays on hold until two different superadmins record the same decision.</p>
                        )}
                        {hold.decisions.map((d, i) => (
                            <p key={i} className="rounded-lg bg-white px-3 py-2 text-sm text-zinc-700">
                                <span className="font-semibold">{d.by}</span>: {d.decision}. {d.reason} <span className="text-xs text-zinc-400">{d.at}</span>
                            </p>
                        ))}
                        {hold.can_decide && (
                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    holdForm.post(route('admin.founders.assessment.hold.store', { founder: founder.id }), { preserveScroll: true, onSuccess: () => holdForm.reset() });
                                }}
                                className="space-y-2"
                            >
                                <select
                                    aria-label="Decision"
                                    value={holdForm.data.decision}
                                    onChange={(e) => holdForm.setData('decision', e.target.value)}
                                    className="block w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm"
                                >
                                    <option value="">Record your decision (round {hold.round})</option>
                                    {Object.entries(hold.options).map(([k, label]) => (
                                        <option key={k} value={k}>
                                            {label}
                                        </option>
                                    ))}
                                </select>
                                <textarea
                                    aria-label="Reason"
                                    rows={2}
                                    value={holdForm.data.reason}
                                    onChange={(e) => holdForm.setData('reason', e.target.value)}
                                    placeholder="Reason (at least 10 characters)"
                                    className="block w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm"
                                />
                                {(holdForm.errors.decision || holdForm.errors.reason) && (
                                    <p role="alert" className="text-xs font-semibold text-rose-600">
                                        {holdForm.errors.decision ?? holdForm.errors.reason}
                                    </p>
                                )}
                                <Button type="submit" size="sm" disabled={holdForm.processing || !holdForm.data.decision}>
                                    Record decision
                                </Button>
                            </form>
                        )}
                    </section>
                )}

                <section className="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] sm:p-6">
                    <h2 className="text-sm font-bold text-zinc-950">Where the ratings come from</h2>
                    <ul className="mt-3 grid gap-2 text-sm sm:grid-cols-3">
                        {sources.map((s) => (
                            <li key={s.source} className="rounded-xl bg-zinc-50 px-3 py-2">
                                <p className="text-xs text-zinc-500">{sourceLabels[s.source]}</p>
                                <p className="font-bold text-zinc-900">{s.count} rated</p>
                            </li>
                        ))}
                    </ul>
                    {Object.keys(assessment.dimension_scores).length > 0 && (
                        <dl className="mt-4 grid gap-2 text-sm sm:grid-cols-2">
                            {Object.entries(assessment.dimension_scores).map(([dim, d]) => (
                                <div key={dim} className="flex justify-between rounded-xl border border-zinc-100 px-3 py-2">
                                    <dt className="font-semibold text-zinc-700">{dim}</dt>
                                    <dd className="font-bold text-zinc-950">
                                        {d.score}
                                        <span className="ml-1 text-xs font-normal text-zinc-400">({d.matters})</span>
                                    </dd>
                                </div>
                            ))}
                        </dl>
                    )}
                    <p className="mt-3 text-xs text-zinc-500">
                        {assessment.weights_missing
                            ? 'No overall score yet: the dimension weights have not been saved.'
                            : `Overall ${assessment.overall_score ?? '—'}${assessment.band ? ` · ${assessment.band}` : ''}`}
                    </p>
                </section>

                {overrides.some((o) => o.status === 'pending') && (
                    <section className="space-y-3 rounded-2xl border border-amber-200 bg-amber-50/60 p-5 sm:p-6">
                        <h2 className="text-sm font-bold text-zinc-950">Changes waiting for approval</h2>
                        {overrides
                            .filter((o) => o.status === 'pending')
                            .map((o) => (
                                <div key={o.id} className="rounded-xl bg-white p-4 text-sm">
                                    <p className="font-semibold text-zinc-900">
                                        {o.matter}: {o.from} to {o.to}
                                    </p>
                                    <p className="mt-1 text-zinc-600">{o.reason}</p>
                                    <p className="mt-1 text-xs text-zinc-400">
                                        Requested by {o.requested_by} on {o.requested_at}
                                    </p>
                                    {o.can_decide ? (
                                        rejecting === o.id ? (
                                            <div className="mt-3 flex flex-wrap gap-2">
                                                <input
                                                    aria-label="Reason for rejecting"
                                                    value={rejectNote}
                                                    onChange={(e) => setRejectNote(e.target.value)}
                                                    placeholder="Why is this rejected?"
                                                    className="min-w-0 flex-1 rounded-lg border border-zinc-300 px-3 py-2 text-sm"
                                                />
                                                <Button size="sm" variant="outline" disabled={!rejectNote.trim()} onClick={() => decide(o.id, false, rejectNote)}>
                                                    Confirm reject
                                                </Button>
                                            </div>
                                        ) : (
                                            <div className="mt-3 flex gap-2">
                                                <Button size="sm" onClick={() => decide(o.id, true)}>
                                                    Approve
                                                </Button>
                                                <Button size="sm" variant="outline" onClick={() => setRejecting(o.id)}>
                                                    Reject
                                                </Button>
                                            </div>
                                        )
                                    ) : (
                                        <p className="mt-2 text-xs font-semibold text-amber-800">Waiting for a different superadmin to decide.</p>
                                    )}
                                </div>
                            ))}
                    </section>
                )}

                <section className="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] sm:p-6">
                    <h2 className="text-sm font-bold text-zinc-950">All ratings</h2>
                    {rows.length === 0 ? (
                        <p className="mt-3 text-sm text-zinc-500">Nothing rated yet.</p>
                    ) : (
                        <div className="mt-3 overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="text-xs text-zinc-500">
                                    <tr>
                                        <th className="py-2 pr-3 font-semibold">Matter</th>
                                        <th className="py-2 pr-3 font-semibold">Dimension</th>
                                        <th className="py-2 pr-3 font-semibold">Source</th>
                                        <th className="py-2 pr-3 font-semibold">Rating</th>
                                        <th className="py-2 font-semibold" />
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-zinc-100">
                                    {rows.map((r) => (
                                        <tr key={r.id}>
                                            <td className="py-2 pr-3 text-zinc-900">
                                                {r.label}
                                                {r.market && <span className="ml-1 text-xs text-zinc-400">({r.market})</span>}
                                            </td>
                                            <td className="py-2 pr-3 text-zinc-600">{r.dimension}</td>
                                            <td className="py-2 pr-3 text-zinc-600">{r.source}</td>
                                            <td className="py-2 pr-3 font-semibold text-zinc-900">
                                                {r.rating_label}
                                                <span className="ml-1 text-xs font-normal text-zinc-400">{r.points}</span>
                                                {r.original_label && <span className="ml-1 text-xs font-normal text-zinc-400">(was {r.original_label})</span>}
                                            </td>
                                            <td className="py-2 text-right">
                                                {r.pending && <span className="text-xs font-semibold text-amber-700">Change pending</span>}
                                                {r.overridable && editable && (
                                                    <button
                                                        type="button"
                                                        className="text-xs font-semibold text-[#3A54A5] hover:underline"
                                                        onClick={() => {
                                                            setRequesting(r);
                                                            overrideForm.setData({ rating_id: r.id, to_rating: '', reason: '' });
                                                        }}
                                                    >
                                                        Request change
                                                    </button>
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}

                    {requesting && (
                        <form onSubmit={requestChange} className="mt-4 space-y-3 rounded-xl bg-zinc-50 p-4">
                            <p className="text-sm font-semibold text-zinc-900">
                                Change the firm&apos;s rating for {requesting.label} (now {requesting.rating_label})
                            </p>
                            <select
                                aria-label="New rating"
                                value={overrideForm.data.to_rating}
                                onChange={(e) => overrideForm.setData('to_rating', e.target.value)}
                                className="block w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm"
                            >
                                <option value="">Choose a rating</option>
                                {Object.entries(rating_options).map(([k, label]) => (
                                    <option key={k} value={k}>
                                        {label}
                                    </option>
                                ))}
                            </select>
                            <textarea
                                aria-label="Reason"
                                value={overrideForm.data.reason}
                                onChange={(e) => overrideForm.setData('reason', e.target.value)}
                                rows={3}
                                placeholder="Why should this change? (at least 10 characters)"
                                className="block w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm"
                            />
                            {(overrideForm.errors.to_rating || overrideForm.errors.reason || errors?.general) && (
                                <p role="alert" className="text-xs font-semibold text-rose-600">
                                    {overrideForm.errors.to_rating ?? overrideForm.errors.reason ?? errors?.general}
                                </p>
                            )}
                            <div className="flex gap-2">
                                <Button type="submit" size="sm" disabled={overrideForm.processing}>
                                    Send for approval
                                </Button>
                                <Button type="button" size="sm" variant="outline" onClick={() => setRequesting(null)}>
                                    Cancel
                                </Button>
                            </div>
                        </form>
                    )}
                </section>

                <section className="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] sm:p-6">
                    <h2 className="text-sm font-bold text-zinc-950">Report</h2>
                    {report.open ? (
                        <Link href={route('admin.reports.show', { report: report.open })} className="mt-2 inline-block text-sm font-semibold text-[#3A54A5] hover:underline">
                            Open the report in progress
                        </Link>
                    ) : report.blockers.length > 0 ? (
                        <>
                            <p className="mt-2 text-sm text-zinc-600">A report cannot be started yet:</p>
                            <ul className="mt-2 list-disc space-y-1 pl-5 text-sm text-zinc-700">
                                {report.blockers.map((b) => (
                                    <li key={b}>{b}</li>
                                ))}
                            </ul>
                        </>
                    ) : (
                        <Button className="mt-3" size="sm" onClick={() => router.post(route('admin.reports.store', { founder: founder.id }))}>
                            Start report
                        </Button>
                    )}
                </section>

                <form onSubmit={submit} className="space-y-5 rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] sm:p-6">
                    <h2 className="text-sm font-bold text-zinc-950">Commercial matters</h2>
                    {matters.length === 0 && <p className="text-sm text-zinc-500">No commercial matters apply at this stage.</p>}

                    <div className="divide-y divide-zinc-100">
                        {matters.map((m) => (
                            <div key={m.key} className="flex flex-wrap items-center justify-between gap-3 py-3">
                                <div>
                                    <p className="text-sm font-semibold text-zinc-900">{m.name}</p>
                                    <p className="text-xs text-zinc-500">Feeds {m.dimension}</p>
                                </div>
                                <select
                                    aria-label={m.name}
                                    disabled={!editable}
                                    value={form.data.ratings[m.key]}
                                    onChange={(e) => form.setData('ratings', { ...form.data.ratings, [m.key]: e.target.value })}
                                    className="rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm"
                                >
                                    <option value="">Not rated</option>
                                    {Object.entries(ratings).map(([k, label]) => (
                                        <option key={k} value={k}>
                                            {label}
                                        </option>
                                    ))}
                                </select>
                            </div>
                        ))}
                    </div>

                    <div className="space-y-3">
                        <h3 className="text-sm font-bold text-zinc-950">Extra headline metrics</h3>
                        <p className="text-xs text-zinc-500">Up to {max_extras}. They feed Alignment.</p>
                        {form.data.extras.map((x, i) => (
                            <div key={i} className="flex flex-wrap items-center gap-2">
                                <input
                                    aria-label={`Metric ${i + 1} name`}
                                    value={x.label}
                                    disabled={!editable}
                                    onChange={(e) => form.setData('extras', form.data.extras.map((y, j) => (j === i ? { ...y, label: e.target.value } : y)))}
                                    className="min-w-0 flex-1 rounded-lg border border-zinc-300 px-3 py-2 text-sm"
                                    placeholder="Metric name"
                                />
                                <select
                                    aria-label={`Metric ${i + 1} rating`}
                                    value={x.rating}
                                    disabled={!editable}
                                    onChange={(e) => form.setData('extras', form.data.extras.map((y, j) => (j === i ? { ...y, rating: e.target.value } : y)))}
                                    className="rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm"
                                >
                                    {Object.entries(ratings).map(([k, label]) => (
                                        <option key={k} value={k}>
                                            {label}
                                        </option>
                                    ))}
                                </select>
                                <button
                                    type="button"
                                    aria-label="Remove metric"
                                    disabled={!editable}
                                    onClick={() => form.setData('extras', form.data.extras.filter((_, j) => j !== i))}
                                    className="rounded-md p-1.5 text-zinc-400 hover:text-zinc-900"
                                >
                                    <X className="size-4" />
                                </button>
                            </div>
                        ))}
                        {form.data.extras.length < max_extras && editable && (
                            <Button type="button" variant="outline" size="sm" onClick={() => form.setData('extras', [...form.data.extras, { label: '', rating: 'verified' }])}>
                                <Plus data-icon="inline-start" /> Add metric
                            </Button>
                        )}
                    </div>

                    {Object.keys(form.errors).length > 0 && (
                        <p role="alert" className="text-sm font-semibold text-rose-600">
                            Check the ratings and metric names, then try again.
                        </p>
                    )}

                    <div className="flex justify-end">
                        <Button type="submit" disabled={form.processing || !editable}>
                            {form.processing && <LoaderCircle data-icon="inline-start" className="animate-spin" />}
                            Save ratings
                        </Button>
                    </div>
                </form>
            </div>
        </AdminLayout>
    );
}

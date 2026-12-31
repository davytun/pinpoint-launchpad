import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { LoaderCircle, Plus, X } from 'lucide-react';
import { useState, type FormEvent } from 'react';

import { TopicAnswers, type QuestionnaireTopic } from '@/components/admin/topic-answers';
import { AdminBadge, AdminCard, AdminNotice, AdminSelect, AdminSurface, AdminButton as Button } from '@/components/admin/ui';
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
    submission: { founder_submitted_at: string | null; completed_at: string | null; completed_by: string | null; can_change: boolean };
    assessment: Summary;
    matters: { key: string; name: string; dimension: string; area: boolean; rating: string | null }[];
    questionnaire: { submitted_at: string | null; answered: number; total: number; can_reopen: boolean; topics: QuestionnaireTopic[] };
    extras: { label: string; rating: string }[];
    max_extras: number;
    ratings: Record<string, string>;
    sources: { source: string; count: number }[];
    editable: boolean;
}

const sourceLabels: Record<string, string> = { legal: 'Law firm findings', commercial: 'Analyst ratings' };

export default function AssessmentShow({
    report,
    hold,
    rows,
    overrides,
    rating_options,
    founder,
    submission,
    assessment,
    matters,
    questionnaire,
    extras,
    max_extras,
    ratings,
    sources,
    editable,
}: PageProps) {
    const { flash, errors } = usePage<{ flash: { success?: string }; errors: Record<string, string> }>().props;
    const form = useForm<{ ratings: Record<string, string>; extras: { label: string; rating: string }[] }>({
        ratings: Object.fromEntries(matters.map((m) => [m.key, m.rating ?? ''])),
        extras: extras.map((e) => ({ label: e.label, rating: e.rating })),
    });

    // Topics rated from the answers show them beside the rating; the rest are background for areas scored another way.
    const answersFor = (key: string) => questionnaire.topics.find((t) => t.key === key);
    const backgroundTopics = questionnaire.topics.filter((t) => !matters.some((m) => m.key === t.key));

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

            <AdminSurface
                title="Assessment ratings"
                subtitle={`Stage ${assessment.stage} · version ${assessment.version} · ${founder.company}`}
                back={{ href: route('admin.founders.show', { founder: founder.id }), label: `Back to ${founder.company}` }}
            >
                {flash?.success && <AdminNotice tone="success">{flash.success}</AdminNotice>}
                {errors?.general && <AdminNotice tone="error">{errors.general}</AdminNotice>}

                <AdminCard
                    title="Document submission"
                    tone={submission.completed_at ? 'default' : 'attention'}
                    badge={
                        <AdminBadge tone={submission.completed_at ? 'green' : 'amber'}>
                            {submission.completed_at ? 'Complete' : 'Not confirmed'}
                        </AdminBadge>
                    }
                >
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <p className="text-[13px] text-zinc-600">
                            {submission.completed_at
                                ? `Confirmed complete ${new Date(submission.completed_at).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' })}${submission.completed_by ? ` by ${submission.completed_by}` : ''}. Work Orders can be issued.`
                                : submission.founder_submitted_at
                                  ? `The founder submitted their documents on ${new Date(submission.founder_submitted_at).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' })}. Check them, then confirm. Work Orders cannot be issued until you do.`
                                  : 'The founder has not pressed Submit yet. You can still confirm once you have checked the uploads. Work Orders cannot be issued until you do.'}
                        </p>
                        {submission.can_change && (
                            <div className="flex items-center gap-2">
                                {(submission.completed_at || submission.founder_submitted_at) && (
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() =>
                                            router.delete(route('admin.founders.submission.destroy', { founder: founder.id }), {
                                                preserveScroll: true,
                                            })
                                        }
                                    >
                                        Reopen for founder
                                    </Button>
                                )}
                                {!submission.completed_at && (
                                    <Button
                                        size="sm"
                                        onClick={() =>
                                            router.post(
                                                route('admin.founders.submission.store', { founder: founder.id }),
                                                {},
                                                { preserveScroll: true },
                                            )
                                        }
                                    >
                                        Confirm submission complete
                                    </Button>
                                )}
                            </div>
                        )}
                    </div>
                </AdminCard>
                <AdminCard
                    title="Assessment questions"
                    badge={
                        <AdminBadge tone={questionnaire.submitted_at ? 'green' : 'amber'}>
                            {questionnaire.submitted_at ? 'Submitted' : 'Not submitted'}
                        </AdminBadge>
                    }
                >
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <p className="text-[13px] text-zinc-600">
                            {questionnaire.submitted_at
                                ? `The founder submitted their answers on ${new Date(questionnaire.submitted_at).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' })}.`
                                : `The founder has answered ${questionnaire.answered} of ${questionnaire.total} questions and has not submitted them yet.`}
                        </p>
                        {questionnaire.submitted_at && questionnaire.can_reopen && (
                            <Button
                                variant="outline"
                                size="sm"
                                onClick={() =>
                                    router.delete(route('admin.founders.questionnaire.destroy', { founder: founder.id }), { preserveScroll: true })
                                }
                            >
                                Reopen for founder
                            </Button>
                        )}
                    </div>
                    {backgroundTopics.length > 0 && (
                        <div className="mt-4 border-t border-zinc-100 pt-4">
                            <p className="text-xs text-zinc-500">
                                These answers are for reference. Their areas are scored from the law firm findings and the documents.
                            </p>
                            {[...new Set(backgroundTopics.map((t) => t.dimension))].map((dimension) => (
                                <div key={dimension} className="mt-3">
                                    <p className="text-xs font-semibold text-zinc-500">{dimension}</p>
                                    <div className="mt-1 space-y-2">
                                        {backgroundTopics
                                            .filter((t) => t.dimension === dimension)
                                            .map((t) => (
                                                <TopicAnswers key={t.key} topic={t} />
                                            ))}
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </AdminCard>
                {assessment.on_hold && (
                    <section
                        role="note"
                        className="space-y-3 rounded-2xl border border-l-2 border-zinc-200/80 border-l-amber-500 bg-white p-5 shadow-2xs"
                    >
                        <h2 className="text-xs font-bold tracking-wider text-amber-900 uppercase">
                            {hold.state === 'awaiting_founder' ? 'On hold: waiting for the founder' : 'On hold: red flag'}
                            {hold.restricted && (
                                <span className="ml-2 rounded-full bg-rose-100 px-2 py-0.5 text-[11px] text-rose-700">Restricted</span>
                            )}
                        </h2>
                        {hold.restricted && (
                            <p className="text-xs text-amber-900">
                                The firm marked a flag as restricted (fraud, sanctions or AML). Handle it through compliance only.
                            </p>
                        )}
                        {hold.state === 'on_hold' && (
                            <p className="text-[13px] text-amber-900">
                                The report stays on hold until two different superadmins record the same decision.
                            </p>
                        )}
                        {hold.decisions.map((d, i) => (
                            <p key={i} className="rounded-lg bg-white px-3 py-2 text-[13px] text-zinc-700">
                                <span className="font-semibold">{d.by}</span>: {d.decision}. {d.reason}{' '}
                                <span className="text-xs text-zinc-400">{d.at}</span>
                            </p>
                        ))}
                        {hold.can_decide && (
                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    holdForm.post(route('admin.founders.assessment.hold.store', { founder: founder.id }), {
                                        preserveScroll: true,
                                        onSuccess: () => holdForm.reset(),
                                    });
                                }}
                                className="space-y-2"
                            >
                                <AdminSelect
                                    ariaLabel="Decision"
                                    value={holdForm.data.decision}
                                    onChange={(v) => holdForm.setData('decision', v)}
                                    options={[
                                        { value: '', label: `Record your decision (round ${hold.round})` },
                                        ...Object.entries(hold.options).map(([value, label]) => ({ value, label })),
                                    ]}
                                />
                                <textarea
                                    aria-label="Reason"
                                    rows={2}
                                    value={holdForm.data.reason}
                                    onChange={(e) => holdForm.setData('reason', e.target.value)}
                                    placeholder="Reason (at least 10 characters)"
                                    className="block w-full rounded-xl border border-zinc-200 bg-white px-3 py-2 text-xs text-zinc-900 shadow-2xs focus:border-zinc-400 focus:outline-none"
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

                <section className="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-2xs">
                    <h2 className="text-xs font-bold tracking-wider text-zinc-950 uppercase">Where the ratings come from</h2>
                    <ul className="mt-3 grid gap-2 text-[13px] sm:grid-cols-3">
                        {sources.map((s) => (
                            <li key={s.source} className="rounded-xl bg-zinc-50 px-3 py-2">
                                <p className="text-xs text-zinc-500">{sourceLabels[s.source]}</p>
                                <p className="font-bold text-zinc-900">{s.count} rated</p>
                            </li>
                        ))}
                    </ul>
                    {Object.keys(assessment.dimension_scores).length > 0 && (
                        <dl className="mt-4 grid gap-2 text-[13px] sm:grid-cols-2">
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
                    <section className="space-y-3 rounded-2xl border border-l-2 border-zinc-200/80 border-l-amber-500 bg-white p-5 shadow-2xs">
                        <h2 className="text-xs font-bold tracking-wider text-zinc-950 uppercase">Changes waiting for approval</h2>
                        {overrides
                            .filter((o) => o.status === 'pending')
                            .map((o) => (
                                <div key={o.id} className="rounded-xl bg-white p-4 text-[13px]">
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
                                                    className="min-w-0 flex-1 rounded-xl border border-zinc-200 bg-white px-3 py-2 text-xs text-zinc-900 shadow-2xs focus:border-zinc-400 focus:outline-none"
                                                />
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    disabled={!rejectNote.trim()}
                                                    onClick={() => decide(o.id, false, rejectNote)}
                                                >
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

                <section className="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-2xs">
                    <h2 className="text-xs font-bold tracking-wider text-zinc-950 uppercase">All ratings</h2>
                    {rows.length === 0 ? (
                        <p className="mt-3 text-[13px] text-zinc-500">Nothing rated yet.</p>
                    ) : (
                        <div className="mt-3 overflow-x-auto">
                            <table className="w-full text-left text-[13px]">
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
                                                {r.original_label && (
                                                    <span className="ml-1 text-xs font-normal text-zinc-400">(was {r.original_label})</span>
                                                )}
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
                            <p className="text-[13px] font-semibold text-zinc-900">
                                Change the firm&apos;s rating for {requesting.label} (now {requesting.rating_label})
                            </p>
                            <AdminSelect
                                ariaLabel="New rating"
                                value={overrideForm.data.to_rating}
                                onChange={(v) => overrideForm.setData('to_rating', v)}
                                options={[
                                    { value: '', label: 'Choose a rating' },
                                    ...Object.entries(rating_options).map(([value, label]) => ({ value, label })),
                                ]}
                            />
                            <textarea
                                aria-label="Reason"
                                value={overrideForm.data.reason}
                                onChange={(e) => overrideForm.setData('reason', e.target.value)}
                                rows={3}
                                placeholder="Why should this change? (at least 10 characters)"
                                className="block w-full rounded-xl border border-zinc-200 bg-white px-3 py-2 text-xs text-zinc-900 shadow-2xs focus:border-zinc-400 focus:outline-none"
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

                <section className="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-2xs">
                    <h2 className="text-xs font-bold tracking-wider text-zinc-950 uppercase">Report</h2>
                    {report.open ? (
                        <Link
                            href={route('admin.reports.show', { report: report.open })}
                            className="mt-2 inline-block text-[13px] font-semibold text-[#3A54A5] hover:underline"
                        >
                            Open the report in progress
                        </Link>
                    ) : report.blockers.length > 0 ? (
                        <>
                            <p className="mt-2 text-[13px] text-zinc-600">A report cannot be started yet:</p>
                            <ul className="mt-2 list-disc space-y-1 pl-5 text-[13px] text-zinc-700">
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

                <form onSubmit={submit} className="space-y-5 rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-2xs">
                    {[
                        { title: 'Commercial matters', note: null, items: matters.filter((m) => !m.area) },
                        {
                            title: assessment.stage >= 3 ? 'Areas rated from evidence' : "Areas rated from the founder's answers",
                            note: 'Everything here needs a rating before a report can start. Self-Scan answers are not used.',
                            items: matters.filter((m) => m.area),
                        },
                    ]
                        .filter((group) => group.items.length > 0)
                        .map((group) => (
                            <div key={group.title}>
                                <h2 className="text-xs font-bold tracking-wider text-zinc-950 uppercase">{group.title}</h2>
                                {group.note && <p className="mt-1 text-xs text-zinc-500">{group.note}</p>}
                                <div className="mt-2 divide-y divide-zinc-100">
                                    {group.items.map((m) => (
                                        <div key={m.key} className="flex flex-wrap items-center justify-between gap-3 py-3">
                                            <div>
                                                <p className="text-[13px] font-semibold text-zinc-900">{m.name}</p>
                                                {m.name !== m.dimension && <p className="text-xs text-zinc-500">Feeds {m.dimension}</p>}
                                            </div>
                                            <AdminSelect
                                                compact
                                                ariaLabel={m.name}
                                                disabled={!editable}
                                                value={form.data.ratings[m.key]}
                                                onChange={(v) => form.setData('ratings', { ...form.data.ratings, [m.key]: v })}
                                                options={[
                                                    { value: '', label: 'Not rated' },
                                                    ...Object.entries(ratings).map(([value, label]) => ({ value, label })),
                                                ]}
                                            />
                                            {answersFor(m.key) && <TopicAnswers topic={answersFor(m.key)!} label="Read the answers" />}
                                        </div>
                                    ))}
                                </div>
                            </div>
                        ))}

                    <div className="space-y-3">
                        <h3 className="text-xs font-bold tracking-wider text-zinc-950 uppercase">Extra headline metrics</h3>
                        <p className="text-xs text-zinc-500">Up to {max_extras}. They feed Alignment.</p>
                        {form.data.extras.map((x, i) => (
                            <div key={i} className="flex flex-wrap items-center gap-2">
                                <input
                                    aria-label={`Metric ${i + 1} name`}
                                    value={x.label}
                                    disabled={!editable}
                                    onChange={(e) =>
                                        form.setData(
                                            'extras',
                                            form.data.extras.map((y, j) => (j === i ? { ...y, label: e.target.value } : y)),
                                        )
                                    }
                                    className="min-w-0 flex-1 rounded-xl border border-zinc-200 bg-white px-3 py-2 text-xs text-zinc-900 shadow-2xs focus:border-zinc-400 focus:outline-none"
                                    placeholder="Metric name"
                                />
                                <AdminSelect
                                    compact
                                    ariaLabel={`Metric ${i + 1} rating`}
                                    disabled={!editable}
                                    value={x.rating}
                                    onChange={(v) =>
                                        form.setData(
                                            'extras',
                                            form.data.extras.map((y, j) => (j === i ? { ...y, rating: v } : y)),
                                        )
                                    }
                                    options={Object.entries(ratings).map(([value, label]) => ({ value, label }))}
                                />
                                <button
                                    type="button"
                                    aria-label="Remove metric"
                                    disabled={!editable}
                                    onClick={() =>
                                        form.setData(
                                            'extras',
                                            form.data.extras.filter((_, j) => j !== i),
                                        )
                                    }
                                    className="rounded-md p-1.5 text-zinc-400 hover:text-zinc-900"
                                >
                                    <X className="size-4" />
                                </button>
                            </div>
                        ))}
                        {form.data.extras.length < max_extras && editable && (
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() => form.setData('extras', [...form.data.extras, { label: '', rating: 'verified' }])}
                            >
                                <Plus data-icon="inline-start" /> Add metric
                            </Button>
                        )}
                    </div>

                    {Object.keys(form.errors).length > 0 && (
                        <p role="alert" className="text-[13px] font-semibold text-rose-600">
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
            </AdminSurface>
        </AdminLayout>
    );
}

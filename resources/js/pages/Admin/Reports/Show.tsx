import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { ArrowLeft, LoaderCircle, Plus, X } from 'lucide-react';
import { useState, type FormEvent } from 'react';

import { Button } from '@/components/ui/button';
import AdminLayout from '@/layouts/admin-layout';

import { ReportSection, type ReportSectionData } from '@/components/report/report-section';

import { reportStatusLabels } from './Index';

interface PageProps {
    report: { id: string; number: string; version: number; status: string; company: string; founder_id: string; created_at: string };
    sections: ReportSectionData[];
    issues: string[];
    editable: boolean;
    can_send: boolean;
    can_revise: boolean;
    shares: { id: string; investor: string; granted_at: string; active: boolean; views: number }[];
    corrections: { id: string; body: string; status: string; response: string | null; at: string }[];
    events: { event: string; by: string; at: string }[];
}

const panel = 'rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] sm:p-6';

export default function ReportShow({ report, sections, issues, editable, can_send, can_revise, shares, corrections, events }: PageProps) {
    const { flash, errors } = usePage<{ flash: { success?: string }; errors: Record<string, string> }>().props;
    const byKey = Object.fromEntries(sections.map((s) => [s.key, s]));
    const commercial: { matter: string }[] = Array.isArray(byKey.commercial?.auto) ? byKey.commercial.auto : [];

    const form = useForm<{ summary: string; actions: string[]; observations: Record<string, string> }>({
        summary: byKey.summary?.text?.body ?? '',
        actions: byKey.action_plan?.text?.items ?? [],
        observations: byKey.commercial?.text?.observations ?? {},
    });

    const [answering, setAnswering] = useState<{ id: string; note: string } | null>(null);

    function answer(id: string, accept: boolean, note: string) {
        router.post(route('admin.reports.corrections.answer', { report: report.id, correction: id }), { accept, note }, { preserveScroll: true, onSuccess: () => setAnswering(null) });
    }

    function save(e: FormEvent) {
        e.preventDefault();
        form.put(route('admin.reports.update', { report: report.id }), { preserveScroll: true });
    }

    return (
        <AdminLayout>
            <Head title={`${report.number} — Reports`} />

            <div className="mx-auto w-full max-w-3xl space-y-6 px-4 py-6 sm:px-6 lg:py-8">
                <Link href={route('admin.reports.index')} className="inline-flex items-center gap-2 text-sm font-semibold text-zinc-600 hover:text-zinc-950">
                    <ArrowLeft className="size-4" /> Back to reports
                </Link>

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-extrabold tracking-tight text-zinc-950">
                            {report.number} <span className="text-base font-normal text-zinc-400">v{report.version}</span>
                        </h1>
                        <p className="mt-1 text-sm text-zinc-600">
                            {report.company} · <span className="font-semibold text-[#3A54A5]">{reportStatusLabels[report.status] ?? report.status}</span>
                        </p>
                    </div>
                    <div className="flex gap-2">
                        <Link href={route('admin.founders.assessment.show', { founder: report.founder_id })} className="text-sm font-semibold text-[#3A54A5] hover:underline">
                            Assessment ratings
                        </Link>
                        <a href={route('admin.reports.pdf', { report: report.id })} className="text-sm font-semibold text-[#3A54A5] hover:underline">
                            PDF
                        </a>
                        {editable && (
                            <Button variant="outline" size="sm" onClick={() => router.post(route('admin.reports.rebuild', { report: report.id }), {}, { preserveScroll: true })}>
                                Refresh from assessment
                            </Button>
                        )}
                    </div>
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

                {editable && (
                    <section className={`${panel} flex flex-wrap items-center justify-between gap-3`}>
                        <p className="text-sm text-zinc-600">{can_send ? 'Ready to send. The founder gets 5 business days to review it.' : 'Fix the points below before sending.'}</p>
                        <Button
                            size="sm"
                            disabled={!can_send}
                            onClick={() => window.confirm('Send this draft to the founder? The content is frozen once it is sent.') && router.post(route('admin.reports.send', { report: report.id }))}
                        >
                            Send to the founder
                        </Button>
                    </section>
                )}

                {can_revise && (
                    <section className={`${panel} flex flex-wrap items-center justify-between gap-3`}>
                        <p className="text-sm text-zinc-600">Changing a report that has gone to the founder starts a new version. The old one stays on record.</p>
                        <Button size="sm" variant="outline" onClick={() => router.post(route('admin.reports.revise', { report: report.id }))}>
                            Start a new version
                        </Button>
                    </section>
                )}

                {shares.length > 0 && (
                    <section className={`${panel} space-y-2`}>
                        <h2 className="text-sm font-bold text-zinc-950">Shared with investors</h2>
                        {shares.map((sh) => (
                            <div key={sh.id} className="flex items-center justify-between rounded-xl bg-zinc-50 px-3 py-2 text-sm">
                                <span>
                                    {sh.investor} <span className="text-xs text-zinc-400">since {sh.granted_at} · {sh.views} views · {sh.active ? 'active' : 'removed'}</span>
                                </span>
                                {sh.active && (
                                    <button type="button" onClick={() => router.post(route('admin.reports.shares.revoke', { share: sh.id }), {}, { preserveScroll: true })} className="text-xs font-semibold text-rose-600 hover:underline">
                                        Remove access
                                    </button>
                                )}
                            </div>
                        ))}
                    </section>
                )}

                {corrections.length > 0 && (
                    <section className={`${panel} space-y-3`}>
                        <h2 className="text-sm font-bold text-zinc-950">Founder corrections</h2>
                        {corrections.map((c) => (
                            <div key={c.id} className="rounded-xl bg-zinc-50 px-3 py-2 text-sm">
                                <p className="text-zinc-800">{c.body}</p>
                                <p className="mt-1 text-xs text-zinc-500">
                                    {c.at} · {c.status}
                                    {c.response ? `: ${c.response}` : ''}
                                </p>
                                {c.status === 'open' &&
                                    (answering?.id === c.id ? (
                                        <div className="mt-2 flex flex-wrap gap-2">
                                            <input
                                                aria-label="Reply"
                                                value={answering.note}
                                                onChange={(e) => setAnswering({ id: c.id, note: e.target.value })}
                                                placeholder="Your reply to the founder"
                                                className="min-w-0 flex-1 rounded-lg border border-zinc-300 px-3 py-2 text-sm"
                                            />
                                            <Button size="sm" disabled={!answering.note.trim()} onClick={() => answer(c.id, true, answering.note)}>
                                                Accept
                                            </Button>
                                            <Button size="sm" variant="outline" disabled={!answering.note.trim()} onClick={() => answer(c.id, false, answering.note)}>
                                                Decline
                                            </Button>
                                        </div>
                                    ) : (
                                        <button type="button" onClick={() => setAnswering({ id: c.id, note: '' })} className="mt-2 text-xs font-semibold text-[#3A54A5] hover:underline">
                                            Reply
                                        </button>
                                    ))}
                            </div>
                        ))}
                    </section>
                )}

                {editable && issues.length > 0 && (
                    <section role="note" className="rounded-2xl border border-amber-200 bg-amber-50/60 p-5">
                        <h2 className="text-sm font-bold text-amber-900">To fix before this goes to the founder</h2>
                        <ul className="mt-2 list-disc space-y-1 pl-5 text-sm text-amber-900">
                            {issues.map((i) => (
                                <li key={i}>{i}</li>
                            ))}
                        </ul>
                    </section>
                )}

                {editable && (
                    <form onSubmit={save} className={`${panel} space-y-5`}>
                        <h2 className="text-sm font-bold text-zinc-950">Analyst writing</h2>
                        <label className="block text-sm font-semibold text-zinc-900">
                            Readiness summary
                            <span className="block text-xs font-normal text-zinc-500">Name every material gap and red flag.</span>
                            <textarea
                                rows={6}
                                value={form.data.summary}
                                onChange={(e) => form.setData('summary', e.target.value)}
                                className="mt-1 block w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm font-normal"
                            />
                        </label>

                        {commercial.length > 0 && (
                            <div className="space-y-3">
                                <h3 className="text-sm font-bold text-zinc-950">Commercial observations</h3>
                                {commercial.map((c) => (
                                    <label key={c.matter} className="block text-xs font-semibold text-zinc-600">
                                        {c.matter}
                                        <input
                                            value={form.data.observations[c.matter] ?? ''}
                                            onChange={(e) => form.setData('observations', { ...form.data.observations, [c.matter]: e.target.value })}
                                            className="mt-1 block w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm font-normal"
                                        />
                                    </label>
                                ))}
                            </div>
                        )}

                        <div className="space-y-2">
                            <h3 className="text-sm font-bold text-zinc-950">Action plan</h3>
                            {form.data.actions.map((a, i) => (
                                <div key={i} className="flex items-center gap-2">
                                    <input
                                        aria-label={`Action ${i + 1}`}
                                        value={a}
                                        onChange={(e) => form.setData('actions', form.data.actions.map((x, j) => (j === i ? e.target.value : x)))}
                                        className="min-w-0 flex-1 rounded-lg border border-zinc-300 px-3 py-2 text-sm"
                                    />
                                    <button type="button" aria-label="Remove action" onClick={() => form.setData('actions', form.data.actions.filter((_, j) => j !== i))} className="rounded-md p-1.5 text-zinc-400 hover:text-zinc-900">
                                        <X className="size-4" />
                                    </button>
                                </div>
                            ))}
                            <Button type="button" variant="outline" size="sm" onClick={() => form.setData('actions', [...form.data.actions, ''])}>
                                <Plus data-icon="inline-start" /> Add action
                            </Button>
                        </div>

                        <div className="flex justify-end">
                            <Button type="submit" disabled={form.processing}>
                                {form.processing && <LoaderCircle data-icon="inline-start" className="animate-spin" />}
                                Save
                            </Button>
                        </div>
                    </form>
                )}

                {sections.map((s) => (
                    <section key={s.key} className={panel}>
                        <div className="flex items-baseline justify-between gap-2">
                            <h2 className="text-sm font-bold text-zinc-950">{s.title}</h2>
                            <span className="text-[11px] font-semibold text-zinc-400">{s.source}</span>
                        </div>
                        <div className="mt-2">
                            <ReportSection s={s} />
                        </div>
                    </section>
                ))}

                <section className={panel}>
                    <h2 className="text-sm font-bold text-zinc-950">History</h2>
                    <ul className="mt-3 divide-y divide-zinc-100 text-sm">
                        {events.map((e, i) => (
                            <li key={i} className="flex justify-between gap-3 py-2">
                                <span className="text-zinc-800">{e.event}</span>
                                <span className="text-xs text-zinc-500">
                                    {e.by} · {e.at}
                                </span>
                            </li>
                        ))}
                    </ul>
                </section>
            </div>
        </AdminLayout>
    );
}

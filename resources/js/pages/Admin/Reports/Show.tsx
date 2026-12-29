import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { LoaderCircle, Plus, X } from 'lucide-react';
import { useState, type FormEvent } from 'react';

import { AdminBadge, AdminButton as Button, AdminNotice, AdminSurface, adminLink } from '@/components/admin/ui';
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

const panel = 'rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-2xs';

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

            <AdminSurface
                title={`${report.number} v${report.version}`}
                subtitle={report.company}
                back={{ href: route('admin.reports.index'), label: 'Back to reports' }}
                actions={
                    <>
                        <AdminBadge tone={report.status === 'final' ? 'green' : report.status === 'founder_review' ? 'blue' : report.status === 'draft' ? 'amber' : 'grey'}>
                            {reportStatusLabels[report.status] ?? report.status}
                        </AdminBadge>
                        <Link href={route('admin.founders.assessment.show', { founder: report.founder_id })} className={adminLink}>
                            Assessment ratings
                        </Link>
                        <a href={route('admin.reports.pdf', { report: report.id })} className={adminLink}>
                            PDF
                        </a>
                        {editable && (
                            <Button variant="outline" size="sm" onClick={() => router.post(route('admin.reports.rebuild', { report: report.id }), {}, { preserveScroll: true })}>
                                Refresh from assessment
                            </Button>
                        )}
                    </>
                }
            >
                {flash?.success && <AdminNotice tone="success">{flash.success}</AdminNotice>}
                {errors?.general && <AdminNotice tone="error">{errors.general}</AdminNotice>}

                {editable && (
                    <section className={`${panel} flex flex-wrap items-center justify-between gap-3`}>
                        <p className="text-[13px] text-zinc-600">{can_send ? 'Ready to send. The founder gets 5 business days to review it.' : 'Fix the points below before sending.'}</p>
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
                        <p className="text-[13px] text-zinc-600">Changing a report that has gone to the founder starts a new version. The old one stays on record.</p>
                        <Button size="sm" variant="outline" onClick={() => router.post(route('admin.reports.revise', { report: report.id }))}>
                            Start a new version
                        </Button>
                    </section>
                )}

                {shares.length > 0 && (
                    <section className={`${panel} space-y-2`}>
                        <h2 className="text-xs font-bold tracking-wider text-zinc-950 uppercase">Shared with investors</h2>
                        {shares.map((sh) => (
                            <div key={sh.id} className="flex items-center justify-between rounded-xl bg-zinc-50 px-3 py-2 text-[13px]">
                                <span>
                                    {sh.investor} <span className="text-xs text-zinc-400">since {sh.granted_at} · {sh.views} {sh.views === 1 ? 'view' : 'views'} · {sh.active ? 'active' : 'removed'}</span>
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
                        <h2 className="text-xs font-bold tracking-wider text-zinc-950 uppercase">Founder corrections</h2>
                        {corrections.map((c) => (
                            <div key={c.id} className="rounded-xl bg-zinc-50 px-3 py-2 text-[13px]">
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
                                                className="min-w-0 flex-1 rounded-xl border border-zinc-200 bg-white px-3 py-2 text-xs text-zinc-900 shadow-2xs focus:border-zinc-400 focus:outline-none"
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
                    <section role="note" className="rounded-2xl border border-zinc-200/80 border-l-2 border-l-amber-500 bg-white p-5 shadow-2xs">
                        <h2 className="text-xs font-bold tracking-wider text-amber-900 uppercase">To fix before this goes to the founder</h2>
                        <ul className="mt-2 list-disc space-y-1 pl-5 text-[13px] text-amber-900">
                            {issues.map((i) => (
                                <li key={i}>{i}</li>
                            ))}
                        </ul>
                    </section>
                )}

                {editable && (
                    <form onSubmit={save} className={`${panel} space-y-5`}>
                        <h2 className="text-xs font-bold tracking-wider text-zinc-950 uppercase">Analyst writing</h2>
                        <label className="block text-[13px] font-semibold text-zinc-900">
                            Readiness summary
                            <span className="block text-xs font-normal text-zinc-500">Name every material gap and red flag.</span>
                            <textarea
                                rows={6}
                                value={form.data.summary}
                                onChange={(e) => form.setData('summary', e.target.value)}
                                className="mt-1 block w-full rounded-xl border border-zinc-200 bg-white px-3 py-2 text-xs text-zinc-900 shadow-2xs focus:border-zinc-400 focus:outline-none"
                            />
                        </label>

                        {commercial.length > 0 && (
                            <div className="space-y-3">
                                <h3 className="text-xs font-bold tracking-wider text-zinc-950 uppercase">Commercial observations</h3>
                                {commercial.map((c) => (
                                    <label key={c.matter} className="block text-xs font-semibold text-zinc-600">
                                        {c.matter}
                                        <input
                                            value={form.data.observations[c.matter] ?? ''}
                                            onChange={(e) => form.setData('observations', { ...form.data.observations, [c.matter]: e.target.value })}
                                            className="mt-1 block w-full rounded-xl border border-zinc-200 bg-white px-3 py-2 text-xs text-zinc-900 shadow-2xs focus:border-zinc-400 focus:outline-none"
                                        />
                                    </label>
                                ))}
                            </div>
                        )}

                        <div className="space-y-2">
                            <h3 className="text-xs font-bold tracking-wider text-zinc-950 uppercase">Action plan</h3>
                            {form.data.actions.map((a, i) => (
                                <div key={i} className="flex items-center gap-2">
                                    <input
                                        aria-label={`Action ${i + 1}`}
                                        value={a}
                                        onChange={(e) => form.setData('actions', form.data.actions.map((x, j) => (j === i ? e.target.value : x)))}
                                        className="min-w-0 flex-1 rounded-xl border border-zinc-200 bg-white px-3 py-2 text-xs text-zinc-900 shadow-2xs focus:border-zinc-400 focus:outline-none"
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
                            <h2 className="text-xs font-bold tracking-wider text-zinc-950 uppercase">{s.title}</h2>
                            <span className="text-[11px] font-semibold text-zinc-400">{s.source}</span>
                        </div>
                        <div className="mt-2">
                            <ReportSection s={s} />
                        </div>
                    </section>
                ))}

                <section className={panel}>
                    <h2 className="text-xs font-bold tracking-wider text-zinc-950 uppercase">History</h2>
                    <ul className="mt-3 divide-y divide-zinc-100 text-[13px]">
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
            </AdminSurface>
        </AdminLayout>
    );
}

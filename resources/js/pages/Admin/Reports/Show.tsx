import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { ArrowLeft, LoaderCircle, Plus, X } from 'lucide-react';
import { type FormEvent } from 'react';

import { Button } from '@/components/ui/button';
import AdminLayout from '@/layouts/admin-layout';

import { reportStatusLabels } from './Index';

interface Section {
    key: string;
    title: string;
    source: string;
    auto: Record<string, any>; // eslint-disable-line @typescript-eslint/no-explicit-any
    text: Record<string, any>; // eslint-disable-line @typescript-eslint/no-explicit-any
}

interface PageProps {
    report: { id: string; number: string; version: number; status: string; company: string; founder_id: string; created_at: string };
    sections: Section[];
    issues: string[];
    editable: boolean;
    events: { event: string; by: string; at: string }[];
}

const panel = 'rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] sm:p-6';

function Preview({ s }: { s: Section }) {
    const a = s.auto;

    switch (s.key) {
        case 'cover':
            return (
                <p className="text-sm text-zinc-700">
                    {a.company} · {a.date} · Overall {a.overall_score ?? '—'} {a.band ? `· ${a.band}` : ''}
                    {a.legal_review_firm && <span> · Legal review: {a.legal_review_firm}</span>}
                </p>
            );
        case 'scope':
            return (
                <p className="text-sm text-zinc-700">
                    {a.statement} {a.jurisdictions?.length > 0 && <span className="text-zinc-500">({a.jurisdictions.join(', ')})</span>}
                </p>
            );
        case 'dimensions':
            return (
                <ul className="grid gap-1 text-sm sm:grid-cols-2">
                    {a.length === 0 && <li className="text-zinc-500">No scores yet.</li>}
                    {Array.isArray(a) &&
                        a.map((d: { dimension: string; score: number; matters: number }) => (
                            <li key={d.dimension} className="flex justify-between rounded-lg bg-zinc-50 px-3 py-1.5">
                                <span>{d.dimension}</span>
                                <strong>{d.score}</strong>
                            </li>
                        ))}
                </ul>
            );
        case 'legal':
        case 'commercial':
            return (
                <ul className="space-y-2 text-sm">
                    {Array.isArray(a) && a.length === 0 && <li className="text-zinc-500">Nothing yet.</li>}
                    {Array.isArray(a) &&
                        a.map((r: { key: string; matter: string; market: string | null; rating_label: string; source: string; finding: string | null }) => (
                            <li key={r.key + (r.market ?? '')}>
                                <span className="font-semibold text-zinc-900">{r.matter}</span>
                                {r.market && <span className="text-zinc-400"> ({r.market})</span>}: {r.rating_label} <span className="text-xs text-zinc-400">{r.source}</span>
                                {r.finding && <p className="text-zinc-600">{r.finding}</p>}
                            </li>
                        ))}
                </ul>
            );
        case 'open_matters':
            return (
                <ol className="list-decimal space-y-1 pl-5 text-sm">
                    {Array.isArray(a) && a.length === 0 && <li className="list-none text-zinc-500">None.</li>}
                    {Array.isArray(a) &&
                        a.map((r: { matter: string; rating_label: string }, i: number) => (
                            <li key={i}>
                                {r.matter}: {r.rating_label}
                            </li>
                        ))}
                </ol>
            );
        case 'verified_profile':
            return (
                <p className="text-sm text-zinc-700">
                    {a.eligible ? 'Eligible.' : 'Not eligible yet:'} {a.reasons?.join(' ')}
                </p>
            );
        case 'appendix':
            return (
                <ul className="list-disc space-y-0.5 pl-5 text-sm">
                    {Array.isArray(a) && a.length === 0 && <li className="list-none text-zinc-500">No documents.</li>}
                    {Array.isArray(a) && a.map((d: { name: string }) => <li key={d.name}>{d.name}</li>)}
                </ul>
            );
        case 'accuracy_review':
        case 'notices':
            return <p className="text-sm text-zinc-700">{a.statement}</p>;
        default:
            return null;
    }
}

export default function ReportShow({ report, sections, issues, editable, events }: PageProps) {
    const { flash, errors } = usePage<{ flash: { success?: string }; errors: Record<string, string> }>().props;
    const byKey = Object.fromEntries(sections.map((s) => [s.key, s]));
    const commercial: { matter: string }[] = Array.isArray(byKey.commercial?.auto) ? byKey.commercial.auto : [];

    const form = useForm<{ summary: string; actions: string[]; observations: Record<string, string> }>({
        summary: byKey.summary?.text?.body ?? '',
        actions: byKey.action_plan?.text?.items ?? [],
        observations: byKey.commercial?.text?.observations ?? {},
    });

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
                            <Preview s={s} />
                            {s.key === 'summary' && <p className="mt-1 whitespace-pre-line text-sm text-zinc-700">{s.text.body || <span className="text-zinc-500">Not written yet.</span>}</p>}
                            {s.key === 'action_plan' && (
                                <ol className="list-decimal space-y-1 pl-5 text-sm text-zinc-700">
                                    {(s.text.items ?? []).length === 0 && <li className="list-none text-zinc-500">No actions yet.</li>}
                                    {(s.text.items ?? []).map((i: string, n: number) => (
                                        <li key={n}>{i}</li>
                                    ))}
                                </ol>
                            )}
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

import { Head, router, useForm, usePage } from '@inertiajs/react';
import { type FormEvent } from 'react';

import { ReportSection, type ReportSectionData } from '@/components/report/report-section';
import FounderLayout from '@/layouts/founder-layout';

interface PageProps {
    report: { id: string; number: string; version: number; status: string; closes: string | null; can_correct: boolean } | null;
    in_progress: boolean;
    sections?: ReportSectionData[];
    sharing?: { enabled: boolean; candidates: { id: string; name: string; firm: string | null }[]; shares: { id: string; name: string; firm: string | null; at: string }[] };
    corrections?: { id: string; body: string; status: string; response: string | null; at: string }[];
}

const panel = 'rounded-2xl border border-zinc-200/80 bg-white p-5 sm:p-6';

export default function FounderReport({ report, in_progress, sections = [], corrections = [], sharing }: PageProps) {
    const { auth, flash } = usePage<{ auth: { founder: { id?: number | string; full_name?: string | null; company_name?: string | null; email?: string } | null }; flash?: { success?: string; info?: string } }>().props;
    const form = useForm({ body: '' });
    const shareForm = useForm({ investor_id: '' });

    function submit(e: FormEvent) {
        e.preventDefault();
        if (!report) return;
        form.post(route('founder.report.correct', { report: report.id }), { preserveScroll: true, onSuccess: () => form.reset() });
    }

    return (
        <FounderLayout founder={auth.founder}>
            <Head title="Your report — Pinpoint" />

            <div className="mx-auto w-full max-w-3xl space-y-6 pb-10">
                {flash?.success && <p role="status" className="text-[14px] font-medium text-emerald-700">{flash.success}</p>}
                {flash?.info && <p role="status" className="text-[14px] font-medium text-[#2D4182]">{flash.info}</p>}

                {!report ? (
                    <div className={panel}>
                        <h1 className="text-xl font-bold text-zinc-950">Your assessment report</h1>
                        <p className="mt-2 text-sm text-zinc-600">{in_progress ? 'Your report is in progress. We will tell you as soon as it is ready to review.' : 'No report yet.'}</p>
                    </div>
                ) : (
                    <>
                        <header>
                            <h1 className="text-2xl font-bold tracking-tight text-zinc-950">
                                {report.number} <span className="text-base font-normal text-zinc-400">v{report.version}</span>
                            </h1>
                            <p className="mt-1 text-sm text-zinc-600">
                                {report.status === 'final' ? 'Final' : `Draft for your review${report.closes ? ` until ${report.closes}` : ''}`}
                                {' · '}
                                <a href={route('founder.report.pdf', { report: report.id })} className="font-semibold text-[#3A54A5] hover:underline">
                                    Download PDF
                                </a>
                            </p>
                            {in_progress && <p className="mt-1 text-xs text-zinc-500">An updated version is being prepared.</p>}
                        </header>

                        {sections.map((s) => (
                            <section key={s.key} className={panel}>
                                <h2 className="text-sm font-bold text-zinc-950">{s.title}</h2>
                                <div className="mt-2">
                                    <ReportSection s={s} />
                                </div>
                            </section>
                        ))}

                        {sharing?.enabled && (
                            <section className={`${panel} space-y-3`}>
                                <h2 className="text-sm font-bold text-zinc-950">Share this report with investors</h2>
                                <p className="text-xs text-zinc-500">Only investors you choose can read it. You can remove access at any time.</p>
                                {sharing.shares.map((s) => (
                                    <div key={s.id} className="flex items-center justify-between rounded-xl bg-zinc-50 px-3 py-2 text-sm">
                                        <span>
                                            {s.name}
                                            {s.firm ? `, ${s.firm}` : ''} <span className="text-xs text-zinc-400">since {s.at}</span>
                                        </span>
                                        <button type="button" onClick={() => router.delete(route('founder.report.shares.destroy', { share: s.id }), { preserveScroll: true })} className="text-xs font-semibold text-rose-600 hover:underline">
                                            Remove access
                                        </button>
                                    </div>
                                ))}
                                {sharing.candidates.filter((c) => !sharing.shares.some((s) => s.name === c.name && s.firm === c.firm)).length > 0 ? (
                                    <form
                                        onSubmit={(e) => {
                                            e.preventDefault();
                                            shareForm.post(route('founder.report.shares.store', { report: report.id }), { preserveScroll: true, onSuccess: () => shareForm.reset() });
                                        }}
                                        className="flex flex-wrap gap-2"
                                    >
                                        <select aria-label="Investor" value={shareForm.data.investor_id} onChange={(e) => shareForm.setData('investor_id', e.target.value)} className="min-w-0 flex-1 rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm">
                                            <option value="">Choose an investor</option>
                                            {sharing.candidates
                                                .filter((c) => !sharing.shares.some((s) => s.name === c.name && s.firm === c.firm))
                                                .map((c) => (
                                                    <option key={c.id} value={c.id}>
                                                        {c.name}
                                                        {c.firm ? `, ${c.firm}` : ''}
                                                    </option>
                                                ))}
                                        </select>
                                        <button type="submit" disabled={!shareForm.data.investor_id || shareForm.processing} className="rounded-lg bg-zinc-950 px-4 py-2 text-[13px] font-semibold text-white disabled:opacity-50">
                                            Share
                                        </button>
                                    </form>
                                ) : (
                                    <p className="text-sm text-zinc-500">No other investors have expressed interest yet.</p>
                                )}
                                {shareForm.errors.investor_id && <p role="alert" className="text-xs font-semibold text-rose-600">{shareForm.errors.investor_id}</p>}
                            </section>
                        )}

                        {report.status === 'final' ? null : (
                            <section className={`${panel} space-y-4`}>
                                <h2 className="text-sm font-bold text-zinc-950">Point out a factual error</h2>
                                <p className="text-xs text-zinc-500">Ratings are Pinpoint&apos;s assessment. You can correct facts such as dates, names and figures.</p>
                                {report.can_correct ? (
                                    <form onSubmit={submit} className="space-y-2">
                                        <textarea
                                            aria-label="Correction"
                                            rows={3}
                                            value={form.data.body}
                                            onChange={(e) => form.setData('body', e.target.value)}
                                            className="block w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm"
                                            placeholder="What is wrong, and what is correct? (at least 10 characters)"
                                        />
                                        {form.errors.body && <p role="alert" className="text-xs font-semibold text-rose-600">{form.errors.body}</p>}
                                        <div className="flex flex-wrap gap-2">
                                            <button type="submit" disabled={form.processing} className="rounded-lg bg-zinc-950 px-4 py-2 text-[13px] font-semibold text-white">
                                                Send correction
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => router.post(route('founder.report.approve', { report: report.id }), {}, { preserveScroll: true })}
                                                className="rounded-lg border border-zinc-300 bg-white px-4 py-2 text-[13px] font-semibold text-zinc-900"
                                            >
                                                Everything is accurate
                                            </button>
                                        </div>
                                    </form>
                                ) : (
                                    <p className="text-sm text-zinc-600">The review window has closed.</p>
                                )}
                                {corrections.map((c) => (
                                    <div key={c.id} className="rounded-xl bg-zinc-50 px-3 py-2 text-sm">
                                        <p className="text-zinc-800">{c.body}</p>
                                        <p className="mt-1 text-xs text-zinc-500">
                                            {c.at} · {c.status === 'open' ? 'Waiting for a reply' : c.status === 'accepted' ? 'Accepted' : 'Not accepted'}
                                            {c.response ? `: ${c.response}` : ''}
                                        </p>
                                    </div>
                                ))}
                            </section>
                        )}
                    </>
                )}
            </div>
        </FounderLayout>
    );
}

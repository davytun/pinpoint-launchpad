import { Head, router, useForm, usePage } from '@inertiajs/react';
import { type FormEvent } from 'react';

import { ReportSection, type ReportSectionData } from '@/components/report/report-section';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import FounderLayout from '@/layouts/founder-layout';

interface PageProps {
    report: { id: string; number: string; version: number; status: string; closes: string | null; can_correct: boolean } | null;
    in_progress: boolean;
    sections?: ReportSectionData[];
    sharing?: { enabled: boolean; candidates: { id: string; name: string; firm: string | null }[]; shares: { id: string; investor_id: string; name: string; firm: string | null; at: string }[] };
    corrections?: { id: string; body: string; status: string; response: string | null; at: string }[];
}

const primaryButton =
    'inline-flex min-h-11 items-center justify-center rounded-xl bg-[#3A54A5] px-5 text-[13px] font-semibold text-white transition-colors hover:bg-[#2D4182] disabled:opacity-50';
const secondaryButton =
    'inline-flex min-h-11 items-center justify-center rounded-xl border border-zinc-200 bg-white px-5 text-[13px] font-medium text-zinc-700 transition-colors hover:border-zinc-400';

export default function FounderReport({ report, in_progress, sections = [], corrections = [], sharing }: PageProps) {
    const { auth, flash } = usePage<{ auth: { founder: { id?: number | string; full_name?: string | null; company_name?: string | null; email?: string } | null }; flash?: { success?: string; info?: string } }>().props;
    const form = useForm({ body: '' });
    const shareForm = useForm({ investor_id: '' });
    const available = sharing?.candidates.filter((c) => !sharing.shares.some((s) => s.investor_id === c.id)) ?? [];

    function submit(e: FormEvent) {
        e.preventDefault();
        if (!report) return;
        form.post(route('founder.report.correct', { report: report.id }), { preserveScroll: true, onSuccess: () => form.reset() });
    }

    return (
        <FounderLayout founder={auth.founder}>
            <Head title="Your report — Pinpoint" />

            <div className="flex h-full max-h-full min-w-0 flex-1 flex-col overflow-hidden">
                <header className="shrink-0 pb-6">
                    <p className="text-[13px] text-zinc-500">Your assessment report</p>
                    {report ? (
                        <>
                            <h1 className="font-display mt-1 text-[1.75rem] leading-tight font-bold tracking-tight text-zinc-950 sm:text-[2rem]">
                                {report.number} <span className="text-[1.1rem] font-medium text-zinc-400">v{report.version}</span>
                            </h1>
                            <p className="mt-1.5 text-[13px] text-zinc-500">
                                {report.status === 'final' ? 'Final' : `Draft for your review${report.closes ? ` until ${report.closes}` : ''}`}
                                <span className="mx-1.5 text-zinc-300">·</span>
                                <a href={route('founder.report.pdf', { report: report.id })} className="font-semibold text-[#3A54A5] hover:underline">
                                    Download PDF
                                </a>
                            </p>
                            {in_progress && <p className="mt-1 text-[13px] text-zinc-500">An updated version is being prepared.</p>}
                        </>
                    ) : (
                        <h1 className="font-display mt-1 text-[1.75rem] leading-tight font-bold tracking-tight text-zinc-950 sm:text-[2rem]">Report</h1>
                    )}
                </header>

                <div className="no-scrollbar min-h-0 flex-1 space-y-8 overflow-y-auto pb-10">
                    {flash?.success && (
                        <p role="status" className="text-[14px] font-medium text-emerald-700">
                            {flash.success}
                        </p>
                    )}
                    {flash?.info && (
                        <p role="status" className="text-[14px] font-medium text-[#2D4182]">
                            {flash.info}
                        </p>
                    )}

                    {!report ? (
                        <p className="max-w-md text-[14px] leading-relaxed text-zinc-600">
                            {in_progress ? 'Your report is in progress. We will tell you as soon as it is ready to review.' : 'You do not have a report yet.'}
                        </p>
                    ) : (
                        <>
                            {sections.map((s) => (
                                <section key={s.key}>
                                    <h2 className="text-[15px] font-semibold text-zinc-950">{s.title}</h2>
                                    <div className="mt-4 border-t border-zinc-100 pt-4">
                                        <ReportSection s={s} />
                                    </div>
                                </section>
                            ))}

                            {sharing?.enabled && (
                                <section>
                                    <h2 className="text-[15px] font-semibold text-zinc-950">Share this report with investors</h2>
                                    <p className="mt-1 text-[13px] text-zinc-500">Only investors you choose can read it. You can remove access at any time.</p>

                                    {sharing.shares.length > 0 && (
                                        <ul className="mt-4 divide-y divide-zinc-100 border-t border-zinc-100">
                                            {sharing.shares.map((s) => (
                                                <li key={s.id} className="flex items-center justify-between gap-4 py-3">
                                                    <div className="min-w-0">
                                                        <p className="truncate text-[14px] font-semibold text-zinc-950">{s.name}</p>
                                                        <p className="mt-0.5 truncate text-[13px] text-zinc-500">
                                                            {s.firm ? `${s.firm} · ` : ''}since {s.at}
                                                        </p>
                                                    </div>
                                                    <button
                                                        type="button"
                                                        onClick={() => router.delete(route('founder.report.shares.destroy', { share: s.id }), { preserveScroll: true })}
                                                        className="shrink-0 text-[13px] font-semibold text-rose-600 hover:underline"
                                                    >
                                                        Remove access
                                                    </button>
                                                </li>
                                            ))}
                                        </ul>
                                    )}

                                    {available.length > 0 ? (
                                        <form
                                            onSubmit={(e) => {
                                                e.preventDefault();
                                                shareForm.post(route('founder.report.shares.store', { report: report.id }), { preserveScroll: true, onSuccess: () => shareForm.reset() });
                                            }}
                                            className="mt-4 flex flex-wrap gap-2"
                                        >
                                            <div className="min-w-0 flex-1 sm:max-w-sm">
                                                <Select value={shareForm.data.investor_id || undefined} onValueChange={(v) => shareForm.setData('investor_id', v)}>
                                                    <SelectTrigger
                                                        aria-label="Investor"
                                                        className="h-11 w-full rounded-xl border-zinc-200 bg-white px-3 text-[13px] font-medium text-zinc-900 shadow-none focus:border-[#3A54A5] focus:ring-2 focus:ring-[#3A54A5]/10 data-[placeholder]:text-zinc-400"
                                                    >
                                                        <SelectValue placeholder="Choose an investor" />
                                                    </SelectTrigger>
                                                    <SelectContent className="rounded-xl border-zinc-200 bg-white p-1 shadow-lg">
                                                        {available.map((c) => (
                                                            <SelectItem key={c.id} value={c.id} className="cursor-pointer rounded-lg px-2.5 py-2 text-[13px] focus:bg-zinc-100">
                                                                {c.name}
                                                                {c.firm ? `, ${c.firm}` : ''}
                                                            </SelectItem>
                                                        ))}
                                                    </SelectContent>
                                                </Select>
                                            </div>
                                            <button type="submit" disabled={!shareForm.data.investor_id || shareForm.processing} className={primaryButton}>
                                                Share
                                            </button>
                                        </form>
                                    ) : (
                                        <p className="mt-4 text-[14px] text-zinc-500">No other investors have expressed interest yet.</p>
                                    )}
                                    {shareForm.errors.investor_id && (
                                        <p role="alert" className="mt-2 text-[13px] font-semibold text-rose-600">
                                            {shareForm.errors.investor_id}
                                        </p>
                                    )}
                                </section>
                            )}

                            {report.status !== 'final' && (
                                <section>
                                    <h2 className="text-[15px] font-semibold text-zinc-950">Point out a factual error</h2>
                                    <p className="mt-1 text-[13px] text-zinc-500">Ratings are Pinpoint&apos;s assessment. You can correct facts such as dates, names and figures.</p>

                                    {report.can_correct ? (
                                        <form onSubmit={submit} className="mt-4">
                                            <textarea
                                                aria-label="Correction"
                                                rows={3}
                                                value={form.data.body}
                                                onChange={(e) => form.setData('body', e.target.value)}
                                                className="w-full resize-none border border-zinc-200 bg-white px-3 py-2.5 text-[14px] text-zinc-900 placeholder:text-zinc-400 focus:border-zinc-500 focus:ring-2 focus:ring-zinc-200 focus:outline-none"
                                                placeholder="What is wrong, and what is correct? (at least 10 characters)"
                                            />
                                            {form.errors.body && (
                                                <p role="alert" className="mt-1.5 text-[13px] font-semibold text-rose-600">
                                                    {form.errors.body}
                                                </p>
                                            )}
                                            <div className="mt-3 flex flex-wrap gap-2">
                                                <button type="submit" disabled={form.processing} className={primaryButton}>
                                                    Send correction
                                                </button>
                                                <button
                                                    type="button"
                                                    onClick={() => router.post(route('founder.report.approve', { report: report.id }), {}, { preserveScroll: true })}
                                                    className={secondaryButton}
                                                >
                                                    Everything is accurate
                                                </button>
                                            </div>
                                        </form>
                                    ) : (
                                        <p className="mt-4 text-[14px] text-zinc-600">The review window has closed.</p>
                                    )}

                                    {corrections.length > 0 && (
                                        <ul className="mt-6 divide-y divide-zinc-100 border-t border-zinc-100">
                                            {corrections.map((c) => (
                                                <li key={c.id} className="py-4">
                                                    <p className="text-[14px] text-zinc-900">{c.body}</p>
                                                    <p className="mt-1 text-[13px] text-zinc-500">
                                                        {c.at}
                                                        <span className="mx-1.5 text-zinc-300">·</span>
                                                        {c.status === 'open' ? 'Waiting for a reply' : c.status === 'accepted' ? 'Accepted' : 'Not accepted'}
                                                        {c.response ? `: ${c.response}` : ''}
                                                    </p>
                                                </li>
                                            ))}
                                        </ul>
                                    )}
                                </section>
                            )}
                        </>
                    )}
                </div>
            </div>
        </FounderLayout>
    );
}

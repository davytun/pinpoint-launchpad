import { Head, Link } from '@inertiajs/react';
import { ArrowRight, FileText } from 'lucide-react';

import { InvestorHeader } from '@/components/investor-header';

interface Row {
    number: string;
    version: number;
    company: string | null;
    finalised_at: string | null;
}

export default function InvestorReports({ reports }: { reports: Row[] }) {
    return (
        <main className="min-h-screen bg-stone-50 text-zinc-900 antialiased selection:bg-zinc-900 selection:text-white">
            <Head title="Reports | Pinpoint" />
            <InvestorHeader activeTab="reports" />

            <section className="mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
                <div className="border-b border-zinc-200 pb-8 sm:flex sm:items-end sm:justify-between sm:pb-10">
                    <div>
                        <p className="text-[10px] font-bold tracking-[0.16em] text-zinc-400 uppercase">Private investor workspace</p>
                        <h1 className="mt-3 text-3xl font-semibold tracking-[-0.04em] text-zinc-950 sm:text-4xl">Reports</h1>
                        <p className="mt-3 max-w-2xl text-sm leading-6 text-zinc-600">Assessment reports founders chose to share with you.</p>
                    </div>
                    <p className="mt-5 text-sm text-zinc-500 sm:mt-0">
                        <span className="font-mono font-semibold text-zinc-900">{reports.length}</span> shared {reports.length === 1 ? 'report' : 'reports'}
                    </p>
                </div>

                {reports.length === 0 ? (
                    <div className="mx-auto max-w-xl py-20 text-center">
                        <div className="mx-auto flex size-12 items-center justify-center rounded-full bg-zinc-100 text-zinc-500">
                            <FileText className="size-5" />
                        </div>
                        <h2 className="mt-5 text-lg font-semibold text-zinc-950">No reports shared yet</h2>
                        <p className="mt-2 text-sm leading-6 text-zinc-500">
                            When a founder shares their final assessment report after you show interest, it will appear here.
                        </p>
                        <Link
                            href={route('investor.spotlight.index')}
                            className="mt-6 inline-flex items-center gap-2 text-sm font-semibold text-zinc-900 underline underline-offset-4"
                        >
                            Browse spotlight <ArrowRight className="size-4" />
                        </Link>
                    </div>
                ) : (
                    <div className="mt-8 space-y-3">
                        {reports.map((r) => (
                            <Link
                                key={r.number}
                                href={route('investor.reports.show', { number: r.number })}
                                className="group grid gap-4 rounded-xl border border-zinc-200 bg-white px-4 py-6 transition-colors hover:border-zinc-300 hover:shadow-sm sm:grid-cols-[minmax(0,1fr)_12rem_auto] sm:items-center"
                            >
                                <div className="flex min-w-0 items-start gap-4">
                                    <div className="mt-0.5 flex size-10 shrink-0 items-center justify-center rounded-xl bg-zinc-100 text-zinc-700">
                                        <FileText className="size-5" />
                                    </div>
                                    <div className="min-w-0">
                                        <h2 className="truncate text-base font-semibold text-zinc-950">{r.company ?? r.number}</h2>
                                        <p className="mt-1 text-sm text-zinc-500">
                                            <span className="font-mono">{r.number}</span> · version {r.version}
                                        </p>
                                    </div>
                                </div>
                                <p className="text-xs text-zinc-500">{r.finalised_at ? `Final ${r.finalised_at}` : 'Final'}</p>
                                <span className="inline-flex items-center gap-1.5 text-sm font-semibold text-zinc-900">
                                    Open report <ArrowRight className="size-4 transition-transform group-hover:translate-x-1" />
                                </span>
                            </Link>
                        ))}
                    </div>
                )}
            </section>
        </main>
    );
}

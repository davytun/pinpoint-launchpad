import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, LockKeyhole } from 'lucide-react';

import { InvestorHeader } from '@/components/investor-header';
import { ReportSection, type ReportSectionData } from '@/components/report/report-section';

interface PageProps {
    report: { number: string; version: number; company: string | null; finalised_at: string | null };
    sections: ReportSectionData[];
}

export default function InvestorReportShow({ report, sections }: PageProps) {
    return (
        <main className="min-h-screen bg-stone-50 text-zinc-900 antialiased selection:bg-zinc-900 selection:text-white">
            <Head title={`${report.company ?? report.number} Report | Pinpoint`} />
            <InvestorHeader activeTab="reports" />

            <section className="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-12 lg:px-8">
                <Link
                    href={route('investor.reports.index')}
                    className="inline-flex items-center gap-1.5 text-xs font-semibold text-zinc-500 transition-colors hover:text-zinc-950"
                >
                    <ArrowLeft className="size-4" />
                    All reports
                </Link>

                <div className="mt-8 border-b border-zinc-200 pb-8 sm:flex sm:items-end sm:justify-between sm:pb-10">
                    <div>
                        <p className="text-[10px] font-bold tracking-[0.16em] text-zinc-400 uppercase">Shared assessment report</p>
                        <h1 className="mt-3 text-3xl font-semibold tracking-[-0.04em] text-zinc-950 sm:text-4xl">{report.company ?? report.number}</h1>
                        <p className="mt-3 text-sm text-zinc-600">
                            <span className="font-mono">{report.number}</span> · version {report.version}
                            {report.finalised_at ? ` · final ${report.finalised_at}` : ''}
                        </p>
                    </div>
                    <div className="mt-5 inline-flex items-center gap-2 border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-800 sm:mt-0">
                        <LockKeyhole className="size-4" />
                        Read only
                    </div>
                </div>

                <div className="max-w-3xl space-y-4 py-8 sm:py-10">
                    {sections.map((s) => (
                        <section key={s.key} className="rounded-xl border border-zinc-200 bg-white p-5 shadow-sm sm:p-6">
                            <h2 className="text-base font-semibold tracking-tight text-zinc-950">{s.title}</h2>
                            <div className="mt-3 border-t border-zinc-100 pt-3">
                                <ReportSection s={s} />
                            </div>
                        </section>
                    ))}
                </div>
            </section>
        </main>
    );
}

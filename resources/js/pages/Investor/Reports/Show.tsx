import { Head, Link } from '@inertiajs/react';

import { InvestorHeader } from '@/components/investor-header';
import { ReportSection, type ReportSectionData } from '@/components/report/report-section';

interface PageProps {
    report: { number: string; version: number; company: string | null; finalised_at: string | null };
    sections: ReportSectionData[];
}

export default function InvestorReportShow({ report, sections }: PageProps) {
    return (
        <main className="min-h-screen bg-stone-50 text-zinc-900 antialiased">
            <Head title={`${report.company ?? report.number} — Report`} />
            <InvestorHeader activeTab="reports" />

            <section className="mx-auto max-w-2xl space-y-6 px-4 py-10 sm:px-6 sm:py-12 lg:px-8">
                <Link href={route('investor.reports.index')} className="text-[13px] font-semibold text-[#3A54A5] hover:underline">
                    Back to reports
                </Link>
                <header>
                    <h1 className="font-display text-[1.75rem] font-bold tracking-tight text-zinc-950">{report.company ?? report.number}</h1>
                    <p className="mt-1 text-[13px] text-zinc-500">
                        {report.number} · v{report.version}
                        {report.finalised_at ? ` · final ${report.finalised_at}` : ''}
                    </p>
                </header>

                {sections.map((s) => (
                    <div key={s.key} className="border-t border-zinc-200 pt-5">
                        <h2 className="text-sm font-bold text-zinc-950">{s.title}</h2>
                        <div className="mt-2">
                            <ReportSection s={s} />
                        </div>
                    </div>
                ))}
            </section>
        </main>
    );
}

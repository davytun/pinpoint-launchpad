import { Head, Link } from '@inertiajs/react';

import { InvestorHeader } from '@/components/investor-header';

interface Row {
    number: string;
    version: number;
    company: string | null;
    finalised_at: string | null;
}

export default function InvestorReports({ reports }: { reports: Row[] }) {
    return (
        <main className="min-h-screen bg-stone-50 text-zinc-900 antialiased">
            <Head title="Reports" />
            <InvestorHeader activeTab="reports" />

            <section className="mx-auto max-w-2xl px-4 py-10 sm:px-6 sm:py-12 lg:px-8">
                <header className="mb-6">
                    <h1 className="font-display text-[1.75rem] font-bold tracking-tight text-zinc-950">Reports</h1>
                    <p className="mt-1 text-[14px] text-zinc-500">Assessment reports founders chose to share with you.</p>
                </header>

                {reports.length === 0 ? (
                    <p className="border-t border-zinc-200 pt-8 text-[15px] text-zinc-600">Nothing has been shared with you yet.</p>
                ) : (
                    <ul className="divide-y divide-zinc-200 border-y border-zinc-200">
                        {reports.map((r) => (
                            <li key={r.number}>
                                <Link href={route('investor.reports.show', { number: r.number })} className="flex items-center justify-between gap-3 py-4 hover:bg-white">
                                    <span className="text-[15px] font-semibold text-zinc-950">{r.company ?? r.number}</span>
                                    <span className="text-[12px] text-zinc-500">
                                        {r.number} · v{r.version}
                                        {r.finalised_at ? ` · ${r.finalised_at}` : ''}
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </section>
        </main>
    );
}

import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';

import AdminLayout from '@/layouts/admin-layout';

import { reportStatusLabels } from './Index';

interface PageProps {
    report: { id: string; number: string; version: number; status: string; company: string; founder_id: string; created_at: string; review_closes_at: string | null; finalised_at: string | null };
    events: { event: string; by: string; at: string }[];
}

export default function ReportShow({ report, events }: PageProps) {
    const { flash } = usePage<{ flash: { success?: string } }>().props;

    return (
        <AdminLayout>
            <Head title={`${report.number} — Reports`} />

            <div className="mx-auto w-full max-w-3xl space-y-6 px-4 py-6 sm:px-6 lg:py-8">
                <Link href={route('admin.reports.index')} className="inline-flex items-center gap-2 text-sm font-semibold text-zinc-600 hover:text-zinc-950">
                    <ArrowLeft className="size-4" /> Back to reports
                </Link>

                <div>
                    <h1 className="text-2xl font-extrabold tracking-tight text-zinc-950">
                        {report.number} <span className="text-base font-normal text-zinc-400">v{report.version}</span>
                    </h1>
                    <p className="mt-1 text-sm text-zinc-600">
                        {report.company} · <span className="font-semibold text-[#3A54A5]">{reportStatusLabels[report.status] ?? report.status}</span>
                    </p>
                </div>

                {flash?.success && (
                    <p role="status" className="rounded-xl bg-emerald-50 px-4 py-2.5 text-sm font-semibold text-emerald-700">
                        {flash.success}
                    </p>
                )}

                <section className="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] sm:p-6">
                    <h2 className="text-sm font-bold text-zinc-950">Report content</h2>
                    <p className="mt-2 text-sm text-zinc-600">The sections are built in the next step. This report is a numbered draft for now.</p>
                    <Link href={route('admin.founders.assessment.show', { founder: report.founder_id })} className="mt-2 inline-block text-sm font-semibold text-[#3A54A5] hover:underline">
                        Open the assessment ratings
                    </Link>
                </section>

                <section className="rounded-2xl border border-zinc-200/80 bg-white p-5 sm:p-6">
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

import { Head, Link } from '@inertiajs/react';

import AdminLayout from '@/layouts/admin-layout';

interface Row {
    id: string;
    number: string;
    version: number;
    status: string;
    company: string;
    created_at: string;
}

export const reportStatusLabels: Record<string, string> = {
    draft: 'Draft',
    founder_review: 'With the founder',
    final: 'Final',
    superseded: 'Superseded',
};

export default function ReportsIndex({ reports }: { reports: Row[] }) {
    return (
        <AdminLayout>
            <Head title="Reports" />

            <div className="mx-auto w-full max-w-4xl space-y-6 px-4 py-6 sm:px-6 lg:py-8">
                <h1 className="text-2xl font-extrabold tracking-tight text-zinc-950">Reports</h1>

                {reports.length === 0 ? (
                    <p className="rounded-2xl border border-zinc-200/80 bg-white px-5 py-10 text-center text-sm text-zinc-500">
                        No reports yet. Start one from a founder&apos;s assessment ratings page once the legal review is accepted.
                    </p>
                ) : (
                    <ul className="divide-y divide-zinc-100 rounded-2xl border border-zinc-200/80 bg-white">
                        {reports.map((r) => (
                            <li key={r.id}>
                                <Link href={route('admin.reports.show', { report: r.id })} className="flex flex-wrap items-center justify-between gap-2 px-5 py-4 hover:bg-zinc-50">
                                    <div>
                                        <p className="text-sm font-semibold text-zinc-900">
                                            {r.number} <span className="font-normal text-zinc-400">v{r.version}</span>
                                        </p>
                                        <p className="text-xs text-zinc-500">{r.company}</p>
                                    </div>
                                    <div className="text-right">
                                        <p className="text-xs font-bold text-[#3A54A5]">{reportStatusLabels[r.status] ?? r.status}</p>
                                        <p className="text-xs text-zinc-400">{r.created_at}</p>
                                    </div>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </AdminLayout>
    );
}

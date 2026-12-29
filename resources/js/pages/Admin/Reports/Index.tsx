import { Head, Link } from '@inertiajs/react';

import { AdminBadge, AdminEmpty, AdminSurface, adminLink, adminTableHead } from '@/components/admin/ui';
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

const statusTone = { draft: 'amber', founder_review: 'blue', final: 'green', superseded: 'grey' } as const;

export default function ReportsIndex({ reports }: { reports: Row[] }) {
    return (
        <AdminLayout>
            <Head title="Reports" />

            <AdminSurface title="Reports" subtitle={`${reports.length} ${reports.length === 1 ? 'report' : 'reports'}`}>
                {reports.length === 0 ? (
                    <AdminEmpty>No reports yet. Start one from a founder&apos;s assessment ratings page once the legal review is accepted.</AdminEmpty>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[640px] border-collapse text-left">
                            <thead>
                                <tr className="border-b border-zinc-200">
                                    <th className={adminTableHead}>Report</th>
                                    <th className={adminTableHead}>Founder</th>
                                    <th className={adminTableHead}>Status</th>
                                    <th className={adminTableHead}>Created</th>
                                    <th className={adminTableHead} />
                                </tr>
                            </thead>
                            <tbody>
                                {reports.map((r) => (
                                    <tr key={r.id} className="border-b border-zinc-100 hover:bg-zinc-50/60">
                                        <td className="px-3 py-3.5 align-middle">
                                            <p className="text-[14px] font-semibold text-zinc-950">{r.number}</p>
                                            <p className="mt-0.5 text-[12px] text-zinc-500">Version {r.version}</p>
                                        </td>
                                        <td className="px-3 py-3.5 align-middle text-[13px] text-zinc-900">{r.company}</td>
                                        <td className="px-3 py-3.5 align-middle">
                                            <AdminBadge tone={statusTone[r.status as keyof typeof statusTone] ?? 'grey'}>{reportStatusLabels[r.status] ?? r.status}</AdminBadge>
                                        </td>
                                        <td className="px-3 py-3.5 align-middle text-[12px] text-zinc-500">{r.created_at}</td>
                                        <td className="px-3 py-3.5 text-right align-middle">
                                            <Link href={route('admin.reports.show', { report: r.id })} className={adminLink}>
                                                Open
                                            </Link>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </AdminSurface>
        </AdminLayout>
    );
}

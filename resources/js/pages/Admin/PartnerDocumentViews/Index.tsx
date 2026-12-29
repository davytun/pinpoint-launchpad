import { Head, router } from '@inertiajs/react';
import { Download } from 'lucide-react';
import { type FormEvent, useState } from 'react';

import { AdminEmpty, AdminSurface, adminTableHead, AdminSelect } from '@/components/admin/ui';
import AdminLayout from '@/layouts/admin-layout';

interface View {
    id: string;
    viewed_at: string;
    user: string;
    firm: string;
    reference: string;
    client: string | null;
    document: string;
    ip_address: string | null;
}

interface PageProps {
    views: { data: View[]; links: { url: string | null; label: string; active: boolean }[]; total: number };
    firms: { id: string; name: string }[];
    filters: Partial<Record<'firm' | 'reference' | 'user' | 'from' | 'to', string>>;
}

const field = 'h-9 rounded-xl border border-zinc-200 bg-white px-3 text-xs text-zinc-900 shadow-2xs focus:border-zinc-400 focus:outline-none';

export default function PartnerDocumentViewsIndex({ views, firms, filters }: PageProps) {
    const [values, setValues] = useState({
        firm: filters.firm ?? '',
        reference: filters.reference ?? '',
        user: filters.user ?? '',
        from: filters.from ?? '',
        to: filters.to ?? '',
    });

    const clean = () => Object.fromEntries(Object.entries(values).filter(([, v]) => v !== ''));

    function apply(e: FormEvent) {
        e.preventDefault();
        router.get(route('admin.partner-document-views.index'), clean(), { preserveState: true });
    }

    const exportUrl = route('admin.partner-document-views.export', clean());

    return (
        <AdminLayout>
            <Head title="Document view log — Admin" />

            <AdminSurface
                title="Document view log"
                subtitle={`${views.total.toLocaleString()} recorded views of client documents by partner firms`}
                actions={
                    <a
                        href={exportUrl}
                        className="inline-flex items-center gap-1.5 rounded-xl bg-zinc-950 px-3.5 py-1.5 text-xs font-semibold text-white shadow-2xs transition-all hover:bg-zinc-800"
                    >
                        <Download className="size-3.5" />
                        <span>Export CSV</span>
                    </a>
                }
            >
                <form onSubmit={apply} className="flex flex-wrap items-end gap-2">
                    <AdminSelect
                        compact
                        ariaLabel="Firm"
                        value={values.firm}
                        onChange={(v) => setValues({ ...values, firm: v })}
                        options={[{ value: '', label: 'All firms' }, ...firms.map((f) => ({ value: f.id, label: f.name }))]}
                    />
                    <input
                        aria-label="Work Order reference"
                        placeholder="Work Order"
                        value={values.reference}
                        onChange={(e) => setValues({ ...values, reference: e.target.value })}
                        className={field}
                    />
                    <input
                        aria-label="User name"
                        placeholder="User"
                        value={values.user}
                        onChange={(e) => setValues({ ...values, user: e.target.value })}
                        className={field}
                    />
                    <input
                        aria-label="From date"
                        type="date"
                        value={values.from}
                        onChange={(e) => setValues({ ...values, from: e.target.value })}
                        className={field}
                    />
                    <input
                        aria-label="To date"
                        type="date"
                        value={values.to}
                        onChange={(e) => setValues({ ...values, to: e.target.value })}
                        className={field}
                    />
                    <button type="submit" className="h-9 rounded-xl bg-zinc-950 px-4 text-xs font-semibold text-white shadow-2xs hover:bg-zinc-800">
                        Filter
                    </button>
                </form>

                {views.data.length === 0 ? (
                    <AdminEmpty>No document views match.</AdminEmpty>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[860px] border-collapse text-left">
                            <thead>
                                <tr className="border-b border-zinc-200">
                                    {['When', 'User', 'Firm', 'Work Order', 'Client', 'Document', 'IP'].map((h) => (
                                        <th key={h} className={adminTableHead}>
                                            {h}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                {views.data.map((v) => (
                                    <tr key={v.id} className="border-b border-zinc-100 hover:bg-zinc-50/60">
                                        <td className="px-3 py-3.5 align-middle whitespace-nowrap text-zinc-600">{v.viewed_at}</td>
                                        <td className="px-3 py-3.5 align-middle font-semibold text-zinc-900">{v.user}</td>
                                        <td className="px-3 py-3.5 align-middle text-[13px] text-zinc-600">{v.firm}</td>
                                        <td className="px-3 py-3.5 align-middle text-[13px] text-zinc-600">{v.reference}</td>
                                        <td className="px-3 py-3.5 align-middle text-[13px] text-zinc-600">{v.client ?? '—'}</td>
                                        <td className="px-3 py-3.5 align-middle text-[13px] text-zinc-900">{v.document}</td>
                                        <td className="px-3 py-3.5 align-middle text-[13px] text-zinc-500">{v.ip_address ?? '—'}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                {views.links.length > 3 && (
                    <div className="flex flex-wrap gap-1.5 border-t border-zinc-100 pt-4">
                        {views.links.map((l, i) => (
                            <button
                                key={i}
                                disabled={!l.url}
                                onClick={() => l.url && router.get(l.url, {}, { preserveState: true })}
                                className={`rounded-xl border px-3 py-1 text-xs font-semibold shadow-2xs ${l.active ? 'border-zinc-950 bg-zinc-950 text-white' : 'border-zinc-200/80 bg-white text-zinc-600 disabled:opacity-40'}`}
                                dangerouslySetInnerHTML={{ __html: l.label }}
                            />
                        ))}
                    </div>
                )}
            </AdminSurface>
        </AdminLayout>
    );
}

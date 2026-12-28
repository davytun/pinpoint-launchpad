import { Head, router } from '@inertiajs/react';
import { Download } from 'lucide-react';
import { type FormEvent, useState } from 'react';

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

const field = 'h-9 rounded-lg border border-zinc-200 bg-white px-3 text-xs text-zinc-900';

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

            <div className="flex h-full max-h-full min-w-0 flex-1 flex-col overflow-hidden rounded-2xl border border-zinc-200/80 bg-white shadow-[0_1px_3px_rgba(0,0,0,0.03)] lg:rounded-[22px]">
                <div className="flex shrink-0 flex-col justify-between gap-4 border-b border-zinc-100 px-6 py-4 sm:flex-row sm:items-center">
                    <div>
                        <h1 className="text-[16.5px] font-bold tracking-tight text-zinc-950">Document view log</h1>
                        <p className="mt-0.5 text-[12px] text-zinc-500">
                            {views.total.toLocaleString()} recorded views of client documents by partner firms
                        </p>
                    </div>
                    <a
                        href={exportUrl}
                        className="flex items-center justify-center gap-2 rounded-xl bg-zinc-900 px-4 py-2 text-xs font-semibold text-white shadow-2xs transition-colors hover:bg-zinc-800"
                    >
                        <Download className="size-4" />
                        <span>Export CSV</span>
                    </a>
                </div>

                <form onSubmit={apply} className="flex shrink-0 flex-wrap items-end gap-3 border-b border-zinc-100 px-6 py-3">
                    <select aria-label="Firm" value={values.firm} onChange={(e) => setValues({ ...values, firm: e.target.value })} className={field}>
                        <option value="">All firms</option>
                        {firms.map((f) => (
                            <option key={f.id} value={f.id}>
                                {f.name}
                            </option>
                        ))}
                    </select>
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
                    <button type="submit" className="h-9 rounded-lg bg-[#3A54A5] px-4 text-xs font-bold text-white hover:bg-[#2D4182]">
                        Filter
                    </button>
                </form>

                <div className="min-h-0 flex-1 overflow-auto">
                    {views.data.length === 0 ? (
                        <div className="py-20 text-center text-sm text-zinc-500">No document views match.</div>
                    ) : (
                        <table className="w-full border-collapse text-left text-xs">
                            <thead className="sticky top-0 z-10 border-b border-zinc-200/80 bg-zinc-50/95 backdrop-blur-xs">
                                <tr>
                                    {['When', 'User', 'Firm', 'Work Order', 'Client', 'Document', 'IP'].map((h) => (
                                        <th key={h} className="px-6 py-3 text-[11px] font-bold tracking-wider text-zinc-400 uppercase">
                                            {h}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-zinc-100">
                                {views.data.map((v) => (
                                    <tr key={v.id} className="hover:bg-[#F9F9FB]">
                                        <td className="px-6 py-3 whitespace-nowrap text-zinc-600">{v.viewed_at}</td>
                                        <td className="px-6 py-3 font-semibold text-zinc-900">{v.user}</td>
                                        <td className="px-6 py-3 text-zinc-600">{v.firm}</td>
                                        <td className="px-6 py-3 text-zinc-600">{v.reference}</td>
                                        <td className="px-6 py-3 text-zinc-600">{v.client ?? '—'}</td>
                                        <td className="px-6 py-3 text-zinc-900">{v.document}</td>
                                        <td className="px-6 py-3 text-zinc-500">{v.ip_address ?? '—'}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    )}
                </div>

                {views.links.length > 3 && (
                    <div className="flex shrink-0 flex-wrap gap-1 border-t border-zinc-100 px-6 py-3">
                        {views.links.map((l, i) => (
                            <button
                                key={i}
                                disabled={!l.url}
                                onClick={() => l.url && router.get(l.url, {}, { preserveState: true })}
                                className={`rounded-lg px-3 py-1 text-xs font-semibold ${l.active ? 'bg-zinc-900 text-white' : 'bg-zinc-100 text-zinc-600 disabled:opacity-40'}`}
                                dangerouslySetInnerHTML={{ __html: l.label }}
                            />
                        ))}
                    </div>
                )}
            </div>
        </AdminLayout>
    );
}

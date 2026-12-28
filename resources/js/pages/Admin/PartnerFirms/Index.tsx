import { Head, Link, usePage } from '@inertiajs/react';
import { Plus } from 'lucide-react';

import AdminLayout from '@/layouts/admin-layout';
import { cn } from '@/lib/utils';

interface Firm {
    id: string;
    name: string;
    contact_email: string;
    status: 'active' | 'suspended';
    is_related_party: boolean;
    active_users_count: number;
    created_at: string;
}

export default function PartnerFirmsIndex({ firms }: { firms: Firm[] }) {
    const { flash } = usePage<{ flash: { success?: string; error?: string } }>().props;

    return (
        <AdminLayout>
            <Head title="Partner firms — Admin" />

            <div className="flex h-full max-h-full min-w-0 flex-1 flex-col overflow-hidden rounded-2xl border border-zinc-200/80 bg-white shadow-[0_1px_3px_rgba(0,0,0,0.03)] lg:rounded-[22px]">
                <div className="flex shrink-0 flex-col justify-between gap-4 border-b border-zinc-100 px-6 py-4 sm:flex-row sm:items-center">
                    <div>
                        <h1 className="text-[16.5px] font-bold tracking-tight text-zinc-950">Partner firms</h1>
                        <p className="mt-0.5 text-[12px] text-zinc-500">
                            {firms.length} firm{firms.length !== 1 ? 's' : ''} that review the legal parts of each assessment
                        </p>
                    </div>
                    <Link
                        href={route('admin.partner-firms.create')}
                        className="flex items-center justify-center gap-2 rounded-xl bg-zinc-900 px-4 py-2 text-xs font-semibold text-white shadow-2xs transition-colors hover:bg-zinc-800"
                    >
                        <Plus className="size-4" />
                        <span>Add firm</span>
                    </Link>
                </div>

                {(flash?.success || flash?.error) && (
                    <div className="border-b border-zinc-100 px-6 py-3 text-right">
                        <span
                            className={cn(
                                'inline-flex items-center rounded-full px-3 py-1 text-[11px] font-semibold',
                                flash.success ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700',
                            )}
                        >
                            {flash.success ?? flash.error}
                        </span>
                    </div>
                )}

                <div className="min-h-0 flex-1 overflow-auto">
                    {firms.length === 0 ? (
                        <div className="flex flex-col items-center justify-center py-20 text-center">
                            <h3 className="text-sm font-bold text-zinc-900">No partner firms yet</h3>
                            <p className="mt-1 max-w-xs text-xs text-zinc-500">
                                Add a firm and its first admin. They get an email to choose a password.
                            </p>
                        </div>
                    ) : (
                        <table className="w-full border-collapse text-left text-xs">
                            <thead className="sticky top-0 z-10 border-b border-zinc-200/80 bg-zinc-50/95 backdrop-blur-xs">
                                <tr>
                                    {['Firm', 'Contact', 'Users', 'Status', 'Added'].map((h) => (
                                        <th key={h} className="px-6 py-3 text-[11px] font-bold tracking-wider text-zinc-400 uppercase">
                                            {h}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-zinc-100">
                                {firms.map((f) => (
                                    <tr key={f.id} className="transition-colors hover:bg-[#F9F9FB]">
                                        <td className="px-6 py-4">
                                            <Link
                                                href={route('admin.partner-firms.show', { partnerFirm: f.id })}
                                                className="text-[13px] font-semibold text-zinc-950 hover:text-[#3A54A5]"
                                            >
                                                {f.name}
                                            </Link>
                                            {f.is_related_party && (
                                                <span className="ml-2 rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-700">
                                                    Related party
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-6 py-4 text-[12.5px] font-medium text-zinc-600">{f.contact_email}</td>
                                        <td className="px-6 py-4 text-[12.5px] font-medium text-zinc-600">{f.active_users_count}</td>
                                        <td className="px-6 py-4">
                                            <span
                                                className={cn(
                                                    'inline-block rounded-full px-2.5 py-0.5 text-[11px] font-bold',
                                                    f.status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700',
                                                )}
                                            >
                                                {f.status === 'active' ? 'Active' : 'Suspended'}
                                            </span>
                                        </td>
                                        <td className="px-6 py-4 text-[12.5px] text-zinc-500">{f.created_at}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    )}
                </div>
            </div>
        </AdminLayout>
    );
}

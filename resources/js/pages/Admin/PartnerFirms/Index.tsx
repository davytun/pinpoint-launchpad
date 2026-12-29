import { Head, Link, usePage } from '@inertiajs/react';
import { Plus } from 'lucide-react';

import { AdminBadge, AdminEmpty, AdminNotice, AdminSurface, adminTableHead } from '@/components/admin/ui';
import AdminLayout from '@/layouts/admin-layout';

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

            <AdminSurface
                title="Partner firms"
                subtitle={`${firms.length} ${firms.length === 1 ? 'firm that reviews' : 'firms that review'} the legal parts of each assessment`}
                actions={
                    <Link
                        href={route('admin.partner-firms.create')}
                        className="inline-flex items-center gap-1.5 rounded-xl bg-zinc-950 px-3.5 py-1.5 text-xs font-semibold text-white shadow-2xs transition-all hover:bg-zinc-800"
                    >
                        <Plus className="size-3.5" />
                        <span>Add firm</span>
                    </Link>
                }
            >
                {(flash?.success || flash?.error) && <AdminNotice tone={flash.success ? 'success' : 'error'}>{flash.success ?? flash.error}</AdminNotice>}

                {firms.length === 0 ? (
                    <AdminEmpty>No partner firms yet. Add a firm and its first admin; they get an email to choose a password.</AdminEmpty>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[720px] border-collapse text-left">
                            <thead>
                                <tr className="border-b border-zinc-200">
                                    {['Firm', 'Contact', 'Users', 'Status', 'Added'].map((h) => (
                                        <th key={h} className={adminTableHead}>
                                            {h}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                {firms.map((f) => (
                                    <tr key={f.id} className="border-b border-zinc-100 hover:bg-zinc-50/60">
                                        <td className="px-3 py-3.5 align-middle">
                                            <Link href={route('admin.partner-firms.show', { partnerFirm: f.id })} className="text-[14px] font-semibold text-zinc-950 hover:text-[#3A54A5]">
                                                {f.name}
                                            </Link>
                                            {f.is_related_party && <span className="ml-2 align-middle"><AdminBadge tone="amber">Related party</AdminBadge></span>}
                                        </td>
                                        <td className="px-3 py-3.5 align-middle text-[13px] text-zinc-600">{f.contact_email}</td>
                                        <td className="px-3 py-3.5 align-middle text-[13px] tabular-nums text-zinc-600">{f.active_users_count}</td>
                                        <td className="px-3 py-3.5 align-middle">
                                            <AdminBadge tone={f.status === 'active' ? 'green' : 'red'}>{f.status === 'active' ? 'Active' : 'Suspended'}</AdminBadge>
                                        </td>
                                        <td className="px-3 py-3.5 align-middle text-[12px] text-zinc-500">{f.created_at}</td>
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

import { Head, Link, useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { type FormEvent } from 'react';

import { AdminSurface } from '@/components/admin/ui';
import { PartnerField, RelatedPartyFields, partnerFieldInput } from '@/components/admin/partner-firm-fields';
import AdminLayout from '@/layouts/admin-layout';
import { cn } from '@/lib/utils';

export default function PartnerFirmsCreate() {
    const { data, setData, post, processing, errors } = useForm({
        name: '',
        contact_email: '',
        is_related_party: false as boolean,
        related_party_note: '',
        admin_name: '',
        admin_email: '',
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        post(route('admin.partner-firms.store'));
    }

    const cls = (error?: string) => cn(partnerFieldInput, error ? 'border-rose-300' : 'border-zinc-200');

    return (
        <AdminLayout>
            <Head title="Add partner firm — Admin" />

            <AdminSurface
                title="Add partner firm"
                subtitle="Create the firm and its first admin. The admin gets an email to choose a password, then adds their own lawyers."
                back={{ href: route('admin.partner-firms.index'), label: 'Back to partner firms' }}
            >
                <form
                    onSubmit={submit}
                    autoComplete="off"
                    className="space-y-6 rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-2xs"
                >
                    <div className="grid gap-5 sm:grid-cols-2">
                        <PartnerField id="firm_name" label="Firm name" error={errors.name}>
                            <input
                                id="firm_name"
                                className={cls(errors.name)}
                                value={data.name}
                                maxLength={150}
                                required
                                onChange={(e) => setData('name', e.target.value)}
                            />
                        </PartnerField>
                        <PartnerField id="firm_contact" label="Firm contact email" error={errors.contact_email}>
                            <input
                                id="firm_contact"
                                type="email"
                                className={cls(errors.contact_email)}
                                value={data.contact_email}
                                required
                                onChange={(e) => setData('contact_email', e.target.value)}
                            />
                        </PartnerField>
                    </div>

                    <RelatedPartyFields
                        isRelated={data.is_related_party}
                        note={data.related_party_note}
                        noteError={errors.related_party_note}
                        onToggle={(v) => setData('is_related_party', v)}
                        onNote={(v) => setData('related_party_note', v)}
                    />

                    <div className="border-t border-zinc-100 pt-6">
                        <h2 className="text-xs font-bold tracking-wider text-zinc-950 uppercase">First firm admin</h2>
                        <div className="mt-4 grid gap-5 sm:grid-cols-2">
                            <PartnerField id="admin_name" label="Full name" error={errors.admin_name}>
                                <input
                                    id="admin_name"
                                    className={cls(errors.admin_name)}
                                    value={data.admin_name}
                                    maxLength={100}
                                    required
                                    onChange={(e) => setData('admin_name', e.target.value)}
                                />
                            </PartnerField>
                            <PartnerField id="admin_email" label="Work email" error={errors.admin_email}>
                                <input
                                    id="admin_email"
                                    type="email"
                                    className={cls(errors.admin_email)}
                                    value={data.admin_email}
                                    required
                                    onChange={(e) => setData('admin_email', e.target.value)}
                                />
                            </PartnerField>
                        </div>
                    </div>

                    <div className="flex flex-col-reverse gap-3 border-t border-zinc-100 pt-5 sm:flex-row sm:justify-end">
                        <Link
                            href={route('admin.partner-firms.index')}
                            className="inline-flex h-11 items-center justify-center rounded-xl border border-zinc-200 bg-white px-6 text-[13px] font-semibold text-zinc-700 transition-colors hover:bg-zinc-50"
                        >
                            Cancel
                        </Link>
                        <button
                            type="submit"
                            disabled={processing}
                            className="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-[#3A54A5] px-6 text-[13px] font-bold text-white shadow-md shadow-[#3A54A5]/20 transition-colors hover:bg-[#2D4182] disabled:opacity-60"
                        >
                            {processing && <LoaderCircle className="size-4 animate-spin" />}
                            {processing ? 'Creating…' : 'Create firm and send invite'}
                        </button>
                    </div>
                </form>
            </AdminSurface>
        </AdminLayout>
    );
}

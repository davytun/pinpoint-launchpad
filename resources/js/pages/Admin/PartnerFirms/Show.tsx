import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { ArrowLeft, KeyRound, LoaderCircle, Mail, Pencil, Trash2 } from 'lucide-react';
import { type FormEvent, useState } from 'react';

import { PartnerField, RelatedPartyFields, partnerFieldInput } from '@/components/admin/partner-firm-fields';
import { Button } from '@/components/ui/button';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import AdminLayout from '@/layouts/admin-layout';
import { cn } from '@/lib/utils';

interface Firm {
    id: string;
    name: string;
    contact_email: string;
    status: 'active' | 'suspended';
    is_related_party: boolean;
    related_party_note: string | null;
    created_at: string;
}

interface Member {
    id: string;
    name: string;
    email: string;
    role: 'firm_admin' | 'lawyer';
    is_supervising_lawyer: boolean;
    status: 'active' | 'invited' | 'removed';
    two_factor_enabled: boolean;
    last_login_at: string | null;
}

type Pending = { kind: 'resend' | 'remove' | 'reset2fa' | 'suspend' | 'reactivate'; member?: Member };

const panel = 'rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] sm:p-6';
const roleLabel = { firm_admin: 'Firm admin', lawyer: 'Lawyer' } as const;
const statusStyle = {
    active: 'bg-emerald-50 text-emerald-700',
    invited: 'bg-amber-50 text-amber-700',
    removed: 'bg-zinc-100 text-zinc-500',
} as const;

export default function PartnerFirmShow({ firm, users }: { firm: Firm; users: Member[] }) {
    const { flash } = usePage<{ flash: { success?: string; error?: string; info?: string } }>().props;
    const [pending, setPending] = useState<Pending | null>(null);
    const [editing, setEditing] = useState<Member | null>(null);
    const [busy, setBusy] = useState(false);

    const details = useForm({
        name: firm.name,
        contact_email: firm.contact_email,
        is_related_party: firm.is_related_party,
        related_party_note: firm.related_party_note ?? '',
    });
    const newUser = useForm({ name: '', email: '', role: 'lawyer' as string, is_supervising_lawyer: false as boolean });
    const editUser = useForm({ name: '', email: '', role: 'lawyer' as string, is_supervising_lawyer: false as boolean });

    const cls = (error?: string) => cn(partnerFieldInput, error ? 'border-rose-300' : 'border-zinc-200');
    const userRoute = (name: string, member: Member) => route(`admin.partner-firms.${name}`, { partnerFirm: firm.id, partnerUser: member.id });

    function openEdit(member: Member) {
        editUser.setData({ name: member.name, email: member.email, role: member.role, is_supervising_lawyer: member.is_supervising_lawyer });
        editUser.clearErrors();
        setEditing(member);
    }

    function saveDetails(e: FormEvent) {
        e.preventDefault();
        details.patch(route('admin.partner-firms.update', { partnerFirm: firm.id }), { preserveScroll: true });
    }

    function addUser(e: FormEvent) {
        e.preventDefault();
        newUser.post(route('admin.partner-firms.users.store', { partnerFirm: firm.id }), {
            preserveScroll: true,
            onSuccess: () => newUser.reset(),
        });
    }

    function saveEdit(e: FormEvent) {
        e.preventDefault();
        if (!editing) return;
        editUser.patch(userRoute('users.update', editing), { preserveScroll: true, onSuccess: () => setEditing(null) });
    }

    function runPending() {
        if (!pending) return;
        const options = {
            preserveScroll: true,
            onStart: () => setBusy(true),
            onFinish: () => {
                setBusy(false);
                setPending(null);
            },
        };
        const { kind, member } = pending;
        if (kind === 'suspend') router.post(route('admin.partner-firms.suspend', { partnerFirm: firm.id }), {}, options);
        else if (kind === 'reactivate') router.post(route('admin.partner-firms.reactivate', { partnerFirm: firm.id }), {}, options);
        else if (member && kind === 'resend') router.post(userRoute('users.resend-invite', member), {}, options);
        else if (member && kind === 'remove') router.delete(userRoute('users.destroy', member), options);
        else if (member && kind === 'reset2fa') router.delete(userRoute('users.two-factor.destroy', member), options);
    }

    const confirmCopy: Record<Pending['kind'], { title: string; body: string; action: string }> = {
        resend: { title: 'Resend invitation?', body: 'A new set-password link is emailed. Earlier links stop working.', action: 'Resend' },
        remove: { title: 'Remove this user?', body: 'They can no longer sign in. Their past activity stays on record.', action: 'Remove' },
        reset2fa: { title: 'Reset two-factor?', body: 'They will set up a new authenticator at their next sign-in.', action: 'Reset' },
        suspend: {
            title: 'Suspend this firm?',
            body: 'Every user is signed out on their next request and cannot sign in until you reactivate the firm.',
            action: 'Suspend',
        },
        reactivate: { title: 'Reactivate this firm?', body: 'Its users can sign in again.', action: 'Reactivate' },
    };

    return (
        <AdminLayout>
            <Head title={`${firm.name} — Partner firms`} />

            <div className="mx-auto w-full max-w-5xl space-y-6 px-4 py-6 sm:px-6 lg:py-8">
                <Link
                    href={route('admin.partner-firms.index')}
                    className="inline-flex items-center gap-2 text-sm font-semibold text-zinc-600 transition-colors hover:text-zinc-950"
                >
                    <ArrowLeft className="size-4" /> Back to partner firms
                </Link>

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <div className="flex items-center gap-3">
                            <h1 className="text-2xl font-extrabold tracking-tight text-zinc-950">{firm.name}</h1>
                            <span
                                className={cn(
                                    'rounded-full px-2.5 py-0.5 text-[11px] font-bold',
                                    firm.status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700',
                                )}
                            >
                                {firm.status === 'active' ? 'Active' : 'Suspended'}
                            </span>
                        </div>
                        <p className="mt-1 text-sm text-zinc-500">Added {firm.created_at}</p>
                    </div>
                    <Link
                        href={route('admin.partner-work-orders.create', { firm: firm.id })}
                        className="inline-flex h-9 items-center rounded-md border border-zinc-200 bg-white px-4 text-sm font-medium text-zinc-900 hover:bg-zinc-50"
                    >
                        Issue Work Order
                    </Link>
                    <Button
                        variant={firm.status === 'active' ? 'outline' : 'default'}
                        onClick={() => setPending({ kind: firm.status === 'active' ? 'suspend' : 'reactivate' })}
                    >
                        {firm.status === 'active' ? 'Suspend firm' : 'Reactivate firm'}
                    </Button>
                </div>

                {(flash?.success || flash?.error || flash?.info) && (
                    <p
                        role="status"
                        className={cn(
                            'rounded-xl px-4 py-2.5 text-sm font-semibold',
                            flash.error ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700',
                        )}
                    >
                        {flash.success ?? flash.error ?? flash.info}
                    </p>
                )}

                <form onSubmit={saveDetails} className={cn(panel, 'space-y-5')}>
                    <h2 className="text-sm font-bold text-zinc-950">Firm details</h2>
                    <div className="grid gap-5 sm:grid-cols-2">
                        <PartnerField id="d_name" label="Firm name" error={details.errors.name}>
                            <input
                                id="d_name"
                                className={cls(details.errors.name)}
                                value={details.data.name}
                                onChange={(e) => details.setData('name', e.target.value)}
                                required
                            />
                        </PartnerField>
                        <PartnerField id="d_email" label="Contact email" error={details.errors.contact_email}>
                            <input
                                id="d_email"
                                type="email"
                                className={cls(details.errors.contact_email)}
                                value={details.data.contact_email}
                                onChange={(e) => details.setData('contact_email', e.target.value)}
                                required
                            />
                        </PartnerField>
                    </div>
                    <RelatedPartyFields
                        isRelated={details.data.is_related_party}
                        note={details.data.related_party_note}
                        noteError={details.errors.related_party_note}
                        onToggle={(v) => details.setData('is_related_party', v)}
                        onNote={(v) => details.setData('related_party_note', v)}
                    />
                    <div className="flex justify-end">
                        <Button type="submit" disabled={details.processing || !details.isDirty}>
                            {details.processing && <LoaderCircle data-icon="inline-start" className="animate-spin" />}
                            Save details
                        </Button>
                    </div>
                </form>

                <section className={panel}>
                    <h2 className="text-sm font-bold text-zinc-950">Users</h2>
                    <div className="mt-4 overflow-x-auto">
                        <table className="w-full border-collapse text-left text-xs">
                            <thead className="border-b border-zinc-200/80">
                                <tr>
                                    {['Name', 'Role', 'Status', '2FA', 'Last sign-in', ''].map((h) => (
                                        <th key={h} className="px-3 py-2.5 text-[11px] font-bold tracking-wider text-zinc-400 uppercase">
                                            {h}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-zinc-100">
                                {users.map((u) => (
                                    <tr key={u.id} className={cn(u.status === 'removed' && 'opacity-60')}>
                                        <td className="px-3 py-3">
                                            <p className="text-[13px] font-semibold text-zinc-950">{u.name}</p>
                                            <p className="text-[12px] text-zinc-500">{u.email}</p>
                                        </td>
                                        <td className="px-3 py-3 text-[12.5px] text-zinc-700">
                                            {roleLabel[u.role]}
                                            {u.is_supervising_lawyer && (
                                                <span className="ml-1.5 text-[11px] font-semibold text-[#3A54A5]">· Supervising</span>
                                            )}
                                        </td>
                                        <td className="px-3 py-3">
                                            <span
                                                className={cn(
                                                    'inline-block rounded-full px-2.5 py-0.5 text-[11px] font-bold capitalize',
                                                    statusStyle[u.status],
                                                )}
                                            >
                                                {u.status}
                                            </span>
                                        </td>
                                        <td className="px-3 py-3 text-[12.5px] text-zinc-600">{u.two_factor_enabled ? 'On' : 'Off'}</td>
                                        <td className="px-3 py-3 text-[12.5px] text-zinc-600">{u.last_login_at ?? 'Never'}</td>
                                        <td className="px-3 py-3">
                                            {u.status !== 'removed' && (
                                                <div className="flex justify-end gap-1 text-zinc-400">
                                                    <button
                                                        title="Edit"
                                                        aria-label={`Edit ${u.name}`}
                                                        onClick={() => openEdit(u)}
                                                        className="inline-flex size-7 items-center justify-center rounded-lg hover:bg-zinc-100 hover:text-zinc-800"
                                                    >
                                                        <Pencil className="size-4" />
                                                    </button>
                                                    {u.status === 'invited' && (
                                                        <button
                                                            title="Resend invite"
                                                            aria-label={`Resend invite to ${u.name}`}
                                                            onClick={() => setPending({ kind: 'resend', member: u })}
                                                            className="inline-flex size-7 items-center justify-center rounded-lg hover:bg-zinc-100 hover:text-zinc-800"
                                                        >
                                                            <Mail className="size-4" />
                                                        </button>
                                                    )}
                                                    {u.two_factor_enabled && (
                                                        <button
                                                            title="Reset two-factor"
                                                            aria-label={`Reset two-factor for ${u.name}`}
                                                            onClick={() => setPending({ kind: 'reset2fa', member: u })}
                                                            className="inline-flex size-7 items-center justify-center rounded-lg hover:bg-zinc-100 hover:text-zinc-800"
                                                        >
                                                            <KeyRound className="size-4" />
                                                        </button>
                                                    )}
                                                    <button
                                                        title="Remove"
                                                        aria-label={`Remove ${u.name}`}
                                                        onClick={() => setPending({ kind: 'remove', member: u })}
                                                        className="inline-flex size-7 items-center justify-center rounded-lg hover:bg-rose-50 hover:text-rose-600"
                                                    >
                                                        <Trash2 className="size-4" />
                                                    </button>
                                                </div>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    <form onSubmit={addUser} autoComplete="off" className="mt-6 space-y-4 border-t border-zinc-100 pt-5">
                        <h3 className="text-[13px] font-bold text-zinc-950">Add a user</h3>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <PartnerField id="n_name" label="Full name" error={newUser.errors.name}>
                                <input
                                    id="n_name"
                                    className={cls(newUser.errors.name)}
                                    value={newUser.data.name}
                                    onChange={(e) => newUser.setData('name', e.target.value)}
                                    required
                                />
                            </PartnerField>
                            <PartnerField id="n_email" label="Work email" error={newUser.errors.email}>
                                <input
                                    id="n_email"
                                    type="email"
                                    className={cls(newUser.errors.email)}
                                    value={newUser.data.email}
                                    onChange={(e) => newUser.setData('email', e.target.value)}
                                    required
                                />
                            </PartnerField>
                        </div>
                        <div className="flex flex-wrap items-center gap-x-6 gap-y-3">
                            <select
                                aria-label="Role"
                                value={newUser.data.role}
                                onChange={(e) => newUser.setData('role', e.target.value)}
                                className="h-10 rounded-xl border border-zinc-200 bg-white px-3 text-sm text-zinc-900"
                            >
                                <option value="lawyer">Lawyer</option>
                                <option value="firm_admin">Firm admin</option>
                            </select>
                            <label className="flex items-center gap-2 text-sm text-zinc-700">
                                <input
                                    type="checkbox"
                                    checked={newUser.data.is_supervising_lawyer}
                                    onChange={(e) => newUser.setData('is_supervising_lawyer', e.target.checked)}
                                    className="size-4 accent-[#3A54A5]"
                                />
                                Supervising lawyer (can sign off findings)
                            </label>
                            <Button type="submit" disabled={newUser.processing} className="ml-auto">
                                {newUser.processing && <LoaderCircle data-icon="inline-start" className="animate-spin" />}
                                Add and send invite
                            </Button>
                        </div>
                    </form>
                </section>
            </div>

            <Dialog open={editing !== null} onOpenChange={(open) => !open && setEditing(null)}>
                <DialogContent>
                    <form onSubmit={saveEdit} className="space-y-4">
                        <DialogHeader>
                            <DialogTitle>Edit user</DialogTitle>
                            <DialogDescription>Changing the email does not resend an invitation.</DialogDescription>
                        </DialogHeader>
                        <PartnerField id="e_name" label="Full name" error={editUser.errors.name}>
                            <input
                                id="e_name"
                                className={cls(editUser.errors.name)}
                                value={editUser.data.name}
                                onChange={(e) => editUser.setData('name', e.target.value)}
                                required
                            />
                        </PartnerField>
                        <PartnerField id="e_email" label="Work email" error={editUser.errors.email}>
                            <input
                                id="e_email"
                                type="email"
                                className={cls(editUser.errors.email)}
                                value={editUser.data.email}
                                onChange={(e) => editUser.setData('email', e.target.value)}
                                required
                            />
                        </PartnerField>
                        <div className="flex flex-wrap items-center gap-x-6 gap-y-3">
                            <select
                                aria-label="Role"
                                value={editUser.data.role}
                                onChange={(e) => editUser.setData('role', e.target.value)}
                                className="h-10 rounded-xl border border-zinc-200 bg-white px-3 text-sm text-zinc-900"
                            >
                                <option value="lawyer">Lawyer</option>
                                <option value="firm_admin">Firm admin</option>
                            </select>
                            <label className="flex items-center gap-2 text-sm text-zinc-700">
                                <input
                                    type="checkbox"
                                    checked={editUser.data.is_supervising_lawyer}
                                    onChange={(e) => editUser.setData('is_supervising_lawyer', e.target.checked)}
                                    className="size-4 accent-[#3A54A5]"
                                />
                                Supervising lawyer
                            </label>
                        </div>
                        <DialogFooter>
                            <DialogClose asChild>
                                <Button type="button" variant="outline">
                                    Cancel
                                </Button>
                            </DialogClose>
                            <Button type="submit" disabled={editUser.processing}>
                                {editUser.processing && <LoaderCircle data-icon="inline-start" className="animate-spin" />}
                                Save
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog open={pending !== null} onOpenChange={(open) => !open && setPending(null)}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{pending ? confirmCopy[pending.kind].title : ''}</DialogTitle>
                        <DialogDescription>{pending ? confirmCopy[pending.kind].body : ''}</DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <DialogClose asChild>
                            <Button variant="outline">Cancel</Button>
                        </DialogClose>
                        <Button
                            onClick={runPending}
                            disabled={busy}
                            variant={pending?.kind === 'remove' || pending?.kind === 'suspend' ? 'destructive' : 'default'}
                        >
                            {busy && <LoaderCircle data-icon="inline-start" className="animate-spin" />}
                            {pending ? confirmCopy[pending.kind].action : ''}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </AdminLayout>
    );
}

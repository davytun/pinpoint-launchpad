import { Button } from '@/components/ui/button';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import PartnerLayout from '@/layouts/partner-layout';
import { cn } from '@/lib/utils';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { KeyRound, LoaderCircle, Mail, Pencil, Trash2 } from 'lucide-react';
import { type FormEvent, type ReactNode, useState } from 'react';

interface Member {
    id: string;
    name: string;
    email: string;
    role: 'firm_admin' | 'lawyer';
    is_supervising_lawyer: boolean;
    status: 'active' | 'invited' | 'removed';
    two_factor_enabled: boolean;
    last_login_at: string | null;
    is_self: boolean;
    manageable: boolean;
}

type Pending = { kind: 'resend' | 'remove' | 'reset2fa'; member: Member };

const input =
    'h-11 w-full rounded-xl border border-zinc-200 bg-white px-3.5 text-sm text-zinc-950 shadow-xs placeholder:text-zinc-400 focus:border-[#3A54A5] focus:ring-4 focus:ring-[#3A54A5]/10 focus:outline-none';
const statusStyle = {
    active: 'bg-emerald-50 text-emerald-700',
    invited: 'bg-amber-50 text-amber-700',
    removed: 'bg-zinc-100 text-zinc-500',
} as const;

const confirmCopy: Record<Pending['kind'], { title: string; body: string; action: string }> = {
    resend: { title: 'Resend invitation?', body: 'A new set-password link is emailed. Earlier links stop working.', action: 'Resend' },
    remove: { title: 'Remove this lawyer?', body: 'They can no longer sign in. Their past activity stays on record.', action: 'Remove' },
    reset2fa: { title: 'Reset two-factor?', body: 'They will set up a new authenticator at their next sign-in.', action: 'Reset' },
};

function Field({ id, label, error, children }: { id: string; label: string; error?: string; children: ReactNode }) {
    return (
        <div>
            <label htmlFor={id} className="mb-1.5 block text-[12px] font-bold tracking-wide text-zinc-600 uppercase">
                {label}
            </label>
            {children}
            {error && (
                <p role="alert" className="mt-1.5 text-xs font-semibold text-rose-600">
                    {error}
                </p>
            )}
        </div>
    );
}

export default function PartnerTeamIndex({ members }: { members: Member[] }) {
    const { flash } = usePage<{ flash: { success?: string; error?: string; info?: string } }>().props;
    const [pending, setPending] = useState<Pending | null>(null);
    const [editing, setEditing] = useState<Member | null>(null);
    const [busy, setBusy] = useState(false);

    const add = useForm({ name: '', email: '', is_supervising_lawyer: false as boolean });
    const edit = useForm({ name: '', email: '', is_supervising_lawyer: false as boolean });

    function submitAdd(e: FormEvent) {
        e.preventDefault();
        add.post(route('partner.team.store'), { preserveScroll: true, onSuccess: () => add.reset() });
    }

    function openEdit(m: Member) {
        edit.setData({ name: m.name, email: m.email, is_supervising_lawyer: m.is_supervising_lawyer });
        edit.clearErrors();
        setEditing(m);
    }

    function submitEdit(e: FormEvent) {
        e.preventDefault();
        if (!editing) return;
        edit.patch(route('partner.team.update', { member: editing.id }), { preserveScroll: true, onSuccess: () => setEditing(null) });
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
        const params = { member: pending.member.id };
        if (pending.kind === 'resend') router.post(route('partner.team.resend-invite', params), {}, options);
        else if (pending.kind === 'remove') router.delete(route('partner.team.destroy', params), options);
        else router.delete(route('partner.team.two-factor.destroy', params), options);
    }

    const iconButton =
        'inline-flex size-8 items-center justify-center rounded-lg text-zinc-400 transition-colors hover:bg-zinc-100 hover:text-zinc-800';

    return (
        <PartnerLayout>
            <Head title="Team — Pinpoint partners" />
            <h1 className="text-2xl font-black tracking-tight">Team</h1>
            <p className="mt-2 text-sm leading-6 text-zinc-600">
                Add the lawyers in your firm who will review client matters. Each person gets their own login and must set up two-factor sign-in.
            </p>

            {(flash?.success || flash?.error || flash?.info) && (
                <p
                    role="status"
                    className={cn(
                        'mt-4 rounded-xl px-4 py-2.5 text-sm font-semibold',
                        flash.error ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700',
                    )}
                >
                    {flash.success ?? flash.error ?? flash.info}
                </p>
            )}

            <section className="mt-6 rounded-2xl border border-white/80 bg-white p-5 shadow-[0_20px_55px_rgba(33,56,120,0.10)] sm:p-6">
                <div className="overflow-x-auto">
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
                            {members.map((m) => (
                                <tr key={m.id} className={cn(m.status === 'removed' && 'opacity-60')}>
                                    <td className="px-3 py-3">
                                        <p className="text-[13px] font-semibold text-zinc-950">
                                            {m.name}
                                            {m.is_self && (
                                                <span className="ml-2 rounded-full bg-zinc-100 px-2 py-0.5 text-[10px] font-bold text-zinc-500">
                                                    you
                                                </span>
                                            )}
                                        </p>
                                        <p className="text-[12px] text-zinc-500">{m.email}</p>
                                    </td>
                                    <td className="px-3 py-3 text-[12.5px] text-zinc-700">
                                        {m.role === 'firm_admin' ? 'Firm admin' : 'Lawyer'}
                                        {m.is_supervising_lawyer && (
                                            <span className="ml-1.5 text-[11px] font-semibold text-[#3A54A5]">· Supervising</span>
                                        )}
                                    </td>
                                    <td className="px-3 py-3">
                                        <span
                                            className={cn(
                                                'inline-block rounded-full px-2.5 py-0.5 text-[11px] font-bold capitalize',
                                                statusStyle[m.status],
                                            )}
                                        >
                                            {m.status}
                                        </span>
                                    </td>
                                    <td className="px-3 py-3 text-[12.5px] text-zinc-600">{m.two_factor_enabled ? 'On' : 'Off'}</td>
                                    <td className="px-3 py-3 text-[12.5px] text-zinc-600">{m.last_login_at ?? 'Never'}</td>
                                    <td className="px-3 py-3">
                                        {m.manageable && (
                                            <div className="flex justify-end gap-1">
                                                <button title="Edit" aria-label={`Edit ${m.name}`} onClick={() => openEdit(m)} className={iconButton}>
                                                    <Pencil className="size-4" />
                                                </button>
                                                {m.status === 'invited' && (
                                                    <button
                                                        title="Resend invite"
                                                        aria-label={`Resend invite to ${m.name}`}
                                                        onClick={() => setPending({ kind: 'resend', member: m })}
                                                        className={iconButton}
                                                    >
                                                        <Mail className="size-4" />
                                                    </button>
                                                )}
                                                {m.two_factor_enabled && (
                                                    <button
                                                        title="Reset two-factor"
                                                        aria-label={`Reset two-factor for ${m.name}`}
                                                        onClick={() => setPending({ kind: 'reset2fa', member: m })}
                                                        className={iconButton}
                                                    >
                                                        <KeyRound className="size-4" />
                                                    </button>
                                                )}
                                                <button
                                                    title="Remove"
                                                    aria-label={`Remove ${m.name}`}
                                                    onClick={() => setPending({ kind: 'remove', member: m })}
                                                    className={cn(iconButton, 'hover:bg-rose-50 hover:text-rose-600')}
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

                <form onSubmit={submitAdd} autoComplete="off" className="mt-6 space-y-4 border-t border-zinc-100 pt-5">
                    <h2 className="text-[13px] font-bold text-zinc-950">Add a lawyer</h2>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field id="add_name" label="Full name" error={add.errors.name}>
                            <input
                                id="add_name"
                                className={input}
                                value={add.data.name}
                                onChange={(e) => add.setData('name', e.target.value)}
                                required
                            />
                        </Field>
                        <Field id="add_email" label="Work email" error={add.errors.email}>
                            <input
                                id="add_email"
                                type="email"
                                className={input}
                                value={add.data.email}
                                onChange={(e) => add.setData('email', e.target.value)}
                                required
                            />
                        </Field>
                    </div>
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <label className="flex items-center gap-2 text-sm text-zinc-700">
                            <input
                                type="checkbox"
                                checked={add.data.is_supervising_lawyer}
                                onChange={(e) => add.setData('is_supervising_lawyer', e.target.checked)}
                                className="size-4 accent-[#3A54A5]"
                            />
                            Supervising lawyer (can accept Work Orders and sign off findings)
                        </label>
                        <Button type="submit" disabled={add.processing}>
                            {add.processing && <LoaderCircle data-icon="inline-start" className="animate-spin" />}
                            Add and send invite
                        </Button>
                    </div>
                </form>
            </section>

            <Dialog open={editing !== null} onOpenChange={(open) => !open && setEditing(null)}>
                <DialogContent>
                    <form onSubmit={submitEdit} className="space-y-4">
                        <DialogHeader>
                            <DialogTitle>Edit lawyer</DialogTitle>
                            <DialogDescription>Changing the email does not resend an invitation.</DialogDescription>
                        </DialogHeader>
                        <Field id="edit_name" label="Full name" error={edit.errors.name}>
                            <input
                                id="edit_name"
                                className={input}
                                value={edit.data.name}
                                onChange={(e) => edit.setData('name', e.target.value)}
                                required
                            />
                        </Field>
                        <Field id="edit_email" label="Work email" error={edit.errors.email}>
                            <input
                                id="edit_email"
                                type="email"
                                className={input}
                                value={edit.data.email}
                                onChange={(e) => edit.setData('email', e.target.value)}
                                required
                            />
                        </Field>
                        <label className="flex items-center gap-2 text-sm text-zinc-700">
                            <input
                                type="checkbox"
                                checked={edit.data.is_supervising_lawyer}
                                onChange={(e) => edit.setData('is_supervising_lawyer', e.target.checked)}
                                className="size-4 accent-[#3A54A5]"
                            />
                            Supervising lawyer
                        </label>
                        <DialogFooter>
                            <DialogClose asChild>
                                <Button type="button" variant="outline">
                                    Cancel
                                </Button>
                            </DialogClose>
                            <Button type="submit" disabled={edit.processing}>
                                {edit.processing && <LoaderCircle data-icon="inline-start" className="animate-spin" />}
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
                        <DialogDescription>{pending ? `${pending.member.name}: ${confirmCopy[pending.kind].body}` : ''}</DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <DialogClose asChild>
                            <Button variant="outline">Cancel</Button>
                        </DialogClose>
                        <Button onClick={runPending} disabled={busy} variant={pending?.kind === 'remove' ? 'destructive' : 'default'}>
                            {busy && <LoaderCircle data-icon="inline-start" className="animate-spin" />}
                            {pending ? confirmCopy[pending.kind].action : ''}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </PartnerLayout>
    );
}

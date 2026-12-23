import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, LoaderCircle, RotateCcw, ShieldAlert, ShieldCheck } from 'lucide-react';
import { type FormEvent, useState } from 'react';

import { type Role, teamRoles } from '@/components/admin/team-roles';
import { Button } from '@/components/ui/button';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AdminLayout from '@/layouts/admin-layout';
import { cn } from '@/lib/utils';

interface PageProps {
    member: {
        id: number;
        name: string;
        email: string;
        role: Role | 'support';
        two_factor_enabled: boolean;
    };
    user_role: string;
    is_self: boolean;
}

const card = 'rounded-2xl border border-zinc-200/80 bg-white shadow-[0_1px_3px_rgba(0,0,0,0.03)]';
const inputBase =
    'h-11 w-full rounded-xl border bg-white px-3.5 text-sm text-zinc-950 shadow-xs transition placeholder:text-zinc-400 focus:border-[#3A54A5] focus:ring-4 focus:ring-[#3A54A5]/10 focus:outline-none';

export default function AdminUsersEdit({ member, is_self }: PageProps) {
    const [resetDialogOpen, setResetDialogOpen] = useState(false);
    const { data, setData, patch, processing, errors } = useForm({
        name: member.name,
        role: member.role as string,
    });
    const twoFactorReset = useForm({ two_factor: '' });

    function submit(e: FormEvent) {
        e.preventDefault();
        patch(route('admin.users.update', { user: member.id }));
    }

    function resetTwoFactor() {
        twoFactorReset.delete(route('admin.users.two-factor.destroy', { user: member.id }), {
            onSuccess: () => setResetDialogOpen(false),
        });
    }

    const currentRole = teamRoles.find((r) => r.value === data.role);
    const initials = member.name
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((w) => w[0]?.toUpperCase())
        .join('');

    return (
        <AdminLayout>
            <Head title={`Edit ${member.name} — Admin`} />

            <div className="mx-auto w-full max-w-5xl px-4 py-6 sm:px-6 lg:py-8">
                <Link
                    href={route('admin.users.index')}
                    className="inline-flex items-center gap-2 text-sm font-semibold text-zinc-600 transition-colors hover:text-zinc-950"
                >
                    <ArrowLeft className="size-4" /> Back to Team
                </Link>

                <div className="mt-5 mb-6 flex items-center gap-4">
                    <span
                        className="flex size-12 shrink-0 items-center justify-center rounded-full bg-[#3A54A5]/10 text-base font-bold text-[#3A54A5]"
                        aria-hidden="true"
                    >
                        {initials || '?'}
                    </span>
                    <div className="min-w-0">
                        <h1 className="truncate text-2xl font-extrabold tracking-tight text-zinc-950">Edit team member</h1>
                        <p className="truncate text-sm text-zinc-600">{member.email}</p>
                    </div>
                </div>

                <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_300px] lg:items-start">
                    <div className="space-y-6">
                        <form onSubmit={submit} className={cn(card, 'space-y-5 p-5 sm:p-7')}>
                            <div>
                                <label htmlFor="member_name" className="mb-1.5 block text-[12px] font-bold tracking-wide text-zinc-600 uppercase">
                                    Full name
                                </label>
                                <input
                                    id="member_name"
                                    type="text"
                                    autoComplete="off"
                                    maxLength={100}
                                    value={data.name}
                                    onChange={(e) => setData('name', e.target.value)}
                                    className={cn(inputBase, errors.name ? 'border-rose-300' : 'border-zinc-200')}
                                    required
                                />
                                {errors.name && (
                                    <p role="alert" className="mt-1.5 text-xs font-semibold text-rose-600">
                                        {errors.name}
                                    </p>
                                )}
                            </div>

                            <div>
                                <label htmlFor="member_role" className="mb-1.5 block text-[12px] font-bold tracking-wide text-zinc-600 uppercase">
                                    Role
                                </label>
                                <Select value={data.role} onValueChange={(v) => setData('role', v)} disabled={is_self}>
                                    <SelectTrigger
                                        id="member_role"
                                        className="h-11 rounded-xl border-zinc-200 bg-white px-3.5 text-sm font-medium text-zinc-950 shadow-xs focus:border-[#3A54A5] focus:ring-4 focus:ring-[#3A54A5]/10 focus:ring-offset-0"
                                    >
                                        <SelectValue>{currentRole?.label ?? 'Support (retired): choose a new role'}</SelectValue>
                                    </SelectTrigger>
                                    <SelectContent className="rounded-xl border-zinc-200 p-1.5 shadow-xl">
                                        {teamRoles.map((r) => (
                                            <SelectItem
                                                key={r.value}
                                                value={r.value}
                                                className="cursor-pointer rounded-lg py-2.5 pr-3 pl-8 focus:bg-[#3A54A5]/10 focus:text-zinc-950"
                                            >
                                                <span className="block text-sm font-semibold text-zinc-900">{r.label}</span>
                                                <span className="mt-0.5 block text-xs text-zinc-500">{r.hint}</span>
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                {is_self ? (
                                    <p className="mt-1.5 text-xs font-semibold text-amber-700">You cannot change your own role.</p>
                                ) : errors.role ? (
                                    <p role="alert" className="mt-1.5 text-xs font-semibold text-rose-600">
                                        {errors.role}
                                    </p>
                                ) : currentRole ? (
                                    <p className="mt-1.5 text-xs text-zinc-500">{currentRole.hint}</p>
                                ) : null}
                            </div>

                            <div className="flex flex-col-reverse gap-3 border-t border-zinc-100 pt-5 sm:flex-row sm:justify-end">
                                <Link
                                    href={route('admin.users.index')}
                                    className="inline-flex h-11 items-center justify-center rounded-xl border border-zinc-200 bg-white px-6 text-sm font-semibold text-zinc-700 transition-colors hover:bg-zinc-50"
                                >
                                    Cancel
                                </Link>
                                <button
                                    type="submit"
                                    disabled={processing}
                                    className="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-[#3A54A5] px-6 text-sm font-bold text-white shadow-md shadow-[#3A54A5]/20 transition-colors hover:bg-[#2D4182] disabled:opacity-60"
                                >
                                    {processing && <LoaderCircle className="size-4 animate-spin" />}
                                    {processing ? 'Saving…' : 'Save changes'}
                                </button>
                            </div>
                        </form>

                        <section className={cn(card, 'p-5 sm:p-7')} aria-labelledby="tfa-title">
                            <div className="flex items-start justify-between gap-4">
                                <div className="flex items-start gap-3">
                                    <span
                                        className={cn(
                                            'flex size-10 shrink-0 items-center justify-center rounded-full',
                                            member.two_factor_enabled ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700',
                                        )}
                                    >
                                        {member.two_factor_enabled ? (
                                            <ShieldCheck className="size-5" aria-hidden="true" />
                                        ) : (
                                            <ShieldAlert className="size-5" aria-hidden="true" />
                                        )}
                                    </span>
                                    <div>
                                        <h2 id="tfa-title" className="text-[15px] font-bold text-zinc-950">
                                            Two-factor authentication
                                        </h2>
                                        <p className="mt-0.5 text-sm text-zinc-600">Authenticator protection for this operations account.</p>
                                    </div>
                                </div>
                                <span
                                    className={cn(
                                        'shrink-0 rounded-full px-3 py-1 text-xs font-bold whitespace-nowrap',
                                        member.two_factor_enabled ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700',
                                    )}
                                >
                                    {member.two_factor_enabled ? 'Enabled' : 'Setup required'}
                                </span>
                            </div>

                            <div className="mt-4 space-y-3 border-t border-zinc-100 pt-4">
                                {member.two_factor_enabled ? (
                                    <>
                                        <p className="text-sm leading-relaxed text-zinc-600">
                                            Reset this only if {member.name} has lost access to their authenticator and recovery codes. They will need
                                            to set it up again.
                                        </p>
                                        <Button type="button" variant="outline" disabled={is_self} onClick={() => setResetDialogOpen(true)}>
                                            <RotateCcw data-icon="inline-start" />
                                            Reset two-factor authentication
                                        </Button>
                                        {is_self && (
                                            <p className="text-xs text-zinc-500">Another superadmin must reset your own two-factor authentication.</p>
                                        )}
                                    </>
                                ) : (
                                    <p className="text-sm leading-relaxed text-zinc-600">
                                        This team member will be guided through setup the next time they sign in.
                                    </p>
                                )}
                                {twoFactorReset.errors.two_factor && (
                                    <p role="alert" className="text-sm font-semibold text-rose-600">
                                        {twoFactorReset.errors.two_factor}
                                    </p>
                                )}
                            </div>
                        </section>
                    </div>

                    <aside className={cn(card, 'p-5')}>
                        <h2 className="text-sm font-bold text-zinc-950">What each role can do</h2>
                        <dl className="mt-4 space-y-4">
                            {teamRoles.map((r) => (
                                <div
                                    key={r.value}
                                    className={cn('rounded-xl p-3', r.value === data.role ? 'bg-[#3A54A5]/8 ring-1 ring-[#3A54A5]/25' : '')}
                                >
                                    <dt className="text-[13px] font-semibold text-zinc-900">{r.label}</dt>
                                    <dd className="mt-0.5 text-xs leading-relaxed text-zinc-500">{r.hint}</dd>
                                </div>
                            ))}
                        </dl>
                    </aside>
                </div>

                <Dialog open={resetDialogOpen} onOpenChange={setResetDialogOpen}>
                    <DialogContent>
                        <DialogHeader>
                            <DialogTitle>Reset two-factor authentication?</DialogTitle>
                            <DialogDescription>
                                This removes {member.name}&apos;s authenticator and recovery codes. Their current admin access will stop until they
                                enroll again.
                            </DialogDescription>
                        </DialogHeader>
                        <DialogFooter>
                            <DialogClose asChild>
                                <Button type="button" variant="outline">
                                    Cancel
                                </Button>
                            </DialogClose>
                            <Button type="button" variant="destructive" disabled={twoFactorReset.processing} onClick={resetTwoFactor}>
                                {twoFactorReset.processing ? <LoaderCircle data-icon="inline-start" className="animate-spin" /> : null}
                                {twoFactorReset.processing ? 'Resetting' : 'Reset authentication'}
                            </Button>
                        </DialogFooter>
                    </DialogContent>
                </Dialog>
            </div>
        </AdminLayout>
    );
}

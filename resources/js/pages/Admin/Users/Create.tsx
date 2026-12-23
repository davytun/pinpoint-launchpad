import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Check, Copy, KeyRound, LoaderCircle, Mail, ShieldCheck, Sparkles } from 'lucide-react';
import { type FormEvent, useState } from 'react';

import { type Role, teamRoles as roles } from '@/components/admin/team-roles';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AdminLayout from '@/layouts/admin-layout';
import { cn } from '@/lib/utils';

const steps = [
    { icon: Mail, title: 'They get an email', text: 'It contains their sign-in address and the temporary password below.' },
    { icon: KeyRound, title: 'They choose a new password', text: 'The temporary one only works until their first sign-in.' },
    { icon: ShieldCheck, title: 'They set up 2FA', text: 'Required for all staff before they can reach any desk.' },
];

const inputBase =
    'h-11 w-full rounded-xl border bg-white px-3.5 text-sm text-zinc-950 shadow-xs transition placeholder:text-zinc-400 focus:border-[#3A54A5] focus:ring-4 focus:ring-[#3A54A5]/10 focus:outline-none';

function randomPassword(length = 14) {
    const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
    const bytes = crypto.getRandomValues(new Uint32Array(length));
    return Array.from(bytes, (b) => chars[b % chars.length]).join('');
}

function Field({
    id,
    label,
    error,
    hint,
    action,
    children,
}: {
    id: string;
    label: string;
    error?: string;
    hint?: string;
    action?: React.ReactNode;
    children: React.ReactNode;
}) {
    return (
        <div>
            <div className="mb-1.5 flex items-center justify-between gap-3">
                <label htmlFor={id} className="text-[12px] font-bold tracking-wide text-zinc-600 uppercase">
                    {label}
                </label>
                {action}
            </div>
            {children}
            {error ? (
                <p role="alert" className="mt-1.5 text-xs font-semibold text-rose-600">
                    {error}
                </p>
            ) : hint ? (
                <p className="mt-1.5 text-xs text-zinc-500">{hint}</p>
            ) : null}
        </div>
    );
}

export default function AdminUsersCreate() {
    const { data, setData, post, processing, errors } = useForm({
        name: '',
        email: '',
        role: 'superadmin' as Role,
        password: '',
    });
    const [copied, setCopied] = useState(false);

    function submit(e: FormEvent) {
        e.preventDefault();
        post(route('admin.users.store'));
    }

    function generate() {
        setData('password', randomPassword());
        setCopied(false);
    }

    async function copy() {
        if (!data.password) return;
        try {
            await navigator.clipboard.writeText(data.password);
            setCopied(true);
            setTimeout(() => setCopied(false), 2000);
        } catch {
            /* clipboard unavailable; the password is visible to copy by hand */
        }
    }

    const role = roles.find((r) => r.value === data.role)!;

    return (
        <AdminLayout>
            <Head title="Add Team Member — Admin" />

            <div className="mx-auto w-full max-w-5xl px-4 py-6 sm:px-6 lg:py-8">
                <Link
                    href={route('admin.users.index')}
                    className="inline-flex items-center gap-2 text-sm font-semibold text-zinc-600 transition-colors hover:text-zinc-950"
                >
                    <ArrowLeft className="size-4" /> Back to Team
                </Link>

                <div className="mt-5 mb-6">
                    <h1 className="text-2xl font-extrabold tracking-tight text-zinc-950">Add team member</h1>
                    <p className="mt-1 text-sm text-zinc-600">Create their account and send the sign-in details by email.</p>
                </div>

                <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_300px] lg:items-start">
                    <form
                        onSubmit={submit}
                        autoComplete="off"
                        className="space-y-5 rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] sm:p-7"
                    >
                        <div className="grid gap-5 sm:grid-cols-2">
                            <Field id="member_name" label="Full name" error={errors.name}>
                                <input
                                    id="member_name"
                                    name="member_name"
                                    type="text"
                                    autoComplete="off"
                                    maxLength={100}
                                    value={data.name}
                                    onChange={(e) => setData('name', e.target.value)}
                                    placeholder="e.g. Tola Adeyemi"
                                    className={cn(inputBase, errors.name ? 'border-rose-300' : 'border-zinc-200')}
                                    required
                                />
                            </Field>
                            <Field id="member_email" label="Work email" error={errors.email}>
                                <input
                                    id="member_email"
                                    name="member_email"
                                    type="email"
                                    autoComplete="off"
                                    value={data.email}
                                    onChange={(e) => setData('email', e.target.value)}
                                    placeholder="name@yourcompany.com"
                                    className={cn(inputBase, errors.email ? 'border-rose-300' : 'border-zinc-200')}
                                    required
                                />
                            </Field>
                        </div>

                        <Field id="member_role" label="Role" error={errors.role} hint={role.hint}>
                            <Select value={data.role} onValueChange={(v) => setData('role', v as Role)}>
                                <SelectTrigger
                                    id="member_role"
                                    className="h-11 rounded-xl border-zinc-200 bg-white px-3.5 text-sm font-medium text-zinc-950 shadow-xs focus:border-[#3A54A5] focus:ring-4 focus:ring-[#3A54A5]/10 focus:ring-offset-0"
                                >
                                    <SelectValue>{role.label}</SelectValue>
                                </SelectTrigger>
                                <SelectContent className="rounded-xl border-zinc-200 p-1.5 shadow-xl">
                                    {roles.map((r) => (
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
                        </Field>

                        <Field
                            id="member_temp_password"
                            label="Temporary password"
                            error={errors.password}
                            hint="Shown here so you can copy it. It is also in the invitation email."
                            action={
                                <button
                                    type="button"
                                    onClick={generate}
                                    className="inline-flex items-center gap-1.5 rounded-lg px-2 py-1 text-xs font-semibold text-[#3A54A5] transition-colors hover:bg-[#3A54A5]/10"
                                >
                                    <Sparkles className="size-3.5" /> Generate
                                </button>
                            }
                        >
                            <div className="relative">
                                <input
                                    id="member_temp_password"
                                    name="member_temp_password"
                                    type="text"
                                    autoComplete="off"
                                    autoCapitalize="off"
                                    spellCheck={false}
                                    value={data.password}
                                    onChange={(e) => setData('password', e.target.value)}
                                    placeholder="At least 8 characters"
                                    className={cn(
                                        inputBase,
                                        'pr-12 font-mono tracking-wide',
                                        errors.password ? 'border-rose-300' : 'border-zinc-200',
                                    )}
                                    required
                                />
                                <button
                                    type="button"
                                    onClick={copy}
                                    disabled={!data.password}
                                    aria-label={copied ? 'Copied' : 'Copy password'}
                                    className="absolute top-1/2 right-1.5 inline-flex size-9 -translate-y-1/2 items-center justify-center rounded-lg text-zinc-500 transition-colors hover:bg-zinc-100 hover:text-zinc-900 disabled:opacity-40"
                                >
                                    {copied ? <Check className="size-4 text-emerald-600" /> : <Copy className="size-4" />}
                                </button>
                            </div>
                        </Field>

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
                                {processing ? 'Creating…' : 'Create account and send invite'}
                            </button>
                        </div>
                    </form>

                    <aside className="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)]">
                        <h2 className="text-sm font-bold text-zinc-950">What happens next</h2>
                        <ol className="mt-4 space-y-4">
                            {steps.map((s, i) => (
                                <li key={s.title} className="flex gap-3">
                                    <span className="flex size-8 shrink-0 items-center justify-center rounded-full bg-[#3A54A5]/10 text-[#3A54A5]">
                                        <s.icon className="size-4" aria-hidden="true" />
                                    </span>
                                    <div>
                                        <p className="text-[13px] font-semibold text-zinc-900">
                                            {i + 1}. {s.title}
                                        </p>
                                        <p className="mt-0.5 text-xs leading-relaxed text-zinc-500">{s.text}</p>
                                    </div>
                                </li>
                            ))}
                        </ol>
                    </aside>
                </div>
            </div>
        </AdminLayout>
    );
}

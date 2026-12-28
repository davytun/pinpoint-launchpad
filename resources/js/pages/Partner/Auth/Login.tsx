import InputError from '@/components/input-error';
import { PartnerAuthShell, partnerInputClassName } from '@/components/partner/partner-auth-shell';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

export default function PartnerLogin({ status }: { status?: string }) {
    const form = useForm({ email: '', password: '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(route('partner.login.store'), { onFinish: () => form.reset('password') });
    };

    return (
        <>
            <Head title="Partner sign in — Pinpoint" />
            <PartnerAuthShell
                title="Partner law firm sign in"
                description="Sign in with your individual account. You will be asked for your authenticator code next."
            >
                {status && (
                    <p role="status" className="mb-5 rounded-xl bg-[#3A54A5]/8 p-3 text-sm text-zinc-800">
                        {status}
                    </p>
                )}

                <form className="flex flex-col gap-5" onSubmit={submit} noValidate>
                    <div className="flex flex-col gap-2">
                        <Label className="text-zinc-900" htmlFor="email">
                            Email address
                        </Label>
                        <Input
                            className={partnerInputClassName}
                            id="email"
                            type="email"
                            value={form.data.email}
                            onChange={(e) => form.setData('email', e.target.value)}
                            autoComplete="username"
                            autoFocus
                        />
                        <InputError message={form.errors.email} />
                    </div>

                    <div className="flex flex-col gap-2">
                        <div className="flex items-center justify-between">
                            <Label className="text-zinc-900" htmlFor="password">
                                Password
                            </Label>
                            <Link href={route('partner.password.request')} className="text-[13px] font-semibold text-[#3A54A5] hover:underline">
                                Forgot password?
                            </Link>
                        </div>
                        <Input
                            className={partnerInputClassName}
                            id="password"
                            type="password"
                            value={form.data.password}
                            onChange={(e) => form.setData('password', e.target.value)}
                            autoComplete="current-password"
                        />
                        <InputError message={form.errors.password} />
                    </div>

                    <Button type="submit" disabled={form.processing} className="h-11 rounded-xl bg-[#3A54A5] font-bold hover:bg-[#2D4182]">
                        {form.processing ? 'Checking…' : 'Continue'}
                    </Button>
                </form>
            </PartnerAuthShell>
        </>
    );
}

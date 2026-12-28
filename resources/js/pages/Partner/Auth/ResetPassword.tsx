import InputError from '@/components/input-error';
import { PartnerAuthShell, partnerInputClassName } from '@/components/partner/partner-auth-shell';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Head, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

interface ResetPasswordProps {
    token: string;
    email: string;
}

export default function PartnerResetPassword({ token, email }: ResetPasswordProps) {
    const form = useForm({ token, email, password: '', password_confirmation: '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(route('partner.password.update'), { onFinish: () => form.reset('password', 'password_confirmation') });
    };

    return (
        <>
            <Head title="Choose a new password — Pinpoint partners" />
            <PartnerAuthShell
                title="Choose a new password"
                description="Use at least 12 characters. You will still be asked for your authenticator code when you sign in."
            >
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
                        />
                        <InputError message={form.errors.email} />
                    </div>

                    <div className="flex flex-col gap-2">
                        <Label className="text-zinc-900" htmlFor="password">
                            New password
                        </Label>
                        <Input
                            className={partnerInputClassName}
                            id="password"
                            type="password"
                            value={form.data.password}
                            onChange={(e) => form.setData('password', e.target.value)}
                            autoComplete="new-password"
                            autoFocus
                        />
                        <InputError message={form.errors.password} />
                    </div>

                    <div className="flex flex-col gap-2">
                        <Label className="text-zinc-900" htmlFor="password_confirmation">
                            Confirm new password
                        </Label>
                        <Input
                            className={partnerInputClassName}
                            id="password_confirmation"
                            type="password"
                            value={form.data.password_confirmation}
                            onChange={(e) => form.setData('password_confirmation', e.target.value)}
                            autoComplete="new-password"
                        />
                        <InputError message={form.errors.password_confirmation} />
                    </div>

                    <Button type="submit" disabled={form.processing} className="h-11 rounded-xl bg-[#3A54A5] font-bold hover:bg-[#2D4182]">
                        {form.processing ? 'Saving…' : 'Save new password'}
                    </Button>
                </form>
            </PartnerAuthShell>
        </>
    );
}

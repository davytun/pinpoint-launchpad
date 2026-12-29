import { PartnerAuthField, PartnerAuthShell, partnerAuthButtonClassName } from '@/components/partner/partner-auth-shell';
import { Head, useForm } from '@inertiajs/react';
import { Lock, Mail } from 'lucide-react';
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
                <form className="space-y-4" onSubmit={submit} noValidate>
                    <PartnerAuthField
                        id="email"
                        label="Email address"
                        icon={Mail}
                        type="email"
                        value={form.data.email}
                        onChange={(e) => form.setData('email', e.target.value)}
                        error={form.errors.email}
                        autoComplete="username"
                    />
                    <PartnerAuthField
                        id="password"
                        label="New password"
                        icon={Lock}
                        type="password"
                        value={form.data.password}
                        onChange={(e) => form.setData('password', e.target.value)}
                        error={form.errors.password}
                        autoComplete="new-password"
                        placeholder="At least 12 characters"
                        autoFocus
                    />
                    <PartnerAuthField
                        id="password_confirmation"
                        label="Confirm new password"
                        icon={Lock}
                        type="password"
                        value={form.data.password_confirmation}
                        onChange={(e) => form.setData('password_confirmation', e.target.value)}
                        error={form.errors.password_confirmation}
                        autoComplete="new-password"
                        placeholder="Repeat the new password"
                    />

                    <button type="submit" disabled={form.processing} className={partnerAuthButtonClassName}>
                        {form.processing ? 'Saving…' : 'Save new password'}
                    </button>
                </form>
            </PartnerAuthShell>
        </>
    );
}

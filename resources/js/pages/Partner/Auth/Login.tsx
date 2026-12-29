import { PartnerAuthField, PartnerAuthShell, partnerAuthButtonClassName, partnerAuthStatusClassName } from '@/components/partner/partner-auth-shell';
import { Head, Link, useForm } from '@inertiajs/react';
import { Lock, Mail } from 'lucide-react';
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
                    <p role="status" className={partnerAuthStatusClassName}>
                        {status}
                    </p>
                )}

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
                        placeholder="Enter your email address"
                        autoFocus
                    />
                    <PartnerAuthField
                        id="password"
                        label="Password"
                        icon={Lock}
                        type="password"
                        value={form.data.password}
                        onChange={(e) => form.setData('password', e.target.value)}
                        error={form.errors.password}
                        autoComplete="current-password"
                        placeholder="Enter your password"
                        action={
                            <Link href={route('partner.password.request')} className="text-[12px] font-semibold text-[#3A54A5] hover:underline">
                                Forgot password?
                            </Link>
                        }
                    />

                    <button type="submit" disabled={form.processing} className={partnerAuthButtonClassName}>
                        {form.processing ? 'Checking…' : 'Continue'}
                    </button>
                </form>
            </PartnerAuthShell>
        </>
    );
}

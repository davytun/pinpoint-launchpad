import { PartnerAuthField, PartnerAuthShell, partnerAuthButtonClassName, partnerAuthStatusClassName } from '@/components/partner/partner-auth-shell';
import { Head, Link, useForm } from '@inertiajs/react';
import { Mail } from 'lucide-react';
import { FormEvent } from 'react';

export default function PartnerForgotPassword({ status }: { status?: string }) {
    const form = useForm({ email: '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(route('partner.password.email'));
    };

    return (
        <>
            <Head title="Reset your password — Pinpoint partners" />
            <PartnerAuthShell
                title="Reset your password"
                description="Enter your email and we will send a reset link if an account exists."
                footer={
                    <Link href={route('partner.login')} className="font-semibold text-[#3A54A5] hover:underline">
                        Back to sign in
                    </Link>
                }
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

                    <button type="submit" disabled={form.processing} className={partnerAuthButtonClassName}>
                        {form.processing ? 'Sending…' : 'Send reset link'}
                    </button>
                </form>
            </PartnerAuthShell>
        </>
    );
}

import InputError from '@/components/input-error';
import { PartnerAuthShell, partnerInputClassName } from '@/components/partner/partner-auth-shell';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Head, Link, useForm } from '@inertiajs/react';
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
                    <p role="status" className="mb-5 rounded-xl bg-emerald-50 p-3 text-sm text-emerald-800">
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

                    <Button type="submit" disabled={form.processing} className="h-11 rounded-xl bg-[#3A54A5] font-bold hover:bg-[#2D4182]">
                        {form.processing ? 'Sending…' : 'Send reset link'}
                    </Button>
                </form>
            </PartnerAuthShell>
        </>
    );
}

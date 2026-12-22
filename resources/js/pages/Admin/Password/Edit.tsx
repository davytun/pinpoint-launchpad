import { Head, useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { type FormEventHandler } from 'react';

import { TwoFactorShell } from '@/components/admin/two-factor-shell';
import { Button } from '@/components/ui/button';
import { Field, FieldDescription, FieldError, FieldGroup, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';

export default function AdminPasswordEdit({ forced }: { forced: boolean }) {
    const { data, setData, put, processing, errors, reset } = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const submit: FormEventHandler = (event) => {
        event.preventDefault();
        put(route('admin.password.update'), {
            onError: () => reset('password', 'password_confirmation'),
        });
    };

    return (
        <>
            <Head title="Change password — Pinpoint" />
            <TwoFactorShell
                title={forced ? 'Choose a new password' : 'Change password'}
                description={
                    forced
                        ? 'Your account was created with a temporary password. Choose your own before continuing.'
                        : 'Use a long, unique password for your admin account.'
                }
            >
                <form onSubmit={submit}>
                    <FieldGroup>
                        <Field data-invalid={Boolean(errors.current_password)}>
                            <FieldLabel htmlFor="current_password">{forced ? 'Temporary password' : 'Current password'}</FieldLabel>
                            <Input
                                id="current_password"
                                type="password"
                                autoComplete="current-password"
                                value={data.current_password}
                                onChange={(e) => setData('current_password', e.target.value)}
                                required
                            />
                            <FieldError>{errors.current_password}</FieldError>
                        </Field>
                        <Field data-invalid={Boolean(errors.password)}>
                            <FieldLabel htmlFor="password">New password</FieldLabel>
                            <Input
                                id="password"
                                type="password"
                                autoComplete="new-password"
                                value={data.password}
                                onChange={(e) => setData('password', e.target.value)}
                                required
                            />
                            <FieldDescription>At least 10 characters, with letters and numbers.</FieldDescription>
                            <FieldError>{errors.password}</FieldError>
                        </Field>
                        <Field>
                            <FieldLabel htmlFor="password_confirmation">Confirm new password</FieldLabel>
                            <Input
                                id="password_confirmation"
                                type="password"
                                autoComplete="new-password"
                                value={data.password_confirmation}
                                onChange={(e) => setData('password_confirmation', e.target.value)}
                                required
                            />
                        </Field>
                        <Button type="submit" disabled={processing}>
                            {processing && <LoaderCircle className="animate-spin" data-icon="inline-start" />}
                            Update password
                        </Button>
                    </FieldGroup>
                </form>
            </TwoFactorShell>
        </>
    );
}

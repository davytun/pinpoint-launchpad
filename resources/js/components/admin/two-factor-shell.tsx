import { Link, router } from '@inertiajs/react';
import { ArrowLeft, LogOut, ShieldCheck } from 'lucide-react';
import { type ReactNode } from 'react';

import { PinpointLogo } from '@/components/pinpoint-logo';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/components/ui/card';

interface TwoFactorShellProps {
    title: string;
    description: string;
    children: ReactNode;
    footer?: ReactNode;
    authenticated?: boolean;
    /** Where "Back to sign in" goes. Defaults to the staff sign-in. */
    loginHref?: string;
    /** Route name posted by "Sign out". Defaults to the staff sign-out. */
    logoutRoute?: string;
    /** Small line under the card. Defaults to the staff wording. */
    note?: string;
}

export function TwoFactorShell({
    title,
    description,
    children,
    footer,
    authenticated = true,
    loginHref,
    logoutRoute = 'logout',
    note = 'This security step applies only to Pinpoint operations staff.',
}: TwoFactorShellProps) {
    return (
        <main className="bg-muted/40 flex min-h-svh items-center justify-center px-4 py-10 sm:px-6">
            <div className="flex w-full max-w-xl flex-col gap-6">
                <div className="flex items-center justify-between gap-4 px-1">
                    <PinpointLogo height={24} />
                    {authenticated ? (
                        <Button variant="ghost" size="sm" onClick={() => router.post(route(logoutRoute))}>
                            <LogOut data-icon="inline-start" />
                            Sign out
                        </Button>
                    ) : (
                        <Button variant="ghost" size="sm" asChild>
                            <Link href={loginHref ?? route('admin.login')}>
                                <ArrowLeft data-icon="inline-start" />
                                Back to sign in
                            </Link>
                        </Button>
                    )}
                </div>

                <Card className="overflow-hidden rounded-2xl">
                    <CardHeader className="bg-background gap-4 border-b px-6 py-6 sm:px-8">
                        <div className="bg-primary/10 text-primary flex size-11 items-center justify-center rounded-full">
                            <ShieldCheck aria-hidden="true" />
                        </div>
                        <div className="flex flex-col gap-2">
                            <CardTitle className="text-xl">{title}</CardTitle>
                            <CardDescription className="max-w-md leading-relaxed">{description}</CardDescription>
                        </div>
                    </CardHeader>
                    <CardContent className="px-6 py-7 sm:px-8">{children}</CardContent>
                    {footer ? <CardFooter className="bg-muted/30 border-t px-6 py-5 sm:px-8">{footer}</CardFooter> : null}
                </Card>

                <p className="text-muted-foreground text-center text-xs">{note}</p>
            </div>
        </main>
    );
}

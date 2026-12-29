import { Head, Link } from '@inertiajs/react';
import { Check, Copy } from 'lucide-react';
import { useState } from 'react';

import { PartnerAuthShell, partnerAuthButtonClassName } from '@/components/partner/partner-auth-shell';
import { Button } from '@/components/ui/button';

interface RecoveryCodesProps {
    recoveryCodes: string[];
    continueUrl: string;
}

export default function PartnerRecoveryCodes({ recoveryCodes, continueUrl }: RecoveryCodesProps) {
    const [copied, setCopied] = useState(false);

    async function copyCodes() {
        await navigator.clipboard.writeText(recoveryCodes.join('\n'));
        setCopied(true);
    }

    return (
        <>
            <Head title="Save your recovery codes — Pinpoint partners" />
            <PartnerAuthShell
                title="Save your recovery codes"
                description="Your authenticator is connected. Keep these codes somewhere secure in case you lose access to your phone."
                wide
                footer={
                    <Link href={continueUrl} className={partnerAuthButtonClassName}>
                        I have saved the codes
                    </Link>
                }
            >
                <div className="flex flex-col gap-6">
                    <p className="text-center text-xs font-semibold text-zinc-500">
                        Each code works once. This is the only time they are all shown together.
                    </p>

                    <div className="bg-muted/40 grid grid-cols-1 gap-2 rounded-xl border p-4 sm:grid-cols-2">
                        {recoveryCodes.map((code) => (
                            <code key={code} className="bg-background rounded-md px-3 py-2 text-center text-sm font-semibold tracking-wide">
                                {code}
                            </code>
                        ))}
                    </div>

                    <Button type="button" variant="outline" onClick={copyCodes}>
                        {copied ? <Check data-icon="inline-start" /> : <Copy data-icon="inline-start" />}
                        {copied ? 'Copied' : 'Copy all codes'}
                    </Button>
                </div>
            </PartnerAuthShell>
        </>
    );
}

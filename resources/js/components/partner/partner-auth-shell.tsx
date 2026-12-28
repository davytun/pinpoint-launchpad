import { PinpointLogo } from '@/components/pinpoint-logo';
import { Scale } from 'lucide-react';
import { type ReactNode } from 'react';

interface PartnerAuthShellProps {
    title: string;
    description: string;
    children: ReactNode;
    footer?: ReactNode;
}

/** One focused light panel for partner sign-in, forgot and reset pages (matches the investor portal style). */
export function PartnerAuthShell({ title, description, children, footer }: PartnerAuthShellProps) {
    return (
        <main className="grid min-h-screen place-items-center bg-[#f4f7ff] p-6 text-zinc-950">
            <section className="w-full max-w-md rounded-2xl border border-white/80 bg-white p-8 shadow-[0_20px_55px_rgba(33,56,120,0.10)]">
                <PinpointLogo height={24} />
                <div className="mt-9 flex size-11 items-center justify-center rounded-xl bg-[#3A54A5]/10 text-[#3A54A5]">
                    <Scale aria-hidden="true" />
                </div>
                <h1 className="mt-5 text-2xl font-black tracking-tight text-zinc-950">{title}</h1>
                <p className="mt-2 text-sm leading-6 text-zinc-600">{description}</p>
                <div className="mt-7">{children}</div>
                {footer ? <div className="mt-6 text-center text-sm text-zinc-600">{footer}</div> : null}
            </section>
        </main>
    );
}

export const partnerInputClassName =
    'h-12 rounded-xl border-zinc-200 bg-white text-zinc-950 placeholder:text-zinc-400 focus-visible:border-[#3A54A5] focus-visible:ring-[#3A54A5]/20';

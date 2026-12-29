import { PinpointLogo } from '@/components/pinpoint-logo';
import SideRays from '@/components/SideRays';
import { motion } from 'framer-motion';
import { Eye, EyeOff, type LucideIcon } from 'lucide-react';
import { type InputHTMLAttributes, type ReactNode, useState } from 'react';

const ease = [0.16, 1, 0.3, 1] as [number, number, number, number];

interface PartnerAuthShellProps {
    title: string;
    description: string;
    children: ReactNode;
    footer?: ReactNode;
    /** Room for the QR code and the recovery code grid. */
    wide?: boolean;
}

/** Partner sign-in, password and two-factor pages: same ambient card as the staff sign-in. */
export function PartnerAuthShell({ title, description, children, footer, wide }: PartnerAuthShellProps) {
    return (
        <div className="relative min-h-screen overflow-x-hidden bg-linear-to-b from-[#f1f4ff] via-[#f5f8ff] to-white font-sans text-zinc-900 antialiased">
            <div className="pointer-events-none fixed inset-0 z-0">
                <SideRays
                    rayColor1="#3A54A5"
                    rayColor2="#93C5FD"
                    origin="top-left"
                    speed={1.8}
                    intensity={1.2}
                    spread={2}
                    tilt={0}
                    saturation={1.5}
                    blend={0.35}
                    falloff={2.3}
                    opacity={0.35}
                />
            </div>
            <div
                className="pointer-events-none fixed inset-x-0 top-0 z-0 h-[400px] opacity-15"
                style={{ background: 'radial-gradient(circle at top, #3A54A5, transparent 70%)' }}
            />

            <main className="relative z-10 flex min-h-screen items-center justify-center px-6 py-16">
                <motion.div
                    className={`w-full ${wide ? 'max-w-lg' : 'max-w-sm'}`}
                    initial={{ opacity: 0, y: 20, filter: 'blur(8px)' }}
                    animate={{ opacity: 1, y: 0, filter: 'blur(0px)' }}
                    transition={{ duration: 0.5, ease }}
                >
                    <div className="w-full overflow-hidden rounded-[2.5rem] border border-white/80 bg-white/30 p-8 shadow-[0_8px_30px_rgba(0,0,0,0.025)] backdrop-blur-md sm:p-10">
                        <div className="mb-8 text-center">
                            <div className="mb-6 flex justify-center">
                                <PinpointLogo height={24} />
                            </div>
                            <p className="mb-1 text-[10px] font-bold tracking-[0.22em] text-[#3A54A5] uppercase">Partner Law Firms</p>
                            <h1 className="text-[22px] font-extrabold tracking-tight text-zinc-950">{title}</h1>
                            <p className="mt-2 text-[13px] leading-6 text-zinc-600">{description}</p>
                        </div>
                        {children}
                        {footer ? <div className="mt-6 text-center text-[13px]">{footer}</div> : null}
                    </div>
                    <p className="mt-8 text-center text-[11px] font-medium text-zinc-400">This portal is for partner law firms only.</p>
                </motion.div>
            </main>
        </div>
    );
}

interface PartnerAuthFieldProps extends InputHTMLAttributes<HTMLInputElement> {
    id: string;
    label: string;
    icon: LucideIcon;
    error?: string;
    action?: ReactNode;
}

/** Labelled input with a leading icon; password fields get a show/hide toggle. */
export function PartnerAuthField({ id, label, icon: Icon, error, action, type = 'text', ...props }: PartnerAuthFieldProps) {
    const [shown, setShown] = useState(false);
    const isPassword = type === 'password';

    return (
        <div>
            <div className="mb-1.5 flex items-center justify-between">
                <label htmlFor={id} className="block text-[12px] font-bold text-zinc-500">
                    {label}
                </label>
                {action}
            </div>
            <div className="relative">
                <Icon aria-hidden="true" className="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-zinc-400" />
                <input
                    {...props}
                    id={id}
                    type={isPassword && shown ? 'text' : type}
                    aria-invalid={Boolean(error)}
                    className={`w-full rounded-xl border bg-white py-2.5 pr-10 pl-10 text-[13px] text-zinc-950 placeholder-zinc-400 shadow-xs transition outline-none focus:ring-2 ${
                        error
                            ? 'border-red-500 focus:border-red-500 focus:ring-red-500/10'
                            : 'border-zinc-200 focus:border-[#3A54A5]/60 focus:ring-[#3A54A5]/10'
                    }`}
                />
                {isPassword && (
                    <button
                        type="button"
                        tabIndex={-1}
                        aria-label={shown ? 'Hide password' : 'Show password'}
                        onClick={() => setShown((v) => !v)}
                        className="absolute top-1/2 right-3.5 -translate-y-1/2 text-zinc-400 transition hover:text-zinc-600"
                    >
                        {shown ? <EyeOff className="size-4" /> : <Eye className="size-4" />}
                    </button>
                )}
            </div>
            {error && (
                <p role="alert" className="mt-1.5 text-[12px] font-semibold text-red-600">
                    {error}
                </p>
            )}
        </div>
    );
}

export const partnerAuthButtonClassName =
    'mt-2 flex w-full items-center justify-center gap-2 rounded-xl bg-[#3A54A5] py-3 text-[13px] font-bold tracking-[0.14em] text-white uppercase shadow-md shadow-[#3A54A5]/20 transition hover:bg-[#2D4182] hover:shadow-lg active:scale-[0.98] disabled:opacity-60';

export const partnerAuthStatusClassName = 'mb-4 text-center text-[13px] font-semibold text-emerald-700';

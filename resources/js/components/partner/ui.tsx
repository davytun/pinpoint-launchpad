import { Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { type ButtonHTMLAttributes, type ReactNode } from 'react';

import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { cn } from '@/lib/utils';

/**
 * Shared look for the partner portal, taken from the investor portal pages (Data rooms): stone page, eyebrow over a large
 * title, bordered white `rounded-xl` cards, `#3A54A5` primary actions and the shadcn Select.
 */

export const partnerField =
    'w-full rounded-xl border border-zinc-200 bg-white px-3.5 py-2.5 text-[14px] text-zinc-950 placeholder:text-zinc-400 focus:border-[#3A54A5] focus:ring-4 focus:ring-[#3A54A5]/10 focus:outline-none disabled:opacity-60';

export const partnerLabel = 'mb-1.5 block text-[12px] font-semibold text-zinc-600';

export const partnerLink = 'text-[13px] font-semibold text-[#3A54A5] hover:text-[#2D4182] hover:underline';

export const partnerTableHead = 'px-4 py-3 text-left text-[10px] font-bold tracking-[0.14em] text-zinc-400 uppercase';

interface PageProps {
    eyebrow?: string;
    title: string;
    description?: ReactNode;
    meta?: ReactNode;
    back?: { href: string; label: string };
    actions?: ReactNode;
    children: ReactNode;
}

/** Header block used by the investor pages: eyebrow, big title, description, count or actions on the right. */
export function PartnerPage({ eyebrow, title, description, meta, back, actions, children }: PageProps) {
    return (
        <>
            {back && (
                <Link
                    href={back.href}
                    className="mb-8 inline-flex items-center gap-1.5 text-xs font-semibold text-zinc-500 transition-colors hover:text-zinc-950"
                >
                    <ArrowLeft className="size-4" />
                    {back.label}
                </Link>
            )}
            <div className="border-b border-zinc-200 pb-8 sm:flex sm:items-end sm:justify-between sm:pb-10">
                <div className="min-w-0">
                    {eyebrow && <p className="text-[10px] font-bold tracking-[0.16em] text-zinc-400 uppercase">{eyebrow}</p>}
                    <h1 className="mt-3 text-3xl font-semibold tracking-[-0.04em] text-zinc-950 sm:text-4xl">{title}</h1>
                    {description && <p className="mt-3 max-w-2xl text-sm leading-6 text-zinc-600">{description}</p>}
                </div>
                {(meta || actions) && (
                    <div className="mt-5 flex flex-wrap items-center gap-3 text-sm text-zinc-500 sm:mt-0">
                        {meta}
                        {actions}
                    </div>
                )}
            </div>
            <div className="space-y-4 pt-8 sm:pt-10">{children}</div>
        </>
    );
}

export function PartnerCard({
    title,
    badge,
    tone = 'default',
    className,
    children,
}: {
    title?: string;
    badge?: ReactNode;
    tone?: 'default' | 'attention' | 'danger';
    className?: string;
    children: ReactNode;
}) {
    return (
        <section
            className={cn(
                'rounded-xl border border-zinc-200 bg-white p-5 shadow-sm sm:p-6',
                tone === 'attention' && 'border-l-2 border-l-amber-500',
                tone === 'danger' && 'border-l-2 border-l-rose-500',
                className,
            )}
        >
            {title && (
                <div className="mb-4 flex items-center justify-between gap-3 border-b border-zinc-100 pb-3">
                    <h2 className="text-base font-semibold tracking-tight text-zinc-950">{title}</h2>
                    {badge}
                </div>
            )}
            {children}
        </section>
    );
}

const noticeTones = {
    success: 'border-emerald-500 bg-emerald-50/60 text-emerald-800',
    warning: 'border-amber-500 bg-amber-50/60 text-amber-900',
    error: 'border-rose-500 bg-rose-50/60 text-rose-800',
    info: 'border-[#3A54A5] bg-[#3A54A5]/5 text-zinc-800',
} as const;

/** A thin left rule with a light tint, like the other portals; no boxed banner. */
export function PartnerNotice({ tone = 'info', children }: { tone?: keyof typeof noticeTones; children: ReactNode }) {
    return (
        <p role={tone === 'error' ? 'alert' : 'status'} className={cn('border-l-2 px-3 py-2 text-[13px] font-medium', noticeTones[tone])}>
            {children}
        </p>
    );
}

const badgeTones = {
    green: 'border-emerald-200 bg-emerald-50 text-emerald-800',
    amber: 'border-amber-200 bg-amber-50 text-amber-800',
    red: 'border-rose-200 bg-rose-50 text-rose-700',
    blue: 'border-[#3A54A5]/20 bg-[#3A54A5]/10 text-[#3A54A5]',
    grey: 'border-zinc-200 bg-zinc-100 text-zinc-600',
} as const;

export function PartnerBadge({ tone = 'grey', children }: { tone?: keyof typeof badgeTones; children: ReactNode }) {
    return (
        <span className={cn('inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold', badgeTones[tone])}>{children}</span>
    );
}

export function PartnerEmpty({ title, children }: { title?: string; children?: ReactNode }) {
    return (
        <div className="mx-auto max-w-xl py-16 text-center">
            {title && <h2 className="text-lg font-semibold text-zinc-950">{title}</h2>}
            {children && <p className="mt-2 text-sm leading-6 text-zinc-500">{children}</p>}
        </div>
    );
}

interface PartnerButtonProps extends ButtonHTMLAttributes<HTMLButtonElement> {
    variant?: 'default' | 'outline' | 'destructive' | 'ghost';
    size?: 'default' | 'sm';
}

/** Same props as the shared Button, styled like the investor portal's actions. */
export function PartnerButton({ variant = 'default', size = 'default', className, type = 'button', ...props }: PartnerButtonProps) {
    return (
        <button
            type={type}
            className={cn(
                'inline-flex items-center justify-center gap-2 rounded-lg text-[13px] font-semibold whitespace-nowrap transition-colors focus-visible:ring-2 focus-visible:ring-[#3A54A5] focus-visible:ring-offset-2 focus-visible:outline-none disabled:pointer-events-none disabled:opacity-50',
                size === 'sm' ? 'min-h-9 px-3' : 'min-h-10 px-4',
                variant === 'default' && 'bg-[#3A54A5] text-white hover:bg-[#2D4182]',
                variant === 'outline' && 'border border-zinc-300 bg-white text-zinc-800 hover:border-zinc-950 hover:bg-zinc-950 hover:text-white',
                variant === 'destructive' && 'bg-rose-600 text-white hover:bg-rose-700',
                variant === 'ghost' && 'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-950',
                className,
            )}
            {...props}
        />
    );
}

const EMPTY_OPTION = '__empty__';

interface PartnerSelectProps {
    value: string;
    onChange: (value: string) => void;
    options: { value: string; label: string }[];
    placeholder?: string;
    ariaLabel?: string;
    id?: string;
    disabled?: boolean;
    compact?: boolean;
    invalid?: boolean;
}

/** The app's shadcn Select with the investor-portal field look. An option with value '' is allowed. */
export function PartnerSelect({ value, onChange, options, placeholder, ariaLabel, id, disabled, compact, invalid }: PartnerSelectProps) {
    const hasEmpty = options.some((o) => o.value === '');
    const current = value === '' ? (hasEmpty ? EMPTY_OPTION : undefined) : value;

    return (
        <Select value={current} onValueChange={(v) => onChange(v === EMPTY_OPTION ? '' : v)} disabled={disabled}>
            <SelectTrigger
                id={id}
                aria-label={ariaLabel}
                className={cn(
                    'h-10 rounded-xl border-zinc-200 bg-white px-3.5 text-[14px] text-zinc-950 shadow-none focus:border-[#3A54A5] focus:ring-4 focus:ring-[#3A54A5]/10 focus:ring-offset-0 data-[placeholder]:text-zinc-400',
                    compact ? 'w-auto min-w-[9rem]' : 'w-full',
                    invalid && 'border-rose-300',
                )}
            >
                <SelectValue placeholder={placeholder} />
            </SelectTrigger>
            <SelectContent className="rounded-xl border-zinc-200 bg-white p-1 shadow-lg">
                {options.map((o) => (
                    <SelectItem
                        key={o.value || EMPTY_OPTION}
                        value={o.value === '' ? EMPTY_OPTION : o.value}
                        className="cursor-pointer rounded-lg px-2.5 py-2 text-[13px] focus:bg-zinc-100"
                    >
                        {o.label}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}

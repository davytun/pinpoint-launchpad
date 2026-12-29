import { Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { type ButtonHTMLAttributes, type ReactNode } from 'react';

import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { cn } from '@/lib/utils';

/**
 * Shared look for the admin screens, taken from the existing pages (Payment requests, Assessments, Founder detail):
 * one white rounded surface with a title block, small 12-13px text, `rounded-xl` controls and zinc-950 primary buttons.
 */

export const adminLabel = 'mb-1 block text-[11px] font-semibold text-zinc-500';

export const adminField =
    'w-full rounded-xl border border-zinc-200 bg-white px-3 py-2 text-xs text-zinc-900 shadow-2xs placeholder:text-zinc-400 focus:border-zinc-400 focus:outline-none disabled:opacity-60';

/** Compact filter inputs sitting in a header row. */
export const adminFilter = 'h-9 rounded-xl border border-zinc-200 bg-white px-3 text-xs text-zinc-900 shadow-2xs focus:border-zinc-400 focus:outline-none';

export const adminLink = 'text-xs font-semibold text-[#3A54A5] hover:text-[#2D4182] hover:underline';

export const adminTableHead = 'px-3 py-2.5 text-left text-[10px] font-semibold tracking-[0.12em] text-zinc-400 uppercase';

interface SurfaceProps {
    title: string;
    subtitle?: ReactNode;
    back?: { href: string; label: string };
    actions?: ReactNode;
    children: ReactNode;
}

/** The page shell: white surface, title block over a rule, scrolling body. */
export function AdminSurface({ title, subtitle, back, actions, children }: SurfaceProps) {
    return (
        <div className="flex h-full min-h-0 flex-1 flex-col overflow-hidden rounded-[22px] bg-white shadow-[0_16px_36px_rgba(33,56,120,0.06)]">
            <div className="no-scrollbar flex-1 overflow-y-auto px-6 py-7 sm:px-8 lg:px-10">
                {back && (
                    <Link href={back.href} className="mb-3 inline-flex items-center gap-1.5 text-xs font-semibold text-zinc-500 transition-colors hover:text-zinc-950">
                        <ArrowLeft className="size-3.5" /> {back.label}
                    </Link>
                )}
                <div className="flex flex-wrap items-end justify-between gap-4 border-b border-zinc-200 pb-5">
                    <div className="min-w-0">
                        <h1 className="text-[1.5rem] font-semibold tracking-tight text-zinc-950">{title}</h1>
                        {subtitle && <p className="mt-1 text-[13px] text-zinc-500">{subtitle}</p>}
                    </div>
                    {actions && <div className="flex flex-wrap items-center gap-2">{actions}</div>}
                </div>
                <div className="mt-5 space-y-5">{children}</div>
            </div>
        </div>
    );
}

interface CardProps {
    title?: string;
    badge?: ReactNode;
    tone?: 'default' | 'attention';
    className?: string;
    children: ReactNode;
}

/** A section inside the surface: same card as the founder detail page, with the small uppercase title. */
export function AdminCard({ title, badge, tone = 'default', className, children }: CardProps) {
    return (
        <section
            className={cn(
                'rounded-2xl border p-5 shadow-2xs',
                tone === 'attention' ? 'border-zinc-200/80 border-l-2 border-l-amber-500 bg-white' : 'border-zinc-200/80 bg-white',
                className,
            )}
        >
            {title && (
                <div className="mb-3.5 flex items-center justify-between gap-3 border-b border-zinc-100 pb-2.5">
                    <h2 className="text-xs font-bold tracking-wider text-zinc-950 uppercase">{title}</h2>
                    {badge}
                </div>
            )}
            {children}
        </section>
    );
}

// Same notice as the Payment requests page: a thin left rule with a light tint, no box and no heavy text.
const noticeTones = {
    success: 'border-emerald-500 bg-emerald-50/60 text-emerald-800',
    warning: 'border-amber-500 bg-amber-50/60 text-amber-900',
    error: 'border-rose-500 bg-rose-50/60 text-rose-800',
    info: 'border-sky-500 bg-sky-50/60 text-sky-800',
} as const;

export function AdminNotice({ tone = 'info', children }: { tone?: keyof typeof noticeTones; children: ReactNode }) {
    return (
        <p role={tone === 'error' ? 'alert' : 'status'} className={cn('border-l-2 px-3 py-2 text-[13px] font-medium', noticeTones[tone])}>
            {children}
        </p>
    );
}

const badgeTones = {
    green: 'border-emerald-200/80 bg-emerald-50 text-emerald-700',
    amber: 'border-amber-200/80 bg-amber-50 text-amber-700',
    red: 'border-rose-200/80 bg-rose-50 text-rose-700',
    blue: 'border-blue-200/80 bg-blue-50 text-blue-700',
    grey: 'border-zinc-200 bg-zinc-100 text-zinc-600',
} as const;

export function AdminBadge({ tone = 'grey', children }: { tone?: keyof typeof badgeTones; children: ReactNode }) {
    return <span className={cn('inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold', badgeTones[tone])}>{children}</span>;
}

export function AdminEmpty({ children }: { children: ReactNode }) {
    return <p className="py-12 text-center text-[13px] text-zinc-500">{children}</p>;
}

interface AdminButtonProps extends ButtonHTMLAttributes<HTMLButtonElement> {
    variant?: 'default' | 'outline' | 'destructive';
    size?: 'default' | 'sm';
}

/** Same props as the shared Button (variant, size) so pages can swap it in, but styled like the other admin buttons. */
export function AdminButton({ variant = 'default', size = 'default', className, type = 'button', ...props }: AdminButtonProps) {
    return (
        <button
            type={type}
            className={cn(
                'inline-flex items-center justify-center gap-1.5 rounded-xl text-xs font-semibold whitespace-nowrap shadow-2xs transition-all disabled:pointer-events-none disabled:opacity-50',
                size === 'sm' ? 'px-3 py-1' : 'px-3.5 py-1.5',
                variant === 'default' && 'bg-zinc-950 text-white hover:bg-zinc-800',
                variant === 'outline' && 'border border-zinc-200/80 bg-white text-zinc-700 hover:bg-zinc-50',
                variant === 'destructive' && 'bg-rose-600 text-white hover:bg-rose-700',
                className,
            )}
            {...props}
        />
    );
}

const EMPTY_OPTION = '__empty__';

interface AdminSelectProps {
    value: string;
    onChange: (value: string) => void;
    options: { value: string; label: string }[];
    placeholder?: string;
    ariaLabel?: string;
    id?: string;
    disabled?: boolean;
    /** Narrow trigger for filter rows and table cells; default fills its container. */
    compact?: boolean;
    invalid?: boolean;
    className?: string;
}

/** The app's shadcn Select, styled like the Select on the founder detail page. An option with value '' is allowed. */
export function AdminSelect({ value, onChange, options, placeholder, ariaLabel, id, disabled, compact, invalid, className }: AdminSelectProps) {
    const hasEmpty = options.some((o) => o.value === '');
    const current = value === '' ? (hasEmpty ? EMPTY_OPTION : undefined) : value;

    return (
        <Select value={current} onValueChange={(v) => onChange(v === EMPTY_OPTION ? '' : v)} disabled={disabled}>
            <SelectTrigger
                id={id}
                aria-label={ariaLabel}
                className={cn(
                    'h-9 rounded-xl border-zinc-200 bg-white px-3 text-xs text-zinc-900 shadow-2xs focus:border-zinc-400 focus:ring-0 focus:ring-offset-0 data-[placeholder]:text-zinc-400',
                    compact ? 'w-auto min-w-[9rem]' : 'w-full',
                    invalid && 'border-rose-300',
                    className,
                )}
            >
                <SelectValue placeholder={placeholder} />
            </SelectTrigger>
            <SelectContent className="rounded-xl border-zinc-200 bg-white p-1 shadow-lg">
                {options.map((o) => (
                    <SelectItem key={o.value || EMPTY_OPTION} value={o.value === '' ? EMPTY_OPTION : o.value} className="cursor-pointer rounded-lg px-2.5 py-2 text-xs focus:bg-zinc-100">
                        {o.label}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}

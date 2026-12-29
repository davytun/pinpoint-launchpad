import { type ButtonHTMLAttributes, type ReactNode } from 'react';

import {
    AdminBadge,
    AdminCard,
    AdminNotice,
    AdminSelect,
    AdminSurface,
    adminField,
    adminLabel,
    adminLink,
    adminTableHead,
} from '@/components/admin/ui';
import { cn } from '@/lib/utils';

/**
 * The partner portal uses the admin look: sidebar shell, one white surface, small text, zinc-950 buttons. These wrappers keep the
 * partner page code unchanged and make the admin components the single source of style.
 */

export const partnerField = adminField;

export const partnerLabel = adminLabel;

export const partnerLink = adminLink;

export const partnerTableHead = adminTableHead;

interface PageProps {
    eyebrow?: string;
    title: string;
    description?: ReactNode;
    meta?: ReactNode;
    back?: { href: string; label: string };
    actions?: ReactNode;
    children: ReactNode;
}

/** The page shell. Same surface and title block as the admin screens; an eyebrow shows under the title when there is no description. */
export function PartnerPage({ eyebrow, title, description, meta, back, actions, children }: PageProps) {
    return (
        <AdminSurface
            title={title}
            subtitle={description ?? eyebrow}
            back={back}
            actions={
                meta || actions ? (
                    <>
                        {meta && <div className="flex flex-wrap items-center gap-4 text-[13px] text-zinc-500">{meta}</div>}
                        {actions}
                    </>
                ) : undefined
            }
        >
            {children}
        </AdminSurface>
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
        <AdminCard
            title={title}
            badge={badge}
            tone={tone === 'attention' ? 'attention' : 'default'}
            className={cn(tone === 'danger' && 'border-l-2 border-l-rose-500', className)}
        >
            {children}
        </AdminCard>
    );
}

export function PartnerNotice({ tone = 'info', children }: { tone?: 'success' | 'warning' | 'error' | 'info'; children: ReactNode }) {
    return <AdminNotice tone={tone}>{children}</AdminNotice>;
}

export function PartnerBadge({ tone = 'grey', children }: { tone?: 'green' | 'amber' | 'red' | 'blue' | 'grey'; children: ReactNode }) {
    return <AdminBadge tone={tone}>{children}</AdminBadge>;
}

export function PartnerEmpty({ title, children }: { title?: string; children?: ReactNode }) {
    return (
        <div className="mx-auto max-w-xl py-16 text-center">
            {title && <h2 className="text-base font-semibold text-zinc-950">{title}</h2>}
            {children && <p className="mt-2 text-[13px] leading-6 text-zinc-500">{children}</p>}
        </div>
    );
}

interface PartnerButtonProps extends ButtonHTMLAttributes<HTMLButtonElement> {
    variant?: 'default' | 'outline' | 'destructive' | 'ghost';
    size?: 'default' | 'sm';
}

/** Same props as the shared Button, styled like the admin buttons. */
export function PartnerButton({ variant = 'default', size = 'default', className, type = 'button', ...props }: PartnerButtonProps) {
    return (
        <button
            type={type}
            className={cn(
                'inline-flex items-center justify-center gap-1.5 rounded-xl text-xs font-semibold whitespace-nowrap transition-all disabled:pointer-events-none disabled:opacity-50',
                size === 'sm' ? 'px-3 py-1' : 'px-3.5 py-1.5',
                variant !== 'ghost' && 'shadow-2xs',
                variant === 'default' && 'bg-zinc-950 text-white hover:bg-zinc-800',
                variant === 'outline' && 'border border-zinc-200/80 bg-white text-zinc-700 hover:bg-zinc-50',
                variant === 'destructive' && 'bg-rose-600 text-white hover:bg-rose-700',
                variant === 'ghost' && 'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-950',
                className,
            )}
            {...props}
        />
    );
}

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

/** The app's shadcn Select, same as the admin screens. */
export function PartnerSelect(props: PartnerSelectProps) {
    return <AdminSelect {...props} />;
}

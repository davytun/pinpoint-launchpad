import { Icon } from '@iconify/react';
import { Link, router, usePage } from '@inertiajs/react';
import { Menu, X } from 'lucide-react';
import { type ReactNode, useEffect, useState } from 'react';

import { PinpointLogo } from '@/components/pinpoint-logo';
import { cn } from '@/lib/utils';

interface PartnerShared {
    name: string;
    email: string;
    role: 'firm_admin' | 'lawyer';
    firm_name: string | null;
    unread_notifications?: number;
}

interface PartnerSharedProps {
    [key: string]: unknown;
    auth?: { partner?: PartnerShared | null };
}

function initialsOf(name: string) {
    return (
        name
            .split(' ')
            .filter(Boolean)
            .map((n) => n[0])
            .join('')
            .toUpperCase()
            .slice(0, 2) || 'P'
    );
}

function SidebarContent({ partner, url, onNav }: { partner?: PartnerShared | null; url: string; onNav?: () => void }) {
    const items = [
        { label: 'Work Orders', icon: 'solar:folder-with-files-linear', href: route('partner.dashboard'), match: '/partner/dashboard', badge: 0 },
        {
            label: 'Notifications',
            icon: 'solar:bell-linear',
            href: route('partner.notifications.index'),
            match: '/partner/notifications',
            badge: partner?.unread_notifications ?? 0,
        },
        ...(partner?.role === 'firm_admin'
            ? [{ label: 'Team', icon: 'solar:users-group-rounded-linear', href: route('partner.team.index'), match: '/partner/team', badge: 0 }]
            : []),
    ];
    // Work Orders also covers the pages under a Work Order and its documents.
    const isActive = (match: string) =>
        match === '/partner/dashboard' ? url.startsWith('/partner/dashboard') || url.startsWith('/partner/work-orders') : url.startsWith(match);

    return (
        <div className="flex h-full flex-col justify-between">
            <div>
                <div className="mb-3 flex items-center gap-3 px-3.5 py-2.5">
                    <Link href={route('partner.dashboard')} onClick={onNav}>
                        <PinpointLogo height={24} />
                    </Link>
                </div>
                <p className="mb-1.5 px-4 text-[10px] font-bold tracking-[0.16em] text-zinc-400 uppercase">Partner portal</p>
                <nav className="space-y-0.5" aria-label="Partner portal">
                    {items.map((item) => (
                        <Link
                            key={item.href}
                            href={item.href}
                            onClick={onNav}
                            aria-current={isActive(item.match) ? 'page' : undefined}
                            className={cn(
                                'group flex items-center gap-3.5 rounded-xl px-4 py-2.5 text-[14px] transition-all duration-150',
                                isActive(item.match)
                                    ? 'bg-[#E3E3E6] font-semibold text-zinc-950 shadow-2xs'
                                    : 'font-medium text-zinc-600 hover:bg-[#EAEAEA]/70 hover:text-zinc-950',
                            )}
                        >
                            <Icon
                                icon={item.icon}
                                className={cn('size-5 shrink-0', isActive(item.match) ? 'text-zinc-950' : 'text-zinc-500 group-hover:text-zinc-900')}
                            />
                            <span className="flex-1 truncate tracking-tight">{item.label}</span>
                            {item.badge > 0 && (
                                <span className="ml-auto rounded-full bg-blue-600 px-2 text-[11px] font-bold text-white">
                                    {item.badge > 99 ? '99+' : item.badge}
                                </span>
                            )}
                        </Link>
                    ))}
                </nav>
            </div>

            <div className="mt-auto shrink-0 border-t border-zinc-200/60 pt-2 pb-1">
                <div className="flex items-center justify-between gap-3 rounded-2xl px-3 py-2.5">
                    <div className="flex min-w-0 items-center gap-3">
                        <div className="flex size-8.5 shrink-0 items-center justify-center rounded-full bg-zinc-950 text-xs font-bold text-white shadow-2xs">
                            {initialsOf(partner?.name ?? '')}
                        </div>
                        <div className="min-w-0">
                            <p className="truncate text-[13.5px] leading-tight font-semibold text-zinc-950">{partner?.name}</p>
                            <p className="mt-0.5 truncate text-[11px] leading-none font-medium text-zinc-400">{partner?.firm_name}</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        onClick={() => router.post(route('partner.logout'))}
                        title="Sign Out"
                        className="flex size-7.5 shrink-0 items-center justify-center rounded-lg text-zinc-400 transition-colors hover:bg-[#E1E1E4] hover:text-zinc-900"
                    >
                        <Icon icon="solar:logout-2-linear" className="size-4" />
                    </button>
                </div>
            </div>
        </div>
    );
}

/** Shell for every signed-in partner page: the same sidebar and white surface as the admin and founder screens. */
export default function PartnerLayout({ children }: { children: ReactNode }) {
    const page = usePage<PartnerSharedProps>();
    const partner = page.props.auth?.partner;
    const [open, setOpen] = useState(false);

    useEffect(() => setOpen(false), [page.url]);

    return (
        <div className="flex h-screen max-h-screen flex-col gap-3.5 overflow-hidden bg-[#F4F4F6] p-3 text-zinc-900 antialiased selection:bg-zinc-900 selection:text-white lg:flex-row lg:p-3.5">
            <aside className="no-scrollbar hidden h-full max-h-full w-72 shrink-0 flex-col justify-between overflow-hidden px-1.5 py-2 select-none lg:flex">
                <SidebarContent partner={partner} url={page.url} />
            </aside>

            {open && (
                <div className="fixed inset-0 z-50 lg:hidden" aria-modal="true">
                    <div className="absolute inset-0 bg-black/40 backdrop-blur-xs" onClick={() => setOpen(false)} />
                    <aside className="no-scrollbar absolute inset-y-0 left-0 flex w-80 flex-col border-r border-zinc-200/80 bg-[#F4F4F6] p-4 shadow-2xl">
                        <button
                            type="button"
                            onClick={() => setOpen(false)}
                            aria-label="Close menu"
                            className="absolute top-4 right-4 flex size-8 items-center justify-center rounded-xl text-zinc-400 hover:bg-zinc-200 hover:text-zinc-700"
                        >
                            <X className="size-4" />
                        </button>
                        <SidebarContent partner={partner} url={page.url} onNav={() => setOpen(false)} />
                    </aside>
                </div>
            )}

            <header className="flex h-12 shrink-0 items-center justify-between rounded-2xl bg-white px-4 shadow-xs lg:hidden">
                <button
                    type="button"
                    onClick={() => setOpen(true)}
                    aria-label="Open menu"
                    className="flex size-8 items-center justify-center rounded-lg text-zinc-600 hover:bg-zinc-100"
                >
                    <Menu className="size-5" />
                </button>
                <PinpointLogo height={20} />
                <span className="size-8" />
            </header>

            <main className="relative flex h-full max-h-full min-w-0 flex-1 flex-col">{children}</main>
        </div>
    );
}

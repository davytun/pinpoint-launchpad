import { PinpointLogo } from '@/components/pinpoint-logo';
import { cn } from '@/lib/utils';
import { Link, router, usePage } from '@inertiajs/react';
import { LogOut } from 'lucide-react';
import { type ReactNode } from 'react';

interface PartnerSharedProps {
    [key: string]: unknown;
    auth?: {
        partner?: {
            name: string;
            email: string;
            role: 'firm_admin' | 'lawyer';
            firm_name: string | null;
            unread_notifications?: number;
        } | null;
    };
}

/** Shell for every signed-in partner page: quiet header, firm and user, sign out. */
export default function PartnerLayout({ children }: { children: ReactNode }) {
    const page = usePage<PartnerSharedProps>();
    const partner = page.props.auth?.partner;
    const isActive = (match: string) => page.url.startsWith(match);
    const navItems = [
        { label: 'Work Orders', href: route('partner.dashboard'), match: '/partner/dashboard' },
        {
            label: partner?.unread_notifications ? `Notifications (${partner.unread_notifications})` : 'Notifications',
            href: route('partner.notifications.index'),
            match: '/partner/notifications',
        },
        ...(partner?.role === 'firm_admin' ? [{ label: 'Team', href: route('partner.team.index'), match: '/partner/team' }] : []),
    ];

    return (
        <div className="min-h-screen bg-stone-50 text-zinc-900 antialiased selection:bg-zinc-900 selection:text-white">
            <header className="sticky top-0 z-40 border-b border-zinc-200/80 bg-white/80 backdrop-blur-xl">
                <div className="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
                    <div className="flex items-center gap-10">
                        <Link href={route('partner.dashboard')} className="flex items-center gap-3 transition-opacity hover:opacity-80">
                            <PinpointLogo height={24} />
                            <span className="hidden h-4 w-px bg-zinc-200 sm:block" aria-hidden="true" />
                            <span className="hidden text-[13px] font-medium text-zinc-500 sm:block">Partner portal</span>
                        </Link>
                        <nav aria-label="Partner portal" className="hidden items-center gap-1.5 md:flex">
                            {navItems.map((item) => (
                                <Link
                                    key={item.href}
                                    href={item.href}
                                    aria-current={isActive(item.match) ? 'page' : undefined}
                                    className={cn(
                                        'rounded-lg px-3 py-2 text-[13px] transition-colors',
                                        isActive(item.match)
                                            ? 'bg-zinc-100 font-semibold text-zinc-950'
                                            : 'font-medium text-zinc-500 hover:bg-zinc-50 hover:text-zinc-950',
                                    )}
                                >
                                    {item.label}
                                </Link>
                            ))}
                        </nav>
                    </div>
                    <div className="flex items-center gap-4">
                        {partner ? (
                            <div className="hidden text-right leading-tight sm:block">
                                <p className="text-[13px] font-semibold text-zinc-900">{partner.name}</p>
                                <p className="text-xs text-zinc-500">{partner.firm_name}</p>
                            </div>
                        ) : null}
                        <div className="h-4 w-px bg-zinc-200" />
                        <button
                            type="button"
                            onClick={() => router.post(route('partner.logout'))}
                            className="inline-flex items-center gap-2 text-[13px] font-medium text-zinc-500 transition-colors hover:text-zinc-900"
                        >
                            <LogOut className="size-4" />
                            <span>Sign Out</span>
                        </button>
                    </div>
                </div>
                <nav aria-label="Partner portal" className="flex gap-1 overflow-x-auto border-t border-zinc-100 px-4 py-2 md:hidden">
                    {navItems.map((item) => (
                        <Link
                            key={item.href}
                            href={item.href}
                            className={cn(
                                'shrink-0 rounded-lg px-3 py-1.5 text-[13px]',
                                isActive(item.match) ? 'bg-zinc-100 font-semibold text-zinc-950' : 'font-medium text-zinc-500',
                            )}
                        >
                            {item.label}
                        </Link>
                    ))}
                </nav>
            </header>
            <main className="mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">{children}</main>
        </div>
    );
}

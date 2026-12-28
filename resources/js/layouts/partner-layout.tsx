import { PinpointLogo } from '@/components/pinpoint-logo';
import { Button } from '@/components/ui/button';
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
        <div className="min-h-screen bg-[#f4f7ff] text-zinc-950">
            <header className="border-b border-white/80 bg-white">
                <div className="mx-auto flex max-w-6xl items-center justify-between gap-4 px-6 py-4">
                    <div className="flex items-center gap-4">
                        <PinpointLogo height={22} />
                        <span className="hidden h-5 w-px bg-zinc-200 sm:block" aria-hidden="true" />
                        <span className="hidden text-sm font-semibold text-zinc-700 sm:block">Partner portal</span>
                    </div>
                    <div className="flex items-center gap-3">
                        {partner ? (
                            <div className="text-right leading-tight">
                                <p className="text-sm font-semibold text-zinc-900">{partner.name}</p>
                                <p className="text-xs text-zinc-500">{partner.firm_name}</p>
                            </div>
                        ) : null}
                        <Button variant="ghost" size="sm" onClick={() => router.post(route('partner.logout'))}>
                            <LogOut data-icon="inline-start" />
                            Sign out
                        </Button>
                    </div>
                </div>
            </header>
            <nav aria-label="Partner portal" className="border-b border-white/80 bg-white/60">
                <div className="mx-auto flex max-w-6xl gap-1 px-6">
                    {navItems.map((item) => (
                        <Link
                            key={item.href}
                            href={item.href}
                            aria-current={isActive(item.match) ? 'page' : undefined}
                            className={cn(
                                'border-b-2 px-3 py-3 text-sm font-semibold transition-colors',
                                isActive(item.match) ? 'border-[#3A54A5] text-[#3A54A5]' : 'border-transparent text-zinc-500 hover:text-zinc-900',
                            )}
                        >
                            {item.label}
                        </Link>
                    ))}
                </div>
            </nav>
            <main className="mx-auto max-w-6xl px-6 py-10">{children}</main>
        </div>
    );
}

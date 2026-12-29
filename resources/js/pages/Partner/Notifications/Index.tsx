import { Head, Link, router } from '@inertiajs/react';

import { PartnerButton, PartnerEmpty, PartnerPage, partnerLink } from '@/components/partner/ui';
import PartnerLayout from '@/layouts/partner-layout';
import { cn } from '@/lib/utils';

interface Item {
    id: string;
    title: string;
    body: string;
    url: string | null;
    read: boolean;
    at: string;
}

export default function PartnerNotifications({ notifications }: { notifications: Item[] }) {
    const unread = notifications.filter((n) => !n.read).length;

    return (
        <PartnerLayout>
            <Head title="Notifications — Partner portal" />

            <PartnerPage
                eyebrow="Partner portal"
                title="Notifications"
                description="Updates about your Work Orders, clarifications and findings."
                meta={
                    unread > 0 ? (
                        <PartnerButton
                            variant="outline"
                            size="sm"
                            onClick={() => router.post(route('partner.notifications.read-all'), {}, { preserveScroll: true })}
                        >
                            Mark all as read
                        </PartnerButton>
                    ) : (
                        <span>
                            <span className="font-semibold text-zinc-900">{notifications.length}</span> in total
                        </span>
                    )
                }
            >
                {notifications.length === 0 ? (
                    <PartnerEmpty title="Nothing here yet">Updates about your Work Orders will appear here.</PartnerEmpty>
                ) : (
                    <ul className="divide-y divide-zinc-100 overflow-hidden rounded-2xl border border-zinc-200/80 bg-white shadow-2xs">
                        {notifications.map((n) => (
                            <li key={n.id} className={cn('flex items-start justify-between gap-4 px-5 py-4', !n.read && 'bg-[#3A54A5]/[0.04]')}>
                                <div className="min-w-0">
                                    <p className="text-[13px] font-semibold text-zinc-950">
                                        {!n.read && (
                                            <span className="mr-2 inline-block size-1.5 rounded-full bg-[#3A54A5] align-middle" aria-label="Unread" />
                                        )}
                                        {n.title}
                                    </p>
                                    <p className="mt-0.5 text-[13px] text-zinc-600">{n.body}</p>
                                    <p className="mt-1 text-xs text-zinc-400">{n.at}</p>
                                </div>
                                <div className="flex shrink-0 gap-4">
                                    {n.url && (
                                        <Link
                                            href={n.url}
                                            onClick={() =>
                                                !n.read &&
                                                router.post(route('partner.notifications.read', { notification: n.id }), {}, { preserveScroll: true })
                                            }
                                            className={partnerLink}
                                        >
                                            Open
                                        </Link>
                                    )}
                                    {!n.read && (
                                        <button
                                            type="button"
                                            className="text-[13px] font-medium text-zinc-500 hover:text-zinc-900"
                                            onClick={() =>
                                                router.post(route('partner.notifications.read', { notification: n.id }), {}, { preserveScroll: true })
                                            }
                                        >
                                            Mark read
                                        </button>
                                    )}
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
            </PartnerPage>
        </PartnerLayout>
    );
}

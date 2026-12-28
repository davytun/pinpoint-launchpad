import { Head, Link, router } from '@inertiajs/react';

import { Button } from '@/components/ui/button';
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

            <div className="mx-auto max-w-3xl space-y-6">
                <div className="flex items-center justify-between gap-3">
                    <h1 className="text-2xl font-extrabold tracking-tight text-zinc-950">Notifications</h1>
                    {unread > 0 && (
                        <Button variant="outline" size="sm" onClick={() => router.post(route('partner.notifications.read-all'), {}, { preserveScroll: true })}>
                            Mark all as read
                        </Button>
                    )}
                </div>

                {notifications.length === 0 ? (
                    <p className="rounded-2xl border border-zinc-200/80 bg-white px-5 py-10 text-center text-sm text-zinc-500">Nothing here yet.</p>
                ) : (
                    <ul className="divide-y divide-zinc-100 rounded-2xl border border-zinc-200/80 bg-white">
                        {notifications.map((n) => (
                            <li key={n.id} className={cn('flex items-start justify-between gap-4 px-5 py-4', !n.read && 'bg-[#f4f7ff]')}>
                                <div className="min-w-0">
                                    <p className="text-sm font-semibold text-zinc-900">{n.title}</p>
                                    <p className="mt-0.5 text-sm text-zinc-600">{n.body}</p>
                                    <p className="mt-1 text-xs text-zinc-400">{n.at}</p>
                                </div>
                                <div className="flex shrink-0 gap-2">
                                    {n.url && (
                                        <Link
                                            href={n.url}
                                            onClick={() => !n.read && router.post(route('partner.notifications.read', { notification: n.id }), {}, { preserveScroll: true })}
                                            className="text-sm font-semibold text-[#3A54A5] hover:underline"
                                        >
                                            Open
                                        </Link>
                                    )}
                                    {!n.read && (
                                        <button
                                            type="button"
                                            className="text-sm text-zinc-500 hover:text-zinc-900"
                                            onClick={() => router.post(route('partner.notifications.read', { notification: n.id }), {}, { preserveScroll: true })}
                                        >
                                            Mark read
                                        </button>
                                    )}
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </PartnerLayout>
    );
}

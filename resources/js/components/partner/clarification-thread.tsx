import { AdminButton, AdminCard, adminField } from '@/components/admin/ui';
import { PartnerButton, PartnerCard, partnerField } from '@/components/partner/ui';
import { cn } from '@/lib/utils';
import { router, useForm } from '@inertiajs/react';
import { LoaderCircle, PauseCircle } from 'lucide-react';
import { type FormEvent, useEffect, useState } from 'react';

export interface ThreadMessage {
    id: string;
    from: 'firm' | 'pinpoint';
    author: string;
    body: string;
    at: string;
    is_information_request: boolean;
    resolved_at: string | null;
}

const stamp = (value: string) => new Date(value).toLocaleString('en-GB', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });

/**
 * The firm-to-Pinpoint thread. The same component serves both sides: the firm can mark a message as an
 * information request (pauses its clock), Pinpoint can reply and mark requests provided. Founders are never in it.
 */
export function ClarificationThread({
    messages,
    postUrl,
    resolveUrl,
    side,
    open,
    canRequest,
}: {
    messages: ThreadMessage[];
    postUrl: string;
    resolveUrl?: (id: string) => string;
    side: 'firm' | 'pinpoint';
    open: boolean;
    canRequest: boolean;
}) {
    const form = useForm({ body: '', is_information_request: false as boolean, resolve_requests: false as boolean });
    // A message you just sent shows straight away, before the server answers.
    const [pending, setPending] = useState<ThreadMessage | null>(null);
    const shown = pending ? [...messages, pending] : messages;
    const hasOpenRequest = shown.some((m) => m.is_information_request && !m.resolved_at);

    // Same live refresh as the founder messages: check for the other side's reply every few seconds while the tab is open.
    useEffect(() => {
        if (!open) return;

        const tick = () => {
            if (document.visibilityState === 'visible') router.reload({ only: ['thread'] });
        };
        const id = window.setInterval(tick, 3000);
        document.addEventListener('visibilitychange', tick);

        return () => {
            window.clearInterval(id);
            document.removeEventListener('visibilitychange', tick);
        };
    }, [open]);

    function submit(e: FormEvent) {
        e.preventDefault();
        setPending({
            id: 'pending',
            from: side,
            author: 'You',
            body: form.data.body,
            at: new Date().toISOString(),
            is_information_request: form.data.is_information_request,
            resolved_at: null,
        });
        form.post(postUrl, {
            preserveScroll: true,
            onSuccess: () => form.reset(),
            onFinish: () => setPending(null),
        });
    }

    // The same thread is shown in the partner portal and on the admin Work Order page, so it takes each side's own look.
    const Card = side === 'firm' ? PartnerCard : AdminCard;
    const Button = side === 'firm' ? PartnerButton : AdminButton;
    const fieldClass = side === 'firm' ? partnerField : adminField;

    return (
        <Card title={`Messages with ${side === 'firm' ? 'Pinpoint' : 'the firm'}`}>
            <p className="text-xs leading-relaxed text-zinc-500">
                {side === 'firm'
                    ? 'Ask Pinpoint anything about this matter. You never contact the client directly: Pinpoint obtains what you need.'
                    : 'Firm messages arrive here. Founders are not part of this thread: relay to them by hand.'}
            </p>

            {shown.length === 0 ? (
                <p className="mt-4 text-[13px] text-zinc-500">No messages yet.</p>
            ) : (
                <ul className="mt-4 space-y-3">
                    {shown.map((m) => {
                        const mine = m.from === side;

                        return (
                            <li key={m.id} className={cn('flex', mine ? 'justify-end' : 'justify-start', m.id === 'pending' && 'opacity-60')}>
                                <div
                                    className={cn(
                                        'max-w-[85%] rounded-2xl px-4 py-3 text-[13px]',
                                        mine ? 'bg-[#3A54A5] text-white' : 'bg-zinc-100 text-zinc-900',
                                    )}
                                >
                                    <p className={cn('text-[11px] font-semibold', mine ? 'text-white/70' : 'text-zinc-500')}>
                                        {m.author} · {stamp(m.at)}
                                    </p>
                                    <p className="mt-1 whitespace-pre-line">{m.body}</p>
                                    {m.is_information_request && (
                                        <p
                                            className={cn(
                                                'mt-2 flex items-center gap-1.5 text-[11px] font-bold',
                                                mine ? 'text-white/90' : 'text-[#3A54A5]',
                                            )}
                                        >
                                            <PauseCircle className="size-3.5" aria-hidden="true" />
                                            {m.resolved_at
                                                ? `Information request · provided ${stamp(m.resolved_at)}`
                                                : 'Information request · clock paused'}
                                            {side === 'pinpoint' && !m.resolved_at && resolveUrl && (
                                                <button
                                                    type="button"
                                                    onClick={() => router.post(resolveUrl(m.id), {}, { preserveScroll: true })}
                                                    className="ml-2 rounded-md bg-white px-2 py-0.5 text-[11px] font-bold text-zinc-900 shadow-xs"
                                                >
                                                    Mark provided
                                                </button>
                                            )}
                                        </p>
                                    )}
                                </div>
                            </li>
                        );
                    })}
                </ul>
            )}

            {open ? (
                <form onSubmit={submit} className="mt-4 space-y-3 border-t border-zinc-100 pt-4">
                    <textarea
                        aria-label={side === 'firm' ? 'Message to Pinpoint' : 'Reply to the firm'}
                        value={form.data.body}
                        onChange={(e) => form.setData('body', e.target.value)}
                        rows={3}
                        maxLength={2000}
                        required
                        placeholder={side === 'firm' ? 'Write to Pinpoint' : 'Write to the firm'}
                        className={fieldClass}
                    />
                    {form.errors.body && (
                        <p role="alert" className="text-xs font-semibold text-rose-600">
                            {form.errors.body}
                        </p>
                    )}
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        {side === 'firm' && canRequest ? (
                            <label className="flex items-start gap-2 text-xs text-zinc-700">
                                <input
                                    type="checkbox"
                                    checked={form.data.is_information_request}
                                    onChange={(e) => form.setData('is_information_request', e.target.checked)}
                                    className="mt-0.5 size-4 accent-[#3A54A5]"
                                />
                                <span>
                                    <span className="font-semibold">This is an information request.</span> Your turnaround clock pauses until Pinpoint
                                    provides it.
                                </span>
                            </label>
                        ) : side === 'pinpoint' && hasOpenRequest ? (
                            <label className="flex items-center gap-2 text-xs text-zinc-700">
                                <input
                                    type="checkbox"
                                    checked={form.data.resolve_requests}
                                    onChange={(e) => form.setData('resolve_requests', e.target.checked)}
                                    className="size-4 accent-[#3A54A5]"
                                />
                                <span>This reply provides the requested information (restarts the firm&apos;s clock)</span>
                            </label>
                        ) : (
                            <span />
                        )}
                        <Button type="submit" disabled={form.processing || form.data.body.trim() === ''}>
                            {form.processing && <LoaderCircle className="size-3.5 animate-spin" />}
                            Send
                        </Button>
                    </div>
                </form>
            ) : (
                <p className="mt-4 border-t border-zinc-100 pt-4 text-xs text-zinc-500">This Work Order is closed, so the thread is read-only.</p>
            )}
        </Card>
    );
}

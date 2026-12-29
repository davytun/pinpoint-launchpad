import { AdminNotice, AdminButton as Button } from '@/components/admin/ui';
import { cn } from '@/lib/utils';
import { router, useForm } from '@inertiajs/react';
import { FileText, LoaderCircle, Trash2, Upload } from 'lucide-react';
import { type FormEvent, useState } from 'react';

export interface AttachedDocument {
    id: string;
    name: string;
    category: string | null;
    size: string | null;
    page_count: number | null;
    status: 'ok' | 'needs_copy';
    error: string | null;
    has_firm_copy: boolean;
}

export interface AvailableDocument {
    id: string;
    name: string;
    category: string;
    size: string;
    is_pdf: boolean;
}

function FirmCopyForm({ orderId, attachment }: { orderId: string; attachment: AttachedDocument }) {
    const form = useForm<{ file: File | null }>({ file: null });

    function submit(e: FormEvent) {
        e.preventDefault();
        form.post(route('admin.partner-work-orders.documents.firm-copy', { partnerWorkOrder: orderId, attachment: attachment.id }), {
            preserveScroll: true,
            forceFormData: true,
            onSuccess: () => form.reset(),
        });
    }

    return (
        <form onSubmit={submit} className="mt-2 flex flex-wrap items-center gap-2">
            <input
                type="file"
                accept="application/pdf"
                aria-label={`Firm copy for ${attachment.name}`}
                onChange={(e) => form.setData('file', e.target.files?.[0] ?? null)}
                className="text-xs text-zinc-600 file:mr-3 file:rounded-lg file:border-0 file:bg-zinc-100 file:px-3 file:py-1.5 file:text-xs file:font-semibold"
            />
            <Button type="submit" size="sm" disabled={!form.data.file || form.processing}>
                {form.processing ? <LoaderCircle data-icon="inline-start" className="animate-spin" /> : <Upload data-icon="inline-start" />}
                Upload firm copy
            </Button>
            {form.errors.file && (
                <p role="alert" className="w-full text-xs font-semibold text-rose-600">
                    {form.errors.file}
                </p>
            )}
        </form>
    );
}

export function WorkOrderDocuments({
    orderId,
    isOpen,
    attached,
    available,
    accessEndsAt,
    accessOpen,
}: {
    orderId: string;
    isOpen: boolean;
    attached: AttachedDocument[];
    available: AvailableDocument[];
    accessEndsAt: string | null;
    accessOpen: boolean;
}) {
    const [selected, setSelected] = useState<string[]>([]);
    const [processing, setProcessing] = useState(false);
    const pdfs = available.filter((d) => d.is_pdf);
    const others = available.filter((d) => !d.is_pdf);

    function attach() {
        router.post(
            route('admin.partner-work-orders.documents.store', { partnerWorkOrder: orderId }),
            { document_ids: selected },
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
                onSuccess: () => setSelected([]),
            },
        );
    }

    function detach(id: string) {
        router.delete(route('admin.partner-work-orders.documents.destroy', { partnerWorkOrder: orderId, attachment: id }), { preserveScroll: true });
    }

    return (
        <section className="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-2xs">
            <div className="flex flex-wrap items-baseline justify-between gap-2">
                <h2 className="text-xs font-bold tracking-wider text-zinc-950 uppercase">Documents for the firm</h2>
                <p className="text-xs text-zinc-500">
                    {accessEndsAt
                        ? accessOpen
                            ? `Access ends ${accessEndsAt}`
                            : `Access ended ${accessEndsAt}`
                        : 'Access ends 30 days after you accept the findings'}
                </p>
            </div>
            {isOpen && attached.length === 0 && (
                <div className="mt-3">
                    <AdminNotice tone="warning">
                        No documents attached. The firm sees the document count when deciding whether to accept, so attach the client&apos;s PDFs
                        (best before issuing) or the firm will be deciding with nothing to go on.
                    </AdminNotice>
                </div>
            )}
            <p className="mt-1 text-xs leading-relaxed text-zinc-500">
                View-only, watermarked with the firm and user name, no download. The firm sees only what is attached here, and only once it has
                accepted the order.
            </p>

            {attached.length === 0 ? (
                <p className="mt-4 text-[13px] text-zinc-500">Nothing attached yet.</p>
            ) : (
                <ul className="mt-4 divide-y divide-zinc-100">
                    {attached.map((d) => (
                        <li key={d.id} className="py-3">
                            <div className="flex items-start justify-between gap-3">
                                <div className="flex min-w-0 items-start gap-3">
                                    <FileText className="mt-0.5 size-4 shrink-0 text-zinc-400" aria-hidden="true" />
                                    <div className="min-w-0">
                                        <p className="truncate text-[13px] font-semibold text-zinc-900">{d.name}</p>
                                        <p className="text-xs text-zinc-500">
                                            {[d.category, d.size, d.page_count ? `${d.page_count} ${d.page_count === 1 ? 'page' : 'pages'}` : null]
                                                .filter(Boolean)
                                                .join(' · ')}
                                        </p>
                                    </div>
                                </div>
                                <div className="flex shrink-0 items-center gap-2">
                                    <span
                                        className={cn(
                                            'rounded-full px-2.5 py-0.5 text-[11px] font-bold',
                                            d.status === 'ok' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700',
                                        )}
                                    >
                                        {d.status === 'ok' ? (d.has_firm_copy ? 'Firm copy ready' : 'Ready') : 'Needs firm copy'}
                                    </span>
                                    {isOpen && (
                                        <button
                                            aria-label={`Remove ${d.name}`}
                                            title="Remove"
                                            onClick={() => detach(d.id)}
                                            className="inline-flex size-8 items-center justify-center rounded-lg text-zinc-400 hover:bg-rose-50 hover:text-rose-600"
                                        >
                                            <Trash2 className="size-4" />
                                        </button>
                                    )}
                                </div>
                            </div>
                            {d.status === 'needs_copy' && (
                                <div className="mt-2 rounded-xl bg-amber-50 px-3 py-2.5">
                                    <p className="text-xs leading-relaxed text-amber-800">
                                        This PDF cannot be watermarked as it is{d.error ? ` (${d.error})` : ''}. Re-save it as a plain PDF and upload
                                        that copy. The firm cannot open it until then.
                                    </p>
                                    <FirmCopyForm orderId={orderId} attachment={d} />
                                </div>
                            )}
                        </li>
                    ))}
                </ul>
            )}

            {isOpen && (
                <div className="mt-5 border-t border-zinc-100 pt-5">
                    <h3 className="text-[13px] font-bold text-zinc-950">Attach from the client&apos;s uploads</h3>
                    {pdfs.length === 0 ? (
                        <p className="mt-2 text-[13px] text-zinc-500">No more PDFs available for this client.</p>
                    ) : (
                        <>
                            <ul className="mt-3 space-y-1.5">
                                {pdfs.map((d) => (
                                    <li key={d.id}>
                                        <label className="flex cursor-pointer items-center gap-3 rounded-lg px-2 py-1.5 text-[13px] hover:bg-zinc-50">
                                            <input
                                                type="checkbox"
                                                checked={selected.includes(d.id)}
                                                onChange={(e) =>
                                                    setSelected(e.target.checked ? [...selected, d.id] : selected.filter((x) => x !== d.id))
                                                }
                                                className="size-4 accent-[#3A54A5]"
                                            />
                                            <span className="min-w-0 flex-1 truncate font-medium text-zinc-900">{d.name}</span>
                                            <span className="shrink-0 text-xs text-zinc-500">
                                                {d.category} · {d.size}
                                            </span>
                                        </label>
                                    </li>
                                ))}
                            </ul>
                            <div className="mt-3 flex justify-end">
                                <Button onClick={attach} disabled={selected.length === 0 || processing}>
                                    {processing && <LoaderCircle data-icon="inline-start" className="animate-spin" />}
                                    Attach {selected.length > 0 ? `${selected.length} ` : ''}selected
                                </Button>
                            </div>
                        </>
                    )}
                    {others.length > 0 && (
                        <p className="mt-3 text-xs text-zinc-500">
                            {others.length} other file{others.length === 1 ? ' is' : 's are'} not available to firms because only PDFs can be
                            watermarked. Ask the founder for a PDF version if the firm needs{others.length === 1 ? ' it' : ' them'}.
                        </p>
                    )}
                </div>
            )}
        </section>
    );
}

import { PartnerBadge, PartnerNotice, PartnerPage } from '@/components/partner/ui';
import PartnerLayout from '@/layouts/partner-layout';
import { Head } from '@inertiajs/react';
import { LoaderCircle, ShieldAlert } from 'lucide-react';
import { type PDFDocumentProxy } from 'pdfjs-dist';
import { useEffect, useRef, useState } from 'react';

interface ShowProps {
    order: { id: string; reference: string; client: string };
    document: { id: string; name: string; category: string; page_count: number | null };
    file_url: string;
    watermark: string;
}

/**
 * View-only PDF reader. The server returns a copy already stamped with the viewer's name and firm;
 * we draw it to canvases (no browser PDF toolbar, no download or print button) and disable the obvious
 * copy routes. This deters and traces leaks. It cannot stop a screenshot or a camera.
 */
export default function PartnerDocumentShow({ order, document: doc, file_url, watermark }: ShowProps) {
    const container = useRef<HTMLDivElement>(null);
    const [state, setState] = useState<'loading' | 'ready' | 'error'>('loading');
    const [progress, setProgress] = useState(0);

    useEffect(() => {
        let cancelled = false;
        let pdf: PDFDocumentProxy | null = null;

        async function load() {
            try {
                const [pdfjs, worker] = await Promise.all([import('pdfjs-dist'), import('pdfjs-dist/build/pdf.worker.min.mjs?url')]);
                pdfjs.GlobalWorkerOptions.workerSrc = worker.default;

                const response = await fetch(file_url, { credentials: 'same-origin', headers: { Accept: 'application/pdf' }, cache: 'no-store' });
                if (!response.ok) throw new Error(String(response.status));
                const data = new Uint8Array(await response.arrayBuffer());

                pdf = await pdfjs.getDocument({ data, isEvalSupported: false, enableXfa: false }).promise;
                if (cancelled || !container.current) return;

                container.current.replaceChildren();
                const width = Math.min(container.current.clientWidth, 980);
                const ratio = Math.min(window.devicePixelRatio || 1, 2);

                for (let n = 1; n <= pdf.numPages; n++) {
                    const page = await pdf.getPage(n);
                    if (cancelled) return;
                    const base = page.getViewport({ scale: 1 });
                    const viewport = page.getViewport({ scale: (width / base.width) * ratio });

                    const canvas = window.document.createElement('canvas');
                    canvas.width = viewport.width;
                    canvas.height = viewport.height;
                    canvas.style.width = `${viewport.width / ratio}px`;
                    canvas.style.height = `${viewport.height / ratio}px`;
                    canvas.className = 'mx-auto mb-4 block max-w-full rounded-lg bg-white shadow-md';
                    canvas.setAttribute('aria-label', `Page ${n} of ${pdf.numPages}`);
                    container.current.appendChild(canvas);

                    await page.render({ canvas, viewport }).promise;
                    setProgress(n);
                }
                setState('ready');
            } catch {
                if (!cancelled) setState('error');
            }
        }

        void load();

        return () => {
            cancelled = true;
            void pdf?.destroy();
        };
    }, [file_url]);

    useEffect(() => {
        const block = (e: Event) => e.preventDefault();
        const keys = (e: KeyboardEvent) => {
            if ((e.ctrlKey || e.metaKey) && ['p', 's', 'c', 'a'].includes(e.key.toLowerCase())) e.preventDefault();
        };
        window.document.addEventListener('contextmenu', block);
        window.document.addEventListener('copy', block);
        window.document.addEventListener('dragstart', block);
        window.document.addEventListener('keydown', keys);
        return () => {
            window.document.removeEventListener('contextmenu', block);
            window.document.removeEventListener('copy', block);
            window.document.removeEventListener('dragstart', block);
            window.document.removeEventListener('keydown', keys);
        };
    }, []);

    return (
        <PartnerLayout>
            <Head title={`${doc.name} — Pinpoint partners`} />
            <style>{`@media print { body * { display: none !important; } body::before { content: 'Printing is disabled for client documents.'; display: block; padding: 2rem; font: 16px sans-serif; } }`}</style>

            <PartnerPage
                eyebrow={doc.category}
                title={doc.name}
                back={{ href: route('partner.work-orders.show', { workOrder: order.id }), label: `${order.reference} · ${order.client}` }}
                meta={
                    <PartnerBadge tone="amber">
                        <ShieldAlert className="mr-1.5 size-3.5" aria-hidden="true" />
                        Watermarked for {watermark}. Viewing is logged.
                    </PartnerBadge>
                }
            >
                {state === 'loading' && (
                    <p role="status" className="flex items-center justify-center gap-2 py-10 text-[13px] text-zinc-500">
                        <LoaderCircle className="size-4 animate-spin" aria-hidden="true" />
                        Preparing your watermarked copy{progress > 0 ? ` · page ${progress}` : ''}
                    </p>
                )}
                {state === 'error' && (
                    <PartnerNotice tone="error">
                        This document could not be opened. Try again shortly, or tell Pinpoint through your Work Order.
                    </PartnerNotice>
                )}

                <div ref={container} className="select-none" onContextMenu={(e) => e.preventDefault()} />
            </PartnerPage>
        </PartnerLayout>
    );
}

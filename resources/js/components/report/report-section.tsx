/* eslint-disable @typescript-eslint/no-explicit-any */

export interface ReportSectionData {
    key: string;
    title: string;
    source?: string;
    auto: Record<string, any>;
    text: Record<string, any>;
}

export function ReportSectionBody({ s }: { s: ReportSectionData }) {
    const a = s.auto;

    switch (s.key) {
        case 'cover':
            return (
                <p className="text-[14px] leading-relaxed text-zinc-600">
                    <span className="font-semibold text-zinc-950">{a.company}</span>
                    <span className="mx-1.5 text-zinc-300">·</span>
                    {a.date}
                    <span className="mx-1.5 text-zinc-300">·</span>
                    Overall <span className="font-mono font-semibold text-zinc-950 tabular-nums">{a.overall_score ?? '—'}</span>
                    {a.band && <span> · {a.band}</span>}
                    {a.legal_review_firm && <span className="block text-[13px] text-zinc-500">Legal review: {a.legal_review_firm}</span>}
                </p>
            );
        case 'scope':
            return (
                <p className="text-[14px] leading-relaxed text-zinc-600">
                    {a.statement} {a.jurisdictions?.length > 0 && <span className="text-zinc-500">({a.jurisdictions.join(', ')})</span>}
                </p>
            );
        case 'dimensions':
            return (
                <dl>
                    {a.length === 0 && <p className="text-[14px] text-zinc-500">No scores yet.</p>}
                    {Array.isArray(a) &&
                        a.map((d: { dimension: string; score: number; matters: number }) => (
                            <div key={d.dimension} className="flex items-center justify-between gap-4 border-b border-zinc-100 py-2.5 text-[13px] last:border-0">
                                <dt className="text-zinc-500">{d.dimension}</dt>
                                <dd className="font-mono text-[13px] font-semibold text-zinc-900 tabular-nums">{d.score}</dd>
                            </div>
                        ))}
                </dl>
            );
        case 'legal':
        case 'commercial':
            return (
                <ul className="divide-y divide-zinc-100">
                    {Array.isArray(a) && a.length === 0 && <li className="text-[14px] text-zinc-500">Nothing yet.</li>}
                    {Array.isArray(a) &&
                        a.map((r: { key: string; matter: string; market: string | null; rating_label: string; source: string; finding: string | null }) => (
                            <li key={r.key + (r.market ?? '')} className="py-3 first:pt-0">
                                <div className="flex items-baseline justify-between gap-4">
                                    <p className="text-[14px] font-semibold text-zinc-950">
                                        {r.matter}
                                        {r.market && <span className="font-normal text-zinc-400"> ({r.market})</span>}
                                    </p>
                                    <p className="shrink-0 text-[13px] font-medium text-zinc-700">{r.rating_label}</p>
                                </div>
                                <p className="mt-0.5 text-[12px] text-zinc-400">{r.source}</p>
                                {r.finding && <p className="mt-1.5 text-[14px] leading-relaxed text-zinc-600">{r.finding}</p>}
                            </li>
                        ))}
                </ul>
            );
        case 'open_matters':
            return (
                <ol className="list-decimal space-y-1.5 pl-5 text-[14px] text-zinc-700 marker:text-zinc-400">
                    {Array.isArray(a) && a.length === 0 && <li className="list-none text-zinc-500">None.</li>}
                    {Array.isArray(a) &&
                        a.map((r: { matter: string; rating_label: string }, i: number) => (
                            <li key={i}>
                                {r.matter}
                                <span className="text-zinc-500"> · {r.rating_label}</span>
                            </li>
                        ))}
                </ol>
            );
        case 'verified_profile':
            return (
                <p className="text-[14px] leading-relaxed text-zinc-600">
                    {a.eligible ? 'Eligible.' : 'Not eligible yet:'} {a.reasons?.join(' ')}
                </p>
            );
        case 'appendix':
            return (
                <ul className="list-disc space-y-1 pl-5 text-[14px] text-zinc-700 marker:text-zinc-400">
                    {Array.isArray(a) && a.length === 0 && <li className="list-none text-zinc-500">No documents.</li>}
                    {Array.isArray(a) && a.map((d: { name: string }) => <li key={d.name}>{d.name}</li>)}
                </ul>
            );
        case 'accuracy_review':
        case 'notices':
            return <p className="text-[14px] leading-relaxed text-zinc-600">{a.statement}</p>;
        default:
            return null;
    }
}

export function ReportSection({ s }: { s: ReportSectionData }) {
    return (
        <div>
            <ReportSectionBody s={s} />
            {s.key === 'summary' && (
                <p className="whitespace-pre-line text-[14px] leading-relaxed text-zinc-700">{s.text.body || <span className="text-zinc-500">Not written yet.</span>}</p>
            )}
            {s.key === 'action_plan' && (
                <ol className="list-decimal space-y-1.5 pl-5 text-[14px] text-zinc-700 marker:text-zinc-400">
                    {(s.text.items ?? []).length === 0 && <li className="list-none text-zinc-500">No actions yet.</li>}
                    {(s.text.items ?? []).map((i: string, n: number) => (
                        <li key={n}>{i}</li>
                    ))}
                </ol>
            )}
            {s.key === 'commercial' &&
                Object.entries(s.text.observations ?? {})
                    .filter(([, v]) => v)
                    .map(([k, v]) => (
                        <p key={k} className="mt-2 text-[14px] leading-relaxed text-zinc-600">
                            <span className="font-semibold text-zinc-900">{k}:</span> {String(v)}
                        </p>
                    ))}
        </div>
    );
}

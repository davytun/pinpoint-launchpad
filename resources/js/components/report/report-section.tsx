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
                <p className="text-sm text-zinc-700">
                    {a.company} · {a.date} · Overall {a.overall_score ?? '—'} {a.band ? `· ${a.band}` : ''}
                    {a.legal_review_firm && <span> · Legal review: {a.legal_review_firm}</span>}
                </p>
            );
        case 'scope':
            return (
                <p className="text-sm text-zinc-700">
                    {a.statement} {a.jurisdictions?.length > 0 && <span className="text-zinc-500">({a.jurisdictions.join(', ')})</span>}
                </p>
            );
        case 'dimensions':
            return (
                <ul className="grid gap-1 text-sm sm:grid-cols-2">
                    {a.length === 0 && <li className="text-zinc-500">No scores yet.</li>}
                    {Array.isArray(a) &&
                        a.map((d: { dimension: string; score: number; matters: number }) => (
                            <li key={d.dimension} className="flex justify-between rounded-lg bg-zinc-50 px-3 py-1.5">
                                <span>{d.dimension}</span>
                                <strong>{d.score}</strong>
                            </li>
                        ))}
                </ul>
            );
        case 'legal':
        case 'commercial':
            return (
                <ul className="space-y-2 text-sm">
                    {Array.isArray(a) && a.length === 0 && <li className="text-zinc-500">Nothing yet.</li>}
                    {Array.isArray(a) &&
                        a.map((r: { key: string; matter: string; market: string | null; rating_label: string; source: string; finding: string | null }) => (
                            <li key={r.key + (r.market ?? '')}>
                                <span className="font-semibold text-zinc-900">{r.matter}</span>
                                {r.market && <span className="text-zinc-400"> ({r.market})</span>}: {r.rating_label} <span className="text-xs text-zinc-400">{r.source}</span>
                                {r.finding && <p className="text-zinc-600">{r.finding}</p>}
                            </li>
                        ))}
                </ul>
            );
        case 'open_matters':
            return (
                <ol className="list-decimal space-y-1 pl-5 text-sm">
                    {Array.isArray(a) && a.length === 0 && <li className="list-none text-zinc-500">None.</li>}
                    {Array.isArray(a) &&
                        a.map((r: { matter: string; rating_label: string }, i: number) => (
                            <li key={i}>
                                {r.matter}: {r.rating_label}
                            </li>
                        ))}
                </ol>
            );
        case 'verified_profile':
            return (
                <p className="text-sm text-zinc-700">
                    {a.eligible ? 'Eligible.' : 'Not eligible yet:'} {a.reasons?.join(' ')}
                </p>
            );
        case 'appendix':
            return (
                <ul className="list-disc space-y-0.5 pl-5 text-sm">
                    {Array.isArray(a) && a.length === 0 && <li className="list-none text-zinc-500">No documents.</li>}
                    {Array.isArray(a) && a.map((d: { name: string }) => <li key={d.name}>{d.name}</li>)}
                </ul>
            );
        case 'accuracy_review':
        case 'notices':
            return <p className="text-sm text-zinc-700">{a.statement}</p>;
        default:
            return null;
    }
}


export function ReportSection({ s }: { s: ReportSectionData }) {
    return (
        <div>
            <ReportSectionBody s={s} />
            {s.key === 'summary' && <p className="mt-1 whitespace-pre-line text-sm text-zinc-700">{s.text.body || <span className="text-zinc-500">Not written yet.</span>}</p>}
            {s.key === 'action_plan' && (
                <ol className="list-decimal space-y-1 pl-5 text-sm text-zinc-700">
                    {(s.text.items ?? []).length === 0 && <li className="list-none text-zinc-500">No actions yet.</li>}
                    {(s.text.items ?? []).map((i: string, n: number) => (
                        <li key={n}>{i}</li>
                    ))}
                </ol>
            )}
            {s.key === 'commercial' && Object.entries(s.text.observations ?? {}).filter(([, v]) => v).map(([k, v]) => (
                <p key={k} className="mt-1 text-sm text-zinc-600">
                    <span className="font-semibold">{k}:</span> {String(v)}
                </p>
            ))}
        </div>
    );
}

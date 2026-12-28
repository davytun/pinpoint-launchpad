import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { ArrowLeft, LoaderCircle, Plus, X } from 'lucide-react';
import { type FormEvent } from 'react';

import { Button } from '@/components/ui/button';
import AdminLayout from '@/layouts/admin-layout';

interface Summary {
    stage: number;
    version: number;
    status: string;
    dimension_scores: Record<string, { score: number; matters: number; not_verified: number; red_flags: number }>;
    overall_score: number | null;
    band: string | null;
    weights_missing: boolean;
    on_hold: boolean;
}

interface PageProps {
    founder: { id: number; company: string };
    assessment: Summary;
    matters: { key: string; name: string; dimension: string; rating: string | null }[];
    extras: { label: string; rating: string }[];
    max_extras: number;
    ratings: Record<string, string>;
    sources: { source: string; count: number }[];
    editable: boolean;
}

const sourceLabels: Record<string, string> = { legal: 'Law firm findings', commercial: 'Analyst ratings', self_scan: 'Founder Self-Scan' };

export default function AssessmentShow({ founder, assessment, matters, extras, max_extras, ratings, sources, editable }: PageProps) {
    const { flash, errors } = usePage<{ flash: { success?: string }; errors: Record<string, string> }>().props;
    const form = useForm<{ ratings: Record<string, string>; extras: { label: string; rating: string }[] }>({
        ratings: Object.fromEntries(matters.map((m) => [m.key, m.rating ?? ''])),
        extras: extras.map((e) => ({ label: e.label, rating: e.rating })),
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        form.transform((data) => ({
            ...data,
            ratings: Object.fromEntries(Object.entries(data.ratings).map(([k, v]) => [k, v === '' ? null : v])),
        }));
        form.put(route('admin.founders.assessment.commercial', { founder: founder.id }), { preserveScroll: true });
    }

    return (
        <AdminLayout>
            <Head title={`Assessment ratings — ${founder.company}`} />

            <div className="mx-auto w-full max-w-3xl space-y-6 px-4 py-6 sm:px-6 lg:py-8">
                <Link
                    href={route('admin.founders.show', { founder: founder.id })}
                    className="inline-flex items-center gap-2 text-sm font-semibold text-zinc-600 hover:text-zinc-950"
                >
                    <ArrowLeft className="size-4" /> Back to {founder.company}
                </Link>

                <div>
                    <h1 className="text-2xl font-extrabold tracking-tight text-zinc-950">Assessment ratings</h1>
                    <p className="mt-1 text-sm text-zinc-600">
                        Stage {assessment.stage} · version {assessment.version} · {founder.company}
                    </p>
                </div>

                {flash?.success && (
                    <p role="status" className="rounded-xl bg-emerald-50 px-4 py-2.5 text-sm font-semibold text-emerald-700">
                        {flash.success}
                    </p>
                )}
                {errors?.general && (
                    <p role="alert" className="rounded-xl bg-rose-50 px-4 py-2.5 text-sm font-semibold text-rose-700">
                        {errors.general}
                    </p>
                )}
                {assessment.on_hold && (
                    <p role="note" className="rounded-xl bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-800">
                        This assessment is on hold.
                    </p>
                )}

                <section className="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] sm:p-6">
                    <h2 className="text-sm font-bold text-zinc-950">Where the ratings come from</h2>
                    <ul className="mt-3 grid gap-2 text-sm sm:grid-cols-3">
                        {sources.map((s) => (
                            <li key={s.source} className="rounded-xl bg-zinc-50 px-3 py-2">
                                <p className="text-xs text-zinc-500">{sourceLabels[s.source]}</p>
                                <p className="font-bold text-zinc-900">{s.count} rated</p>
                            </li>
                        ))}
                    </ul>
                    {Object.keys(assessment.dimension_scores).length > 0 && (
                        <dl className="mt-4 grid gap-2 text-sm sm:grid-cols-2">
                            {Object.entries(assessment.dimension_scores).map(([dim, d]) => (
                                <div key={dim} className="flex justify-between rounded-xl border border-zinc-100 px-3 py-2">
                                    <dt className="font-semibold text-zinc-700">{dim}</dt>
                                    <dd className="font-bold text-zinc-950">
                                        {d.score}
                                        <span className="ml-1 text-xs font-normal text-zinc-400">({d.matters})</span>
                                    </dd>
                                </div>
                            ))}
                        </dl>
                    )}
                    <p className="mt-3 text-xs text-zinc-500">
                        {assessment.weights_missing
                            ? 'No overall score yet: the dimension weights have not been saved.'
                            : `Overall ${assessment.overall_score ?? '—'}${assessment.band ? ` · ${assessment.band}` : ''}`}
                    </p>
                </section>

                <form onSubmit={submit} className="space-y-5 rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] sm:p-6">
                    <h2 className="text-sm font-bold text-zinc-950">Commercial matters</h2>
                    {matters.length === 0 && <p className="text-sm text-zinc-500">No commercial matters apply at this stage.</p>}

                    <div className="divide-y divide-zinc-100">
                        {matters.map((m) => (
                            <div key={m.key} className="flex flex-wrap items-center justify-between gap-3 py-3">
                                <div>
                                    <p className="text-sm font-semibold text-zinc-900">{m.name}</p>
                                    <p className="text-xs text-zinc-500">Feeds {m.dimension}</p>
                                </div>
                                <select
                                    aria-label={m.name}
                                    disabled={!editable}
                                    value={form.data.ratings[m.key]}
                                    onChange={(e) => form.setData('ratings', { ...form.data.ratings, [m.key]: e.target.value })}
                                    className="rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm"
                                >
                                    <option value="">Not rated</option>
                                    {Object.entries(ratings).map(([k, label]) => (
                                        <option key={k} value={k}>
                                            {label}
                                        </option>
                                    ))}
                                </select>
                            </div>
                        ))}
                    </div>

                    <div className="space-y-3">
                        <h3 className="text-sm font-bold text-zinc-950">Extra headline metrics</h3>
                        <p className="text-xs text-zinc-500">Up to {max_extras}. They feed Alignment.</p>
                        {form.data.extras.map((x, i) => (
                            <div key={i} className="flex flex-wrap items-center gap-2">
                                <input
                                    aria-label={`Metric ${i + 1} name`}
                                    value={x.label}
                                    disabled={!editable}
                                    onChange={(e) => form.setData('extras', form.data.extras.map((y, j) => (j === i ? { ...y, label: e.target.value } : y)))}
                                    className="min-w-0 flex-1 rounded-lg border border-zinc-300 px-3 py-2 text-sm"
                                    placeholder="Metric name"
                                />
                                <select
                                    aria-label={`Metric ${i + 1} rating`}
                                    value={x.rating}
                                    disabled={!editable}
                                    onChange={(e) => form.setData('extras', form.data.extras.map((y, j) => (j === i ? { ...y, rating: e.target.value } : y)))}
                                    className="rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm"
                                >
                                    {Object.entries(ratings).map(([k, label]) => (
                                        <option key={k} value={k}>
                                            {label}
                                        </option>
                                    ))}
                                </select>
                                <button
                                    type="button"
                                    aria-label="Remove metric"
                                    disabled={!editable}
                                    onClick={() => form.setData('extras', form.data.extras.filter((_, j) => j !== i))}
                                    className="rounded-md p-1.5 text-zinc-400 hover:text-zinc-900"
                                >
                                    <X className="size-4" />
                                </button>
                            </div>
                        ))}
                        {form.data.extras.length < max_extras && editable && (
                            <Button type="button" variant="outline" size="sm" onClick={() => form.setData('extras', [...form.data.extras, { label: '', rating: 'verified' }])}>
                                <Plus data-icon="inline-start" /> Add metric
                            </Button>
                        )}
                    </div>

                    {Object.keys(form.errors).length > 0 && (
                        <p role="alert" className="text-sm font-semibold text-rose-600">
                            Check the ratings and metric names, then try again.
                        </p>
                    )}

                    <div className="flex justify-end">
                        <Button type="submit" disabled={form.processing || !editable}>
                            {form.processing && <LoaderCircle data-icon="inline-start" className="animate-spin" />}
                            Save ratings
                        </Button>
                    </div>
                </form>
            </div>
        </AdminLayout>
    );
}

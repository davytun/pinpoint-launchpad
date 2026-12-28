import { Head, useForm, usePage } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { type FormEvent } from 'react';

import { Button } from '@/components/ui/button';
import AdminLayout from '@/layouts/admin-layout';
import { cn } from '@/lib/utils';

interface PageProps {
    dimensions: string[];
    weights: Record<string, number> | null;
    version: number | null;
    saved_at: string | null;
    history: { version: number; weights: Record<string, number>; saved_at: string }[];
}

export default function ScoringWeights({ dimensions, weights, version, saved_at, history }: PageProps) {
    const { flash } = usePage<{ flash: { success?: string } }>().props;
    const form = useForm<{ weights: Record<string, number | string> }>({
        weights: Object.fromEntries(dimensions.map((d) => [d, weights?.[d] ?? ''])),
    });

    const total = dimensions.reduce((sum, d) => sum + (Number(form.data.weights[d]) || 0), 0);

    function submit(e: FormEvent) {
        e.preventDefault();
        form.post(route('admin.scoring-weights.store'), { preserveScroll: true });
    }

    return (
        <AdminLayout>
            <Head title="Scoring weights" />

            <div className="mx-auto w-full max-w-3xl space-y-6 px-4 py-6 sm:px-6 lg:py-8">
                <div>
                    <h1 className="text-2xl font-extrabold tracking-tight text-zinc-950">Scoring weights</h1>
                    <p className="mt-1 text-sm text-zinc-600">
                        How much each dimension counts towards the overall score. They must add up to 100. Each save is a new version; reports keep the
                        version they were scored with.
                    </p>
                </div>

                {!weights && (
                    <p role="note" className="rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800">
                        No weights saved yet. Reports can be drafted, but they cannot be finalised until weights are saved.
                    </p>
                )}
                {flash?.success && (
                    <p role="status" className="rounded-xl bg-emerald-50 px-4 py-2.5 text-sm font-semibold text-emerald-700">
                        {flash.success}
                    </p>
                )}

                <form onSubmit={submit} className="space-y-4 rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] sm:p-6">
                    <div className="grid gap-4 sm:grid-cols-2">
                        {dimensions.map((d) => (
                            <label key={d} className="block text-sm font-semibold text-zinc-900">
                                {d}
                                <input
                                    type="number"
                                    min={0}
                                    max={100}
                                    value={form.data.weights[d]}
                                    onChange={(e) => form.setData('weights', { ...form.data.weights, [d]: e.target.value })}
                                    className="mt-1 block w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm"
                                />
                                {form.errors[`weights.${d}` as keyof typeof form.errors] && (
                                    <span role="alert" className="mt-1 block text-xs font-normal text-rose-600">
                                        {form.errors[`weights.${d}` as keyof typeof form.errors]}
                                    </span>
                                )}
                            </label>
                        ))}
                    </div>

                    {form.errors.weights && (
                        <p role="alert" className="text-sm font-semibold text-rose-600">
                            {form.errors.weights}
                        </p>
                    )}

                    <div className="flex items-center justify-between gap-3">
                        <p className={cn('text-sm font-bold', total === 100 ? 'text-emerald-700' : 'text-zinc-500')}>Total: {total} / 100</p>
                        <Button type="submit" disabled={form.processing || total !== 100}>
                            {form.processing && <LoaderCircle data-icon="inline-start" className="animate-spin" />}
                            Save weights
                        </Button>
                    </div>
                </form>

                {history.length > 0 && (
                    <section className="rounded-2xl border border-zinc-200/80 bg-white p-5 sm:p-6">
                        <h2 className="text-sm font-bold text-zinc-950">Versions</h2>
                        <ul className="mt-3 divide-y divide-zinc-100 text-sm">
                            {history.map((h) => (
                                <li key={h.version} className="py-2">
                                    <span className="font-semibold">Version {h.version}</span>
                                    {h.version === version && <span className="ml-2 text-xs font-bold text-emerald-700">Active</span>}
                                    <span className="ml-2 text-zinc-500">{h.saved_at}</span>
                                    <p className="mt-0.5 text-xs text-zinc-500">{Object.entries(h.weights).map(([k, v]) => `${k} ${v}`).join(' · ')}</p>
                                </li>
                            ))}
                        </ul>
                        {saved_at && <p className="mt-2 text-xs text-zinc-400">Active version saved {saved_at}.</p>}
                    </section>
                )}
            </div>
        </AdminLayout>
    );
}

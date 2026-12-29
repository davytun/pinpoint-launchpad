import { Head, useForm, usePage } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { type FormEvent } from 'react';

import { AdminBadge, AdminButton as Button, AdminCard, AdminNotice, AdminSurface, adminField, adminLabel } from '@/components/admin/ui';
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

            <AdminSurface
                title="Scoring weights"
                subtitle="How much each dimension counts towards the overall score. They must add up to 100. Each save is a new version; reports keep the version they were scored with."
                actions={version ? <AdminBadge tone="green">Version {version} active</AdminBadge> : undefined}
            >
                {!weights && <AdminNotice tone="warning">No weights saved yet. Reports can be drafted, but they cannot be finalised until weights are saved.</AdminNotice>}
                {flash?.success && <AdminNotice tone="success">{flash.success}</AdminNotice>}

                <AdminCard title="Dimension weights">
                    <form onSubmit={submit} className="space-y-4">
                        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            {dimensions.map((d) => (
                                <div key={d}>
                                    <label htmlFor={`w-${d}`} className={adminLabel}>
                                        {d}
                                    </label>
                                    <input
                                        id={`w-${d}`}
                                        type="number"
                                        min={0}
                                        max={100}
                                        value={form.data.weights[d]}
                                        onChange={(e) => form.setData('weights', { ...form.data.weights, [d]: e.target.value })}
                                        className={adminField}
                                    />
                                    {form.errors[`weights.${d}` as keyof typeof form.errors] && (
                                        <span role="alert" className="mt-1 block text-[11px] font-semibold text-rose-600">
                                            {form.errors[`weights.${d}` as keyof typeof form.errors]}
                                        </span>
                                    )}
                                </div>
                            ))}
                        </div>

                        {form.errors.weights && (
                            <p role="alert" className="text-xs font-semibold text-rose-600">
                                {form.errors.weights}
                            </p>
                        )}

                        <div className="flex items-center justify-between gap-3 border-t border-zinc-100 pt-4">
                            <p className={cn('text-xs font-bold', total === 100 ? 'text-emerald-700' : 'text-zinc-500')}>Total: {total} / 100</p>
                            <Button type="submit" disabled={form.processing || total !== 100}>
                                {form.processing && <LoaderCircle className="size-3.5 animate-spin" />}
                                Save weights
                            </Button>
                        </div>
                    </form>
                </AdminCard>

                {history.length > 0 && (
                    <AdminCard title="Versions">
                        <ul className="divide-y divide-zinc-100 text-xs">
                            {history.map((h) => (
                                <li key={h.version} className="py-2.5">
                                    <span className="font-semibold text-zinc-950">Version {h.version}</span>
                                    {h.version === version && <span className="ml-2 font-bold text-emerald-700">Active</span>}
                                    <span className="ml-2 text-zinc-500">{h.saved_at}</span>
                                    <p className="mt-0.5 text-zinc-500">
                                        {Object.entries(h.weights)
                                            .map(([k, v]) => `${k} ${v}`)
                                            .join(' · ')}
                                    </p>
                                </li>
                            ))}
                        </ul>
                        {saved_at && <p className="mt-2 text-[11px] text-zinc-400">Active version saved {saved_at}.</p>}
                    </AdminCard>
                )}
            </AdminSurface>
        </AdminLayout>
    );
}

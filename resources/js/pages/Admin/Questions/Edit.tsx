import { AdminSelect } from '@/components/admin/ui';
import AdminLayout from '@/layouts/admin-layout';
import { cn } from '@/lib/utils';
import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';

// ─── Types ─────────────────────────────────────────────────────────────────────

interface Question {
    id: number;
    order: number;
    pillar: string;
    question_text: string;
    sub_text: string | null;
    points: number;
    is_active: boolean;
    options: { letter: string; text: string; assessment_rating?: string | null }[] | null;
}

interface PageProps {
    question: Question;
    can_map_scores: boolean;
}

const SCORE_CHOICES = [
    { value: '', label: 'Automatic (by rank)' },
    { value: 'verified', label: 'Verified (100)' },
    { value: 'minor_gap', label: 'Minor gap (65)' },
    { value: 'material_gap', label: 'Material gap (25)' },
];

// ─── Page ───────────────────────────────────────────────────────────────────────

export default function AdminQuestionsEdit({ question, can_map_scores }: PageProps) {
    const form = useForm({
        question_text: question.question_text,
        sub_text: question.sub_text ?? '',
        points: question.points,
        is_active: question.is_active,
        score_map: Object.fromEntries((question.options ?? []).map((o) => [o.letter, o.assessment_rating ?? ''])) as Record<string, string>,
    });

    function submit(e: React.FormEvent) {
        e.preventDefault();
        form.patch(route('admin.questions.update', question.id));
    }

    const inputClass =
        'w-full rounded-xl border border-zinc-200 bg-white px-4 py-3 text-sm text-zinc-955 placeholder:text-zinc-400 focus:border-[#3A54A5]/60 focus:ring-2 focus:ring-[#3A54A5]/10 focus:outline-none shadow-xs transition-colors';

    return (
        <AdminLayout>
            <Head title={`Edit Q${question.order} — Admin`} />

            <div className="px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <div className="mx-auto max-w-2xl">
                    {/* Back link */}
                    <Link
                        href={route('admin.questions.index')}
                        className="text-zinc-555 hover:text-zinc-955 mb-8 inline-flex items-center gap-1.5 text-xs font-bold transition-colors"
                    >
                        <ArrowLeft className="size-4" /> Back to Questions
                    </Link>

                    {/* Header */}
                    <div className="animate-fade-in mb-8">
                        <p className="mb-0.5 text-[11px] font-bold tracking-[0.2em] text-zinc-500 uppercase">Admin · Question {question.order}</p>
                        <h1 className="text-2xl font-extrabold text-zinc-950">Edit Question</h1>
                        <p className="text-zinc-555 mt-1 text-sm font-semibold capitalize">Pillar: {question.pillar}</p>
                    </div>

                    {/* Form card */}
                    <div className="animate-fade-in rounded-2xl border border-white/80 bg-white/30 p-7 shadow-[0_8px_30px_rgba(0,0,0,0.025)] backdrop-blur-md">
                        <form onSubmit={submit} noValidate className="space-y-6">
                            {/* question_text */}
                            <div className="space-y-1.5">
                                <label htmlFor="question_text" className="block text-[11px] font-bold tracking-[0.18em] text-zinc-500 uppercase">
                                    Question Text
                                </label>
                                <textarea
                                    id="question_text"
                                    rows={3}
                                    value={form.data.question_text}
                                    onChange={(e) => form.setData('question_text', e.target.value)}
                                    className={`${inputClass} resize-y leading-relaxed`}
                                />
                                {form.errors.question_text && <p className="text-xs font-semibold text-rose-600">{form.errors.question_text}</p>}
                            </div>

                            {/* sub_text */}
                            <div className="space-y-1.5">
                                <label htmlFor="sub_text" className="block text-[11px] font-bold tracking-[0.18em] text-zinc-500 uppercase">
                                    Sub Text <span className="font-normal tracking-normal text-zinc-400 normal-case">optional</span>
                                </label>
                                <input
                                    id="sub_text"
                                    type="text"
                                    value={form.data.sub_text}
                                    onChange={(e) => form.setData('sub_text', e.target.value)}
                                    placeholder="Clarifying context shown below the question"
                                    className={inputClass}
                                />
                                {form.errors.sub_text && <p className="text-xs font-semibold text-rose-600">{form.errors.sub_text}</p>}
                            </div>

                            {/* points */}
                            <div className="space-y-1.5">
                                <label htmlFor="points" className="block text-[11px] font-bold tracking-[0.18em] text-zinc-500 uppercase">
                                    Points <span className="font-normal tracking-normal text-zinc-400 normal-case">(1–20)</span>
                                </label>
                                <input
                                    id="points"
                                    type="number"
                                    min={1}
                                    max={20}
                                    value={form.data.points}
                                    onChange={(e) => form.setData('points', parseInt(e.target.value, 10) || 1)}
                                    className={`${inputClass} w-28 tabular-nums`}
                                />
                                {form.errors.points && <p className="text-xs font-semibold text-rose-600">{form.errors.points}</p>}
                            </div>

                            {/* is_active toggle */}
                            <div className="flex items-center justify-between rounded-xl border border-zinc-200 bg-zinc-50/50 px-4 py-3.5 shadow-xs">
                                <div>
                                    <p className="text-sm font-bold text-zinc-900">Active</p>
                                    <p className="text-xs font-medium text-zinc-500">Inactive questions are hidden from the diagnostic</p>
                                </div>
                                <button
                                    type="button"
                                    role="switch"
                                    aria-checked={form.data.is_active}
                                    onClick={() => form.setData('is_active', !form.data.is_active)}
                                    className={cn(
                                        'relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors duration-200 focus:outline-none',
                                        form.data.is_active ? 'bg-emerald-600' : 'bg-zinc-200',
                                    )}
                                >
                                    <span
                                        className={cn(
                                            'inline-block h-5 w-5 rounded-full bg-white shadow transition-transform duration-200',
                                            form.data.is_active ? 'translate-x-5' : 'translate-x-0.5',
                                        )}
                                    />
                                </button>
                            </div>

                            {can_map_scores && (question.options ?? []).length > 0 && (
                                <div className="space-y-3">
                                    <div>
                                        <p className="text-sm font-bold text-zinc-900">Self-Scan score</p>
                                        <p className="text-xs font-medium text-zinc-500">
                                            The rating each answer earns in a paid assessment. Automatic uses the answer&apos;s rank (best 100, next
                                            65, rest 25).
                                        </p>
                                    </div>
                                    {(question.options ?? []).map((o) => (
                                        <div key={o.letter} className="grid items-center gap-3 sm:grid-cols-[1fr_12rem]">
                                            <p className="text-[13px] text-zinc-700">
                                                <span className="font-bold">{o.letter}.</span> {o.text}
                                            </p>
                                            <AdminSelect
                                                ariaLabel={`Self-Scan score for answer ${o.letter}`}
                                                value={form.data.score_map[o.letter] ?? ''}
                                                onChange={(v) => form.setData('score_map', { ...form.data.score_map, [o.letter]: v })}
                                                options={SCORE_CHOICES}
                                            />
                                        </div>
                                    ))}
                                </div>
                            )}

                            {/* Divider */}
                            <div className="h-px bg-zinc-200" />

                            {/* Save */}
                            <div className="flex items-center justify-between">
                                <Link
                                    href={route('admin.questions.index')}
                                    className="text-zinc-550 text-sm font-bold transition-colors hover:text-zinc-950"
                                >
                                    Cancel
                                </Link>

                                <button
                                    type="submit"
                                    disabled={form.processing}
                                    className="flex items-center gap-2 rounded-xl bg-[#3A54A5] px-6 py-2.5 text-sm font-bold text-white shadow-md shadow-[#3A54A5]/20 transition-all duration-150 hover:bg-[#2D4182] hover:shadow-lg disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    {form.processing ? (
                                        <>
                                            <span className="h-4 w-4 animate-spin rounded-full border-2 border-white/20 border-t-white" />
                                            Saving…
                                        </>
                                    ) : (
                                        'Save Changes'
                                    )}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </AdminLayout>
    );
}

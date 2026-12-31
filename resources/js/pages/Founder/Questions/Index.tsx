import { Icon } from '@iconify/react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';

import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import FounderLayout from '@/layouts/founder-layout';
import { cn } from '@/lib/utils';

interface Topic {
    key: string;
    name: string;
    dimension: string;
    questions: { key: string; text: string }[];
}

interface PageProps {
    founder: { id: string; full_name?: string | null; company_name?: string | null; email?: string };
    topics: Topic[];
    answers: Record<string, string>;
    locked: boolean;
    submitted_at: string | null;
    documents_submitted: boolean;
    next_step: string | null;
    [key: string]: unknown;
}

const MAX_LENGTH = 5000;
const darkButton =
    'inline-flex min-h-9 items-center gap-1.5 rounded-xl bg-zinc-950 px-4 text-[13px] font-semibold text-white shadow-2xs transition-colors hover:bg-zinc-800 disabled:opacity-50';

/** Saves outside Inertia (and with keepalive) so a save survives the founder moving to another page. */
async function putAnswers(answers: Record<string, string>): Promise<void> {
    const xsrf = document.cookie
        .split('; ')
        .find((c) => c.startsWith('XSRF-TOKEN='))
        ?.slice('XSRF-TOKEN='.length);

    const response = await fetch(route('founder.questions.update'), {
        method: 'PUT',
        keepalive: true,
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(xsrf ?? '') },
        body: JSON.stringify({ answers }),
    });

    if (!response.ok) {
        const body = await response.json().catch(() => null);
        throw new Error(response.status === 422 && body?.message ? body.message : 'Your last answer was not saved. Check your connection.');
    }
}

export default function FounderQuestions({ founder, topics, answers, locked, submitted_at, documents_submitted, next_step }: PageProps) {
    const { errors } = usePage<{ errors: Record<string, string> }>().props;
    const [values, setValues] = useState<Record<string, string>>(answers);
    const [saveState, setSaveState] = useState<'idle' | 'saving' | 'saved'>('idle');
    const [saveError, setSaveError] = useState<string | null>(null);
    const [submitting, setSubmitting] = useState(false);

    const left = (topic: Topic) => topic.questions.filter((q) => !(values[q.key] ?? '').trim()).length;

    // Open on the first topic that still has a question to answer.
    const [current, setCurrent] = useState(() =>
        locked
            ? 0
            : Math.max(
                  topics.findIndex((t) => t.questions.some((q) => !answers[q.key])),
                  0,
              ),
    );

    // Answers typed but not saved yet. Saves run one after another so an older one can never land last.
    const dirty = useRef<Record<string, string>>({});
    const queue = useRef<Promise<boolean>>(Promise.resolve(true));
    const timer = useRef<ReturnType<typeof setTimeout> | undefined>(undefined);
    const scroller = useRef<HTMLDivElement>(null);

    const flush = useCallback((): Promise<boolean> => {
        clearTimeout(timer.current);
        queue.current = queue.current.then(async () => {
            const batch = dirty.current;
            if (Object.keys(batch).length === 0) return true;

            dirty.current = {};
            setSaveState('saving');
            try {
                await putAnswers(batch);
                setSaveError(null);
                setSaveState('saved');
                return true;
            } catch (e) {
                dirty.current = { ...batch, ...dirty.current };
                setSaveError(e instanceof Error ? e.message : 'Your last answer was not saved.');
                setSaveState('idle');
                return false;
            }
        });
        return queue.current;
    }, []);

    // The browser's Back button restores old page props, so ask for the saved answers again, keeping anything typed since.
    useEffect(() => {
        // After a tick: on a full page load Inertia's router is not ready until the first effects have run.
        const id = setTimeout(() => router.reload({ only: ['answers', 'locked', 'submitted_at', 'documents_submitted', 'next_step'] }), 0);
        return () => clearTimeout(id);
    }, []);
    useEffect(() => {
        setValues((v) => (Object.keys(dirty.current).length ? { ...v, ...answers, ...dirty.current } : { ...answers }));
    }, [answers]);

    useEffect(() => {
        const warn = (e: BeforeUnloadEvent) => {
            if (Object.keys(dirty.current).length > 0) {
                void flush();
                e.preventDefault();
            }
        };
        window.addEventListener('beforeunload', warn);
        return () => {
            window.removeEventListener('beforeunload', warn);
            void flush();
        };
    }, [flush]);

    function change(key: string, value: string) {
        setValues((v) => ({ ...v, [key]: value }));
        dirty.current[key] = value;
        setSaveState('idle');
        clearTimeout(timer.current);
        timer.current = setTimeout(() => void flush(), 1200);
    }

    function goTo(index: number) {
        void flush();
        setCurrent(index);
        scroller.current?.scrollTo({ top: 0 });
    }

    async function submit() {
        setSubmitting(true);
        if (!(await flush())) {
            setSubmitting(false);
            return;
        }
        router.post(route('founder.questions.submit'), {}, { onFinish: () => setSubmitting(false) });
    }

    const total = topics.reduce((n, t) => n + t.questions.length, 0);
    const remaining = topics.reduce((n, t) => n + left(t), 0);
    const done = total - remaining;
    const topic = topics[current] ?? topics[0];
    const firstOpen = topics.findIndex((t) => left(t) > 0);

    return (
        <FounderLayout founder={founder}>
            <Head title="Questions — Pinpoint" />

            <div className="flex h-full max-h-full min-w-0 flex-1 flex-col overflow-hidden">
                <div className="mb-6 flex shrink-0 items-start justify-between gap-4 border-b border-zinc-100 pb-4">
                    <div>
                        <h1 className="text-xl font-bold tracking-tight text-zinc-950 sm:text-2xl">Questions</h1>
                        <p className="mt-1 max-w-md text-xs leading-relaxed text-zinc-400">
                            {locked
                                ? 'These are your answers for the assessment.'
                                : 'Answer in your own words. Your answers save as you type, so you can stop and come back.'}
                        </p>
                    </div>
                    <div className="flex shrink-0 items-center gap-3">
                        <div className="text-right">
                            <p className="text-[10px] font-bold tracking-wider text-zinc-400 uppercase">Answered</p>
                            <p className="text-[13px] font-semibold text-zinc-950 tabular-nums">
                                {done} <span className="text-zinc-400">/ {total}</span>
                            </p>
                        </div>
                        <div
                            className="hidden h-1.5 w-24 overflow-hidden rounded-full bg-zinc-200 sm:block"
                            role="progressbar"
                            aria-label="Questions answered"
                            aria-valuenow={done}
                            aria-valuemin={0}
                            aria-valuemax={total}
                        >
                            <div
                                className={cn('h-full rounded-full transition-all duration-500', remaining === 0 ? 'bg-emerald-500' : 'bg-[#3A54A5]')}
                                style={{ width: `${Math.round((done / total) * 100)}%` }}
                            />
                        </div>
                    </div>
                </div>

                <div className="flex min-h-0 flex-1 gap-8">
                    <nav aria-label="Topics" className="no-scrollbar hidden w-60 shrink-0 overflow-y-auto pb-6 lg:block">
                        {topics.map((t, i) => (
                            <div key={t.key}>
                                {t.dimension !== topics[i - 1]?.dimension && (
                                    <p className={cn('px-3 pb-1 text-[10px] font-bold tracking-wider text-zinc-400 uppercase', i > 0 && 'pt-4')}>
                                        {t.dimension}
                                    </p>
                                )}
                                <button
                                    type="button"
                                    onClick={() => goTo(i)}
                                    aria-current={i === current ? 'step' : undefined}
                                    className={cn(
                                        'flex w-full items-center justify-between gap-2 rounded-xl px-3 py-2 text-left text-[13px] transition-colors',
                                        i === current ? 'bg-zinc-100 font-semibold text-zinc-950' : 'text-zinc-600 hover:bg-zinc-50',
                                    )}
                                >
                                    <span>{t.name}</span>
                                    {left(t) === 0 ? (
                                        <Icon icon="solar:check-circle-bold" className="size-4 shrink-0 text-emerald-600" aria-label="Answered" />
                                    ) : (
                                        <span className="shrink-0 text-xs text-zinc-400 tabular-nums">
                                            {t.questions.length - left(t)}/{t.questions.length}
                                        </span>
                                    )}
                                </button>
                            </div>
                        ))}
                    </nav>

                    <div ref={scroller} className="no-scrollbar min-h-0 min-w-0 flex-1 space-y-5 overflow-y-auto pr-1 pb-6">
                        {!locked && documents_submitted && remaining > 0 && (
                            <div className="flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4">
                                <Icon icon="solar:check-circle-bold" className="mt-0.5 size-[18px] shrink-0 text-emerald-600" />
                                <p className="text-[13px] font-semibold text-emerald-800">Documents submitted. Now answer these questions.</p>
                            </div>
                        )}

                        {submitted_at && next_step && (
                            <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-zinc-200/80 bg-[#FAFBFD] p-4 shadow-2xs">
                                <div>
                                    <p className="text-[10px] font-bold tracking-wider text-zinc-400 uppercase">Next up</p>
                                    <p className="text-[13px] font-semibold text-zinc-950">
                                        {next_step === 'submit_documents'
                                            ? 'Answers submitted. Now submit your documents.'
                                            : 'Answers submitted. Now upload your documents.'}
                                    </p>
                                    <p className="mt-0.5 text-xs leading-relaxed text-zinc-500">
                                        Your analyst starts once your documents and your answers are both in.
                                    </p>
                                </div>
                                <Link href={route('founder.documents.index')} className={darkButton}>
                                    Go to Documents
                                    <Icon icon="solar:arrow-right-linear" className="size-4" />
                                </Link>
                            </div>
                        )}

                        {submitted_at && !next_step && (
                            <div className="flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4">
                                <Icon icon="solar:check-circle-bold" className="mt-0.5 size-[18px] shrink-0 text-emerald-600" />
                                <div>
                                    <p className="text-[13px] font-semibold text-emerald-800">
                                        All done. Your analyst will review everything and message you if anything is missing.
                                    </p>
                                    <p className="mt-0.5 text-xs leading-relaxed text-emerald-700">
                                        Submitted on {submitted_at}. If you need to correct something, tell your analyst in Messages.
                                    </p>
                                </div>
                            </div>
                        )}

                        {!locked && remaining === 0 && (
                            <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-zinc-200/80 bg-[#FAFBFD] p-4 shadow-2xs">
                                <div>
                                    <p className="text-[10px] font-bold tracking-wider text-zinc-400 uppercase">Last step</p>
                                    <p className="text-[13px] font-semibold text-zinc-950">Every question is answered. Submit them for review.</p>
                                    <p className="mt-0.5 text-xs leading-relaxed text-zinc-500">Your answers lock after you submit.</p>
                                </div>
                                <button type="button" onClick={submit} disabled={submitting} className={darkButton}>
                                    {submitting ? 'Submitting…' : 'Submit answers'}
                                    <Icon icon="solar:arrow-right-linear" className="size-4" />
                                </button>
                            </div>
                        )}

                        {(saveError ?? errors?.answers) && (
                            <p role="alert" className="text-[13px] font-semibold text-rose-600">
                                {saveError ?? errors.answers}{' '}
                                {saveError && (
                                    <button type="button" onClick={() => void flush()} className="underline">
                                        Try again
                                    </button>
                                )}
                            </p>
                        )}

                        <div className="lg:hidden">
                            <Select value={topic.key} onValueChange={(key) => goTo(topics.findIndex((t) => t.key === key))}>
                                <SelectTrigger aria-label="Go to topic" className="h-10 w-full rounded-xl border-zinc-200 text-[13px]">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {topics.map((t) => (
                                        <SelectItem key={t.key} value={t.key} className="text-[13px]">
                                            {t.name} ({t.questions.length - left(t)}/{t.questions.length})
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>

                        <section aria-labelledby="topic-title">
                            <p className="text-[10px] font-bold tracking-wider text-zinc-400 uppercase">
                                {topic.dimension} · Topic {current + 1} of {topics.length}
                            </p>
                            <h2 id="topic-title" className="mt-1 text-base font-semibold text-zinc-950">
                                {topic.name}
                            </h2>

                            <div className="mt-4 divide-y divide-zinc-100 rounded-2xl border border-zinc-200/80 bg-white px-5 shadow-2xs">
                                {topic.questions.map((q) => (
                                    <div key={q.key} className="py-5">
                                        {locked ? (
                                            <>
                                                <p className="text-[13px] leading-relaxed font-semibold text-zinc-950">{q.text}</p>
                                                <p className="mt-2 text-[13px] leading-relaxed break-words whitespace-pre-line text-zinc-600">
                                                    {values[q.key] || 'Not answered'}
                                                </p>
                                            </>
                                        ) : (
                                            <>
                                                <label htmlFor={q.key} className="block text-[13px] leading-relaxed font-semibold text-zinc-950">
                                                    {q.text}
                                                </label>
                                                <textarea
                                                    id={q.key}
                                                    rows={3}
                                                    maxLength={MAX_LENGTH}
                                                    value={values[q.key] ?? ''}
                                                    onChange={(e) => change(q.key, e.target.value)}
                                                    onBlur={() => void flush()}
                                                    className="mt-2 block field-sizing-content min-h-20 w-full rounded-xl border border-zinc-200 bg-white px-3 py-2.5 text-[13px] leading-relaxed text-zinc-900 shadow-2xs focus:border-zinc-400 focus:ring-2 focus:ring-zinc-100 focus:outline-none"
                                                />
                                            </>
                                        )}
                                    </div>
                                ))}
                            </div>
                        </section>

                        <div className="flex items-center justify-between gap-3">
                            <button
                                type="button"
                                onClick={() => goTo(current - 1)}
                                disabled={current === 0}
                                className="min-h-9 rounded-xl border border-zinc-200 px-4 text-[13px] font-medium text-zinc-700 hover:bg-zinc-50 disabled:invisible"
                            >
                                Back
                            </button>
                            <span role="status" className="text-xs text-zinc-400">
                                {saveState === 'saving' ? 'Saving…' : saveState === 'saved' ? 'Saved' : ''}
                            </span>
                            {current < topics.length - 1 ? (
                                <button type="button" onClick={() => goTo(current + 1)} className={darkButton}>
                                    Next topic
                                    <Icon icon="solar:arrow-right-linear" className="size-4" />
                                </button>
                            ) : !locked && firstOpen !== -1 && firstOpen !== current ? (
                                <button type="button" onClick={() => goTo(firstOpen)} className={darkButton}>
                                    Go to unanswered questions
                                </button>
                            ) : (
                                <span />
                            )}
                        </div>
                    </div>
                </div>
            </div>
        </FounderLayout>
    );
}

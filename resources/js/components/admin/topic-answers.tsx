export interface QuestionnaireTopic {
    key: string;
    name: string;
    dimension: string;
    questions: { text: string; answer: string | null }[];
    notes: { verify: string[]; score: string[]; red_flags: string[] };
}

/** One questionnaire topic, closed by default: the founder's answers beside the reviewer notes. Staff pages only. */
export function TopicAnswers({ topic, label }: { topic: QuestionnaireTopic; label?: string }) {
    const answered = topic.questions.filter((q) => q.answer).length;
    const notes = [
        { title: 'Verify', items: topic.notes.verify },
        { title: 'Score guide', items: topic.notes.score },
        { title: 'Red flags', items: topic.notes.red_flags },
    ];

    return (
        <details className="w-full">
            <summary className="cursor-pointer text-[13px] font-semibold text-[#3A54A5] hover:underline">
                {label ?? topic.name}{' '}
                <span className="text-xs font-normal text-zinc-500">
                    ({answered} of {topic.questions.length} answered)
                </span>
            </summary>
            <div className="mt-2 grid gap-5 rounded-xl bg-zinc-50 p-4 text-[13px] lg:grid-cols-[3fr_2fr]">
                <dl className="min-w-0 space-y-3">
                    {topic.questions.map((q) => (
                        <div key={q.text}>
                            <dt className="font-semibold text-zinc-900">{q.text}</dt>
                            <dd className="mt-1 leading-relaxed break-words whitespace-pre-line text-zinc-600">{q.answer ?? 'Not answered yet'}</dd>
                        </div>
                    ))}
                </dl>
                <div className="space-y-3 text-xs text-zinc-600">
                    {notes.map((n) => (
                        <div key={n.title}>
                            <p className="font-semibold text-zinc-900">{n.title}</p>
                            <ul className="mt-1 list-disc space-y-1 pl-4 leading-relaxed">
                                {n.items.map((item) => (
                                    <li key={item}>{item}</li>
                                ))}
                            </ul>
                        </div>
                    ))}
                </div>
            </div>
        </details>
    );
}

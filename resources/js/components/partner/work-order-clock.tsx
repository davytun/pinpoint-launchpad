import { cn } from '@/lib/utils';

export interface Clock {
    state: 'on_track' | 'due_soon' | 'overdue' | 'paused' | 'submitted';
    target_days: number;
    days_remaining: number;
    elapsed_days: number;
    paused_days: number;
    due_at: string | null;
}

const styles: Record<Clock['state'], string> = {
    on_track: 'border-emerald-200 bg-emerald-50 text-emerald-800',
    due_soon: 'border-amber-200 bg-amber-50 text-amber-800',
    overdue: 'border-rose-200 bg-rose-50 text-rose-700',
    paused: 'border-[#3A54A5]/20 bg-[#3A54A5]/10 text-[#3A54A5]',
    submitted: 'border-zinc-200 bg-zinc-100 text-zinc-600',
};

export function clockLabel(clock: Clock): string {
    const n = Math.abs(clock.days_remaining);
    const days = `${n} day${n === 1 ? '' : 's'}`;

    switch (clock.state) {
        case 'paused':
            return 'Clock paused';
        case 'submitted':
            return 'Findings submitted';
        case 'overdue':
            return `${days} overdue`;
        default:
            return `${days} left`;
    }
}

export function ClockBadge({ clock, className }: { clock: Clock; className?: string }) {
    return (
        <span
            className={cn('inline-block rounded-full border px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap', styles[clock.state], className)}
        >
            {clockLabel(clock)}
        </span>
    );
}

/** The full explanation shown on an order page. */
export function ClockPanel({ clock }: { clock: Clock }) {
    const note =
        clock.state === 'paused'
            ? 'Paused while an information request is open. It resumes when Pinpoint provides the information.'
            : clock.state === 'submitted'
              ? 'Stopped when you submitted the findings.'
              : clock.paused_days > 0
                ? `${clock.paused_days} day${clock.paused_days === 1 ? '' : 's'} paused so far (information requests and Pinpoint review time do not count).`
                : 'Counted in calendar days from acceptance.';

    return (
        <div className="flex flex-wrap items-center gap-x-4 gap-y-1">
            <ClockBadge clock={clock} />
            <p className="text-xs text-zinc-500">
                {clock.elapsed_days} of {clock.target_days} days used. {note}
            </p>
        </div>
    );
}

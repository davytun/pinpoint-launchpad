import { cn } from '@/lib/utils';

export type WorkOrderStatus = 'held' | 'issued' | 'accepted' | 'declined' | 'cancelled';

const styles: Record<WorkOrderStatus, string> = {
    held: 'border-amber-200 bg-amber-50 text-amber-800',
    issued: 'border-[#3A54A5]/20 bg-[#3A54A5]/10 text-[#3A54A5]',
    accepted: 'border-emerald-200 bg-emerald-50 text-emerald-800',
    declined: 'border-rose-200 bg-rose-50 text-rose-700',
    cancelled: 'border-zinc-200 bg-zinc-100 text-zinc-600',
};

const labels: Record<WorkOrderStatus, string> = {
    held: 'Held',
    issued: 'Awaiting response',
    accepted: 'Accepted',
    declined: 'Declined',
    cancelled: 'Cancelled',
};

export function WorkOrderStatusBadge({ status, className }: { status: WorkOrderStatus; className?: string }) {
    return (
        <span className={cn('inline-block rounded-full border px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap', styles[status], className)}>
            {labels[status]}
        </span>
    );
}

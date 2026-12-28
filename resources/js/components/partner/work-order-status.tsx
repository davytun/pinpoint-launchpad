import { cn } from '@/lib/utils';

export type WorkOrderStatus = 'held' | 'issued' | 'accepted' | 'declined' | 'cancelled';

const styles: Record<WorkOrderStatus, string> = {
    held: 'bg-amber-50 text-amber-700',
    issued: 'bg-[#3A54A5]/10 text-[#3A54A5]',
    accepted: 'bg-emerald-50 text-emerald-700',
    declined: 'bg-rose-50 text-rose-700',
    cancelled: 'bg-zinc-100 text-zinc-500',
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
        <span className={cn('inline-block rounded-full px-2.5 py-0.5 text-[11px] font-bold whitespace-nowrap', styles[status], className)}>
            {labels[status]}
        </span>
    );
}

import { type ReactNode } from 'react';

import { adminField, adminLabel } from '@/components/admin/ui';
import { cn } from '@/lib/utils';

export const partnerFieldInput = adminField;

export function PartnerField({
    id,
    label,
    error,
    hint,
    children,
}: {
    id: string;
    label: string;
    error?: string;
    hint?: string;
    children: ReactNode;
}) {
    return (
        <div>
            <label htmlFor={id} className={adminLabel}>
                {label}
            </label>
            {children}
            {error ? (
                <p role="alert" className="mt-1.5 text-xs font-semibold text-rose-600">
                    {error}
                </p>
            ) : hint ? (
                <p className="mt-1.5 text-xs text-zinc-500">{hint}</p>
            ) : null}
        </div>
    );
}

export function RelatedPartyFields({
    isRelated,
    note,
    noteError,
    onToggle,
    onNote,
}: {
    isRelated: boolean;
    note: string;
    noteError?: string;
    onToggle: (value: boolean) => void;
    onNote: (value: string) => void;
}) {
    return (
        <div className="space-y-3 rounded-xl border border-zinc-200/80 bg-zinc-50/60 p-4">
            <label className="flex items-start gap-3 text-[13px] text-zinc-800">
                <input
                    type="checkbox"
                    checked={isRelated}
                    onChange={(e) => onToggle(e.target.checked)}
                    className="mt-0.5 size-4 rounded border-zinc-300 accent-[#3A54A5]"
                />
                <span>
                    <span className="font-semibold">Related party</span>
                    <span className="mt-0.5 block text-xs text-zinc-500">
                        The founder gets a short notice naming the firm and the relationship. Other firms are never named to the founder.
                    </span>
                </span>
            </label>
            {isRelated && (
                <div>
                    <textarea
                        value={note}
                        onChange={(e) => onNote(e.target.value)}
                        rows={3}
                        maxLength={500}
                        placeholder="Describe the relationship, as it will be told to the founder"
                        className={cn(partnerFieldInput, noteError ? 'border-rose-300' : 'border-zinc-200')}
                    />
                    {noteError && (
                        <p role="alert" className="mt-1.5 text-xs font-semibold text-rose-600">
                            {noteError}
                        </p>
                    )}
                </div>
            )}
        </div>
    );
}

import { Head, Link, useForm } from '@inertiajs/react';
import { LoaderCircle, X } from 'lucide-react';
import { type FormEvent, type KeyboardEvent, useState } from 'react';

import { AdminSurface, AdminSelect } from '@/components/admin/ui';
import { PartnerField, partnerFieldInput } from '@/components/admin/partner-firm-fields';
import AdminLayout from '@/layouts/admin-layout';
import { cn } from '@/lib/utils';

interface PageProps {
    founders: { id: string; company: string; stage: number }[];
    firms: { id: string; name: string; is_related_party: boolean }[];
    hours_guide: Record<string, number>;
    preselected_firm: string | null;
}

const stageNames: Record<number, string> = { 1: 'Stage 1 · Concept / Pre-Seed', 2: 'Stage 2 · Seed / Early Traction', 3: 'Stage 3 · Seed+ / Growth' };

export default function PartnerWorkOrdersCreate({ founders, firms, hours_guide, preselected_firm }: PageProps) {
    const { data, setData, post, processing, errors } = useForm({
        partner_firm_id: preselected_firm && firms.some((f) => f.id === preselected_firm) ? preselected_firm : '',
        founder_id: '',
        stage: 1,
        scope: '',
        jurisdictions: [] as string[],
        fee_amount: '',
        currency: 'USD',
        target_turnaround_days: '10',
    });
    const [jurisdiction, setJurisdiction] = useState('');

    const cls = (error?: string) => cn(partnerFieldInput, error ? 'border-rose-300' : 'border-zinc-200');
    const firm = firms.find((f) => f.id === data.partner_firm_id);
    // Never below the stage the client paid for: the firm would be asked to review too little.
    const paidStage = founders.find((f) => f.id === data.founder_id)?.stage ?? 1;

    function pickFounder(id: string) {
        setData((d) => ({ ...d, founder_id: id, stage: founders.find((f) => f.id === id)?.stage ?? d.stage }));
    }

    function addJurisdiction() {
        const value = jurisdiction.trim();
        if (value && !data.jurisdictions.includes(value)) setData('jurisdictions', [...data.jurisdictions, value]);
        setJurisdiction('');
    }

    function onJurisdictionKey(e: KeyboardEvent<HTMLInputElement>) {
        if (e.key === 'Enter' || e.key === ',') {
            e.preventDefault();
            addJurisdiction();
        }
    }

    function submit(e: FormEvent) {
        e.preventDefault();
        post(route('admin.partner-work-orders.store'));
    }

    return (
        <AdminLayout>
            <Head title="Issue Work Order — Admin" />

            <AdminSurface
                title="Issue Work Order"
                subtitle="One order per firm and market. At Stage 3, issue a separate order for each market."
                back={{ href: route('admin.partner-work-orders.index'), label: 'Back to Work Orders' }}
            >
                <form
                    onSubmit={submit}
                    className="space-y-5 rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-2xs"
                >
                    <div className="grid gap-5 sm:grid-cols-2">
                        <PartnerField id="wo_client" label="Client" error={errors.founder_id} hint="Paid assessments whose submission has been confirmed complete (Assessment ratings page).">
                            <AdminSelect
                                id="wo_client"
                                invalid={!!errors.founder_id}
                                value={data.founder_id}
                                onChange={pickFounder}
                                options={[{ value: '', label: 'Choose a client' }, ...founders.map((f) => ({ value: f.id, label: f.company }))]}
                            />
                        </PartnerField>
                        <PartnerField id="wo_firm" label="Partner firm" error={errors.partner_firm_id}>
                            <AdminSelect
                                id="wo_firm"
                                invalid={!!errors.partner_firm_id}
                                value={data.partner_firm_id}
                                onChange={(v) => setData('partner_firm_id', v)}
                                options={[{ value: '', label: 'Choose a firm' }, ...firms.map((f) => ({ value: f.id, label: `${f.name}${f.is_related_party ? ' (related party)' : ''}` }))]}
                            />
                        </PartnerField>
                    </div>

                    {firm?.is_related_party && (
                        <p role="note" className="border-l-2 border-amber-500 bg-amber-50/60 px-3 py-2 text-[13px] font-medium text-amber-800">
                            This firm is related to Pinpoint. The order goes to the firm straight away, and the founder gets a short notice saying so.
                        </p>
                    )}

                    <div className="grid gap-5 sm:grid-cols-2">
                        <PartnerField
                            id="wo_stage"
                            label="Stage"
                            error={errors.stage}
                            hint={`Hours guide: about ${hours_guide[String(data.stage)]}h per market.`}
                        >
                            <AdminSelect
                                id="wo_stage"
                                invalid={!!errors.stage}
                                value={String(data.stage)}
                                onChange={(v) => v && setData('stage', Number(v))}
                                options={[1, 2, 3].filter((s) => s >= paidStage).map((s) => ({ value: String(s), label: stageNames[s] }))}
                            />
                        </PartnerField>
                        <PartnerField id="wo_days" label="Target turnaround (days)" error={errors.target_turnaround_days}>
                            <input
                                id="wo_days"
                                type="number"
                                min={1}
                                max={120}
                                value={data.target_turnaround_days}
                                onChange={(e) => setData('target_turnaround_days', e.target.value)}
                                className={cls(errors.target_turnaround_days)}
                                required
                            />
                        </PartnerField>
                    </div>

                    <PartnerField id="wo_jur" label="Jurisdictions" error={errors.jurisdictions} hint="Press Enter after each one.">
                        <div className="flex flex-wrap gap-2 pb-2">
                            {data.jurisdictions.map((j) => (
                                <span
                                    key={j}
                                    className="inline-flex items-center gap-1.5 rounded-full bg-[#3A54A5]/10 px-3 py-1 text-xs font-semibold text-[#3A54A5]"
                                >
                                    {j}
                                    <button
                                        type="button"
                                        aria-label={`Remove ${j}`}
                                        onClick={() =>
                                            setData(
                                                'jurisdictions',
                                                data.jurisdictions.filter((x) => x !== j),
                                            )
                                        }
                                    >
                                        <X className="size-3" />
                                    </button>
                                </span>
                            ))}
                        </div>
                        <input
                            id="wo_jur"
                            value={jurisdiction}
                            onChange={(e) => setJurisdiction(e.target.value)}
                            onKeyDown={onJurisdictionKey}
                            onBlur={addJurisdiction}
                            placeholder="e.g. Nigeria"
                            className={cls(errors.jurisdictions)}
                        />
                    </PartnerField>

                    <PartnerField
                        id="wo_scope"
                        label="Scope"
                        error={errors.scope}
                        hint="What the firm is being asked to do and anything unusual about this client. The firm decides whether to accept from this and the stage checklist, so be specific (at least 30 characters)."
                    >
                        <textarea
                            id="wo_scope"
                            value={data.scope}
                            onChange={(e) => setData('scope', e.target.value)}
                            rows={4}
                            maxLength={2000}
                            className={cn(cls(errors.scope), 'h-auto py-2.5')}
                            required
                        />
                    </PartnerField>

                    <div className="grid gap-5 sm:grid-cols-[1fr_140px]">
                        <PartnerField id="wo_fee" label="Fee" error={errors.fee_amount}>
                            <input
                                id="wo_fee"
                                type="number"
                                min={0}
                                value={data.fee_amount}
                                onChange={(e) => setData('fee_amount', e.target.value)}
                                className={cls(errors.fee_amount)}
                                required
                            />
                        </PartnerField>
                        <PartnerField id="wo_cur" label="Currency" error={errors.currency}>
                            <AdminSelect
                                id="wo_cur"
                                invalid={!!errors.currency}
                                value={data.currency}
                                onChange={(v) => setData('currency', v)}
                                options={['USD', 'NGN', 'GBP', 'EUR'].map((c) => ({ value: c, label: c }))}
                            />
                        </PartnerField>
                    </div>

                    <div className="flex flex-col-reverse gap-3 border-t border-zinc-100 pt-5 sm:flex-row sm:justify-end">
                        <Link
                            href={route('admin.partner-work-orders.index')}
                            className="inline-flex h-11 items-center justify-center rounded-xl border border-zinc-200 bg-white px-6 text-[13px] font-semibold text-zinc-700 transition-colors hover:bg-zinc-50"
                        >
                            Cancel
                        </Link>
                        <button
                            type="submit"
                            disabled={processing}
                            className="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-[#3A54A5] px-6 text-[13px] font-bold text-white shadow-md shadow-[#3A54A5]/20 transition-colors hover:bg-[#2D4182] disabled:opacity-60"
                        >
                            {processing && <LoaderCircle className="size-4 animate-spin" />}
                            {processing ? 'Issuing…' : 'Issue Work Order'}
                        </button>
                    </div>
                </form>
            </AdminSurface>
        </AdminLayout>
    );
}

import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, LoaderCircle, X } from 'lucide-react';
import { type FormEvent, type KeyboardEvent, useState } from 'react';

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

            <div className="mx-auto w-full max-w-3xl px-4 py-6 sm:px-6 lg:py-8">
                <Link
                    href={route('admin.partner-work-orders.index')}
                    className="inline-flex items-center gap-2 text-sm font-semibold text-zinc-600 transition-colors hover:text-zinc-950"
                >
                    <ArrowLeft className="size-4" /> Back to Work Orders
                </Link>

                <div className="mt-5 mb-6">
                    <h1 className="text-2xl font-extrabold tracking-tight text-zinc-950">Issue Work Order</h1>
                    <p className="mt-1 text-sm text-zinc-600">One order per firm and market. At Stage 3, issue a separate order for each market.</p>
                </div>

                <form
                    onSubmit={submit}
                    className="space-y-5 rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] sm:p-7"
                >
                    <div className="grid gap-5 sm:grid-cols-2">
                        <PartnerField id="wo_client" label="Client" error={errors.founder_id} hint="Paid assessments only.">
                            <select
                                id="wo_client"
                                value={data.founder_id}
                                onChange={(e) => pickFounder(e.target.value)}
                                className={cls(errors.founder_id)}
                                required
                            >
                                <option value="">Choose a client</option>
                                {founders.map((f) => (
                                    <option key={f.id} value={f.id}>
                                        {f.company}
                                    </option>
                                ))}
                            </select>
                        </PartnerField>
                        <PartnerField id="wo_firm" label="Partner firm" error={errors.partner_firm_id}>
                            <select
                                id="wo_firm"
                                value={data.partner_firm_id}
                                onChange={(e) => setData('partner_firm_id', e.target.value)}
                                className={cls(errors.partner_firm_id)}
                                required
                            >
                                <option value="">Choose a firm</option>
                                {firms.map((f) => (
                                    <option key={f.id} value={f.id}>
                                        {f.name}
                                        {f.is_related_party ? ' (related party)' : ''}
                                    </option>
                                ))}
                            </select>
                        </PartnerField>
                    </div>

                    {firm?.is_related_party && (
                        <p role="note" className="rounded-xl bg-amber-50 px-4 py-3 text-xs leading-relaxed text-amber-800">
                            This firm is a related party. The order is created <strong>held</strong> and stays hidden from the firm until you release
                            it, so the founder can be told first.
                        </p>
                    )}

                    <div className="grid gap-5 sm:grid-cols-2">
                        <PartnerField
                            id="wo_stage"
                            label="Stage"
                            error={errors.stage}
                            hint={`Hours guide: about ${hours_guide[String(data.stage)]}h per market.`}
                        >
                            <select
                                id="wo_stage"
                                value={data.stage}
                                onChange={(e) => setData('stage', Number(e.target.value))}
                                className={cls(errors.stage)}
                            >
                                {[1, 2, 3].map((s) => (
                                    <option key={s} value={s}>
                                        {stageNames[s]}
                                    </option>
                                ))}
                            </select>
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
                        hint="The matters the firm should review. The stage checklist is added automatically in a later step."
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
                            <select
                                id="wo_cur"
                                value={data.currency}
                                onChange={(e) => setData('currency', e.target.value)}
                                className={cls(errors.currency)}
                            >
                                {['USD', 'NGN', 'GBP', 'EUR'].map((c) => (
                                    <option key={c}>{c}</option>
                                ))}
                            </select>
                        </PartnerField>
                    </div>

                    <div className="flex flex-col-reverse gap-3 border-t border-zinc-100 pt-5 sm:flex-row sm:justify-end">
                        <Link
                            href={route('admin.partner-work-orders.index')}
                            className="inline-flex h-11 items-center justify-center rounded-xl border border-zinc-200 bg-white px-6 text-sm font-semibold text-zinc-700 transition-colors hover:bg-zinc-50"
                        >
                            Cancel
                        </Link>
                        <button
                            type="submit"
                            disabled={processing}
                            className="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-[#3A54A5] px-6 text-sm font-bold text-white shadow-md shadow-[#3A54A5]/20 transition-colors hover:bg-[#2D4182] disabled:opacity-60"
                        >
                            {processing && <LoaderCircle className="size-4 animate-spin" />}
                            {processing ? 'Issuing…' : firm?.is_related_party ? 'Create held order' : 'Issue Work Order'}
                        </button>
                    </div>
                </form>
            </div>
        </AdminLayout>
    );
}

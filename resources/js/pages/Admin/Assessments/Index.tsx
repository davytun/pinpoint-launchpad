import { Head, router, useForm, usePage } from '@inertiajs/react';
import { Check, Copy, X } from 'lucide-react';
import { useState } from 'react';

import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AdminLayout from '@/layouts/admin-layout';
import { cn } from '@/lib/utils';

type Status = 'pending' | 'contacted' | 'replied' | 'converted';

interface Application {
    id: number;
    name: string;
    email: string;
    company: string;
    country: string;
    stage: string;
    raise_target: string;
    message: string | null;
    status: Status;
    selected_tier?: string | null;
    agreement_url?: string | null;
    created_at: string;
}

interface PaginatedApplications {
    data: Application[];
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

interface PageProps {
    applications: PaginatedApplications;
    activeStatus: 'all' | Status;
    statusCounts: Record<'all' | Status, number>;
    desk?: 'platform' | 'founder';
}

const stageLabels: Record<string, string> = {
    concept: 'Concept',
    seed: 'Seed',
    growth: 'Growth',
};

const statusLabel: Record<Status, string> = {
    pending: 'New',
    contacted: 'In review',
    replied: 'Replied',
    converted: 'Converted',
};

const filterTabs: { key: 'all' | Status; label: string }[] = [
    { key: 'all', label: 'All' },
    { key: 'pending', label: 'New' },
    { key: 'contacted', label: 'In review' },
    { key: 'replied', label: 'Replied' },
    { key: 'converted', label: 'Converted' },
];

const STAGE_FEE_COPY: Record<string, string> = {
    concept: '$600 (fixed fee)',
    seed: '$1,750 (fixed fee)',
    growth: '$3,500 for one market, plus $1,350 for each extra market (fixed fee)',
};

const TIER_OPTIONS = [
    { key: 'foundation', stage: 'Stage 01', label: 'Concept / Pre-Seed', priceLabel: '$600', usd: 600, ngn: 450000 },
    { key: 'growth', stage: 'Stage 02', label: 'Seed / Early Traction', priceLabel: '$1,750', usd: 1750, ngn: 2090000 },
    { key: 'institutional', stage: 'Stage 03', label: 'Seed+ / Growth', priceLabel: '$3,500 + $1,350/extra market', usd: 3500, ngn: 4850000 },
] as const;

function defaultTierForStage(stage: string): 'foundation' | 'growth' | 'institutional' {
    if (stage === 'growth') return 'institutional';
    if (stage === 'seed') return 'growth';
    return 'foundation';
}

function formatDate(iso: string) {
    return new Date(iso).toLocaleDateString('en-GB', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
}

export default function AssessmentsIndex({ applications, activeStatus, statusCounts, desk = 'platform' }: PageProps) {
    const { flash } = usePage<{ flash: { success?: string; error?: string; info?: string; agreement_url?: string | null } }>().props;
    const [submitting, setSubmitting] = useState<number | null>(null);
    const [copiedId, setCopiedId] = useState<string | null>(null);
    const [emailModal, setEmailModal] = useState<{ application: Application; mode: 'scope' | 'followup' } | null>(null);
    const [paymentModal, setPaymentModal] = useState<Application | null>(null);

    const emailForm = useForm({
        subject: '',
        body: '',
        amount: 500,
        currency: 'USD' as 'USD' | 'NGN',
        attach_invoice: true as boolean,
    });

    const paymentForm = useForm({
        selected_tier: 'foundation' as 'foundation' | 'growth' | 'institutional',
        currency: 'USD' as 'NGN' | 'USD',
        amount: 500,
    });

    const basePath = desk === 'founder' ? '/admin/founder/assessments' : '/admin/assessments';
    const openCount = (statusCounts.pending ?? 0) + (statusCounts.contacted ?? 0);

    function openPaymentModal(application: Application) {
        const tier = defaultTierForStage(application.stage);
        const preset = TIER_OPTIONS.find((t) => t.key === tier) ?? TIER_OPTIONS[0];
        paymentForm.setData({
            selected_tier: tier,
            currency: 'USD',
            amount: preset.usd,
        });
        paymentForm.clearErrors();
        setPaymentModal(application);
    }

    function submitPaymentModal(e: React.FormEvent) {
        e.preventDefault();
        if (!paymentModal) return;

        paymentForm.post(`${basePath}/${paymentModal.id}/payment-received`, {
            preserveScroll: true,
            onSuccess: () => setPaymentModal(null),
        });
    }

    function resendAgreement(application: Application) {
        setSubmitting(application.id);
        router.post(`${basePath}/${application.id}/resend-agreement`, {}, { preserveScroll: true, onFinish: () => setSubmitting(null) });
    }

    function copyAgreementUrl(key: string, url: string) {
        navigator.clipboard?.writeText(url);
        setCopiedId(key);
        setTimeout(() => setCopiedId((curr) => (curr === key ? null : curr)), 2000);
    }

    function setStatus(status: string) {
        router.get(basePath, status === 'all' ? {} : { status }, { preserveState: true, replace: true });
    }

    function markInReview(application: Application) {
        setSubmitting(application.id);
        router.patch(`${basePath}/${application.id}/review`, {}, { preserveScroll: true, onFinish: () => setSubmitting(null) });
    }

    function openEmailModal(application: Application, mode: 'scope' | 'followup') {
        const stage = stageLabels[application.stage] ?? application.stage;
        const fee = STAGE_FEE_COPY[application.stage] ?? 'custom quote (USD)';
        const defaultAmount = TIER_OPTIONS.find((t) => t.key === defaultTierForStage(application.stage))?.usd ?? 500;
        if (mode === 'scope') {
            emailForm.setData({
                subject: `Assessment scope, fee & invoice — ${application.company}`,
                body: `Thank you for your interest in the PARAGON Investment Assessment for ${application.company} (${stage} stage, raising ${application.raise_target}).\n\nWe have reviewed your application. The fee for your stage is ${fee}, and we have attached your invoice to this email.\n\nPlease reply once payment is made so we can send your PIA agreement and begin onboarding immediately.`,
                amount: defaultAmount,
                currency: 'USD',
                attach_invoice: true,
            });
        } else {
            emailForm.setData({
                subject: `Following up on your assessment application — ${application.company}`,
                body: `We are following up regarding your PARAGON Investment Assessment application for ${application.company} (${stage} stage, raising ${application.raise_target}).\n\nLet us know if you have any questions or would like to move forward.`,
                amount: defaultAmount,
                currency: 'USD',
                attach_invoice: false,
            });
        }
        emailForm.clearErrors();
        setEmailModal({ application, mode });
    }

    function submitEmailModal(e: React.FormEvent) {
        e.preventDefault();
        if (!emailModal) return;

        const { application, mode } = emailModal;
        const onSuccess = () => {
            setEmailModal(null);
            emailForm.reset();
        };

        if (mode === 'scope') {
            emailForm.patch(`${basePath}/${application.id}/scope-sent`, {
                preserveScroll: true,
                onSuccess,
            });
        } else {
            emailForm.post(`${basePath}/${application.id}/email`, {
                preserveScroll: true,
                onSuccess,
            });
        }
    }

    const emptyCopy =
        activeStatus === 'pending'
            ? 'No new applications right now.'
            : activeStatus === 'contacted'
              ? 'Nothing is in review.'
              : activeStatus === 'replied'
                ? 'No replies sent yet.'
                : activeStatus === 'converted'
                  ? 'No converted assessments yet.'
                  : 'No assessment applications yet.';

    return (
        <AdminLayout>
            <Head title="Assessments" />

            <div className="flex h-full min-h-0 flex-1 flex-col overflow-hidden rounded-[22px] bg-white shadow-[0_16px_36px_rgba(33,56,120,0.06)]">
                <div className="no-scrollbar flex-1 overflow-y-auto px-6 py-7 sm:px-8 lg:px-10">
                    <div className="flex flex-wrap items-end justify-between gap-4 border-b border-zinc-200 pb-5">
                        <div>
                            <h1 className="text-[1.5rem] font-semibold tracking-tight text-zinc-950">Assessments</h1>
                            <p className="mt-1 text-[13px] text-zinc-500">{openCount} open · review, then send scope and fee</p>
                        </div>
                        <div className="flex flex-wrap items-center gap-5">
                            {filterTabs.map((tab) => (
                                <button
                                    key={tab.key}
                                    type="button"
                                    onClick={() => setStatus(tab.key)}
                                    className={cn(
                                        'border-b-2 pb-1 text-[13px] font-medium transition-colors',
                                        activeStatus === tab.key
                                            ? 'border-[#3A54A5] text-zinc-950'
                                            : 'border-transparent text-zinc-500 hover:text-zinc-800',
                                    )}
                                >
                                    {tab.label}
                                    <span className="ml-1.5 tabular-nums text-zinc-400">{statusCounts[tab.key] ?? 0}</span>
                                </button>
                            ))}
                        </div>
                    </div>

                    {(flash.success || flash.error || flash.info) && (
                        <div
                            className={cn(
                                'mt-5 flex flex-wrap items-center justify-between gap-3 border-l-2 px-3 py-2 text-[13px] font-medium',
                                flash.error && 'border-rose-500 bg-rose-50/60 text-rose-800',
                                flash.success && !flash.error && 'border-emerald-500 bg-emerald-50/60 text-emerald-800',
                                flash.info && !flash.success && !flash.error && 'border-sky-500 bg-sky-50/60 text-sky-800',
                            )}
                        >
                            <span>{flash.success ?? flash.error ?? flash.info}</span>
                            {flash.agreement_url && (
                                <button
                                    type="button"
                                    onClick={() => copyAgreementUrl('flash', flash.agreement_url!)}
                                    className="inline-flex items-center gap-1.5 rounded-lg bg-white px-2.5 py-1 text-xs font-semibold text-zinc-700 ring-1 ring-zinc-200 hover:bg-zinc-50"
                                >
                                    {copiedId === 'flash' ? <Check className="size-3.5 text-emerald-600" /> : <Copy className="size-3.5" />}
                                    {copiedId === 'flash' ? 'Copied link' : 'Copy agreement link'}
                                </button>
                            )}
                        </div>
                    )}

                    <div className="mt-5 overflow-x-auto">
                        {applications.data.length === 0 ? (
                            <p className="py-16 text-center text-[13px] text-zinc-500">{emptyCopy}</p>
                        ) : (
                            <table className="w-full min-w-[760px] border-collapse text-left">
                                <thead>
                                    <tr className="border-b border-zinc-200">
                                        <th className="px-3 py-2.5 text-[10px] font-semibold tracking-[0.12em] text-zinc-400 uppercase">
                                            Company
                                        </th>
                                        <th className="px-3 py-2.5 text-[10px] font-semibold tracking-[0.12em] text-zinc-400 uppercase">
                                            Stage
                                        </th>
                                        <th className="px-3 py-2.5 text-[10px] font-semibold tracking-[0.12em] text-zinc-400 uppercase">
                                            Raise
                                        </th>
                                        <th className="px-3 py-2.5 text-[10px] font-semibold tracking-[0.12em] text-zinc-400 uppercase">
                                            Status
                                        </th>
                                        <th className="px-3 py-2.5 text-[10px] font-semibold tracking-[0.12em] text-zinc-400 uppercase">
                                            Date
                                        </th>
                                        <th className="px-3 py-2.5 text-right text-[10px] font-semibold tracking-[0.12em] text-zinc-400 uppercase">
                                            Action
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {applications.data.map((application) => {
                                        const busy = submitting === application.id;

                                        return (
                                            <tr key={application.id} className="border-b border-zinc-100 hover:bg-zinc-50/60">
                                                <td className="px-3 py-3.5 align-middle">
                                                    <p className="text-[14px] font-semibold text-zinc-950">{application.company}</p>
                                                    <p className="mt-0.5 truncate text-[12px] text-zinc-500">
                                                        {application.name} · {application.email}
                                                    </p>
                                                    <p className="mt-0.5 text-[12px] text-zinc-400">{application.country}</p>
                                                    {application.message && (
                                                        <p className="mt-1 max-w-sm text-[12px] text-zinc-500">{application.message}</p>
                                                    )}
                                                </td>
                                                <td className="px-3 py-3.5 align-middle text-[13px] text-zinc-700">
                                                    {stageLabels[application.stage] ?? application.stage}
                                                </td>
                                                <td className="px-3 py-3.5 align-middle text-[13px] text-zinc-700">{application.raise_target}</td>
                                                <td className="px-3 py-3.5 align-middle">
                                                    <span
                                                        className={cn(
                                                            'text-[13px] font-medium',
                                                            application.status === 'converted' && 'text-emerald-700',
                                                            application.status === 'replied' && 'text-sky-700',
                                                            application.status === 'contacted' && 'text-[#3A54A5]',
                                                            application.status === 'pending' && 'text-amber-700',
                                                        )}
                                                    >
                                                        {statusLabel[application.status] ?? application.status}
                                                    </span>
                                                </td>
                                                <td className="px-3 py-3.5 align-middle text-[13px] text-zinc-500">
                                                    {formatDate(application.created_at)}
                                                </td>
                                                <td className="px-3 py-3.5 align-middle text-right">
                                                    <div className="inline-flex items-center justify-end gap-2">
                                                        {application.status === 'pending' && (
                                                            <button
                                                                type="button"
                                                                disabled={busy}
                                                                onClick={() => markInReview(application)}
                                                                className="rounded-lg border border-zinc-200 bg-white px-3 py-1.5 text-[12px] font-semibold text-zinc-700 hover:bg-zinc-50 disabled:opacity-50"
                                                            >
                                                                {busy ? 'Saving…' : 'Mark in review'}
                                                            </button>
                                                        )}
                                                        {application.status === 'contacted' && (
                                                            <button
                                                                type="button"
                                                                disabled={busy}
                                                                onClick={() => openEmailModal(application, 'scope')}
                                                                className="rounded-lg bg-[#3A54A5] px-3 py-1.5 text-[12px] font-semibold text-white hover:bg-[#2D4182] disabled:opacity-50"
                                                            >
                                                                Send scope &amp; fee
                                                            </button>
                                                        )}
                                                        {application.status === 'replied' && (
                                                            <button
                                                                type="button"
                                                                disabled={busy}
                                                                onClick={() => openPaymentModal(application)}
                                                                className="rounded-lg bg-emerald-600 px-3 py-1.5 text-[12px] font-semibold text-white hover:bg-emerald-700 disabled:opacity-50"
                                                            >
                                                                Confirm payment
                                                            </button>
                                                        )}
                                                        {application.status === 'converted' && (
                                                            <>
                                                                {application.agreement_url && (
                                                                    <button
                                                                        type="button"
                                                                        onClick={() => copyAgreementUrl(`row-${application.id}`, application.agreement_url!)}
                                                                        className="inline-flex items-center gap-1 rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-[12px] font-medium text-zinc-700 hover:bg-zinc-50"
                                                                    >
                                                                        {copiedId === `row-${application.id}` ? (
                                                                            <Check className="size-3.5 text-emerald-600" />
                                                                        ) : (
                                                                            <Copy className="size-3.5" />
                                                                        )}
                                                                        {copiedId === `row-${application.id}` ? 'Copied' : 'Copy link'}
                                                                    </button>
                                                                )}
                                                                <button
                                                                    type="button"
                                                                    disabled={busy}
                                                                    onClick={() => resendAgreement(application)}
                                                                    className="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-[12px] font-semibold text-emerald-700 hover:bg-emerald-100 disabled:opacity-50"
                                                                >
                                                                    {busy ? 'Sending…' : 'Resend agreement'}
                                                                </button>
                                                            </>
                                                        )}
                                                        <button
                                                            type="button"
                                                            onClick={() => openEmailModal(application, 'followup')}
                                                            className="rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-[12px] font-medium text-zinc-600 hover:bg-zinc-50 hover:text-zinc-900"
                                                        >
                                                            Email
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        );
                                    })}
                                </tbody>
                            </table>
                        )}
                    </div>

                    {applications.last_page > 1 && (
                        <div className="mt-6 flex items-center justify-between border-t border-zinc-100 pt-4">
                            <button
                                type="button"
                                disabled={!applications.prev_page_url}
                                onClick={() => applications.prev_page_url && router.get(applications.prev_page_url)}
                                className="text-[13px] font-medium text-zinc-600 hover:text-zinc-900 disabled:opacity-40"
                            >
                                Previous
                            </button>
                            <span className="text-[12px] text-zinc-400">
                                Page {applications.current_page} of {applications.last_page}
                            </span>
                            <button
                                type="button"
                                disabled={!applications.next_page_url}
                                onClick={() => applications.next_page_url && router.get(applications.next_page_url)}
                                className="text-[13px] font-medium text-zinc-600 hover:text-zinc-900 disabled:opacity-40"
                            >
                                Next
                            </button>
                        </div>
                    )}
                </div>
            </div>

            {emailModal && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4 backdrop-blur-xs">
                    <form onSubmit={submitEmailModal} className="w-full max-w-lg rounded-2xl border border-zinc-200 bg-white p-6 shadow-xl">
                        <div className="flex items-start justify-between gap-3">
                            <div>
                                <h3 className="text-base font-bold text-zinc-950">
                                    {emailModal.mode === 'scope' ? 'Send scope & fee' : 'Email applicant'}
                                </h3>
                                <p className="mt-0.5 text-xs text-zinc-500">
                                    To: {emailModal.application.name} &lt;{emailModal.application.email}&gt;
                                </p>
                            </div>
                            <button type="button" onClick={() => setEmailModal(null)} className="text-zinc-400 hover:text-zinc-700">
                                <X className="size-5" />
                            </button>
                        </div>

                        <div className="mt-4 space-y-3">
                            <div>
                                <label className="block text-xs font-semibold text-zinc-700">Subject</label>
                                <input
                                    type="text"
                                    required
                                    value={emailForm.data.subject}
                                    onChange={(e) => emailForm.setData('subject', e.target.value)}
                                    className="mt-1 h-10 w-full rounded-xl border border-zinc-200 px-3 text-xs text-zinc-900 focus:border-[#3A54A5] focus:outline-none"
                                />
                                {emailForm.errors.subject && <p className="mt-1 text-xs text-rose-600">{emailForm.errors.subject}</p>}
                            </div>

                            <div>
                                <label className="block text-xs font-semibold text-zinc-700">Message</label>
                                <textarea
                                    rows={6}
                                    required
                                    value={emailForm.data.body}
                                    onChange={(e) => emailForm.setData('body', e.target.value)}
                                    className="mt-1 w-full rounded-xl border border-zinc-200 p-3 text-xs leading-relaxed text-zinc-900 focus:border-[#3A54A5] focus:outline-none"
                                />
                                {emailForm.errors.body && <p className="mt-1 text-xs text-rose-600">{emailForm.errors.body}</p>}
                            </div>

                            {emailModal.mode === 'scope' && (
                                <div className="space-y-3 rounded-xl border border-zinc-200 bg-zinc-50/70 p-3.5">
                                    <label className="flex cursor-pointer items-center gap-2 text-xs font-semibold text-zinc-800">
                                        <input
                                            type="checkbox"
                                            checked={emailForm.data.attach_invoice}
                                            onChange={(e) => emailForm.setData('attach_invoice', e.target.checked)}
                                            className="size-4 rounded border-zinc-300 text-[#3A54A5] focus:ring-[#3A54A5]"
                                        />
                                        <span>Attach PDF invoice automatically</span>
                                    </label>
                                    {emailForm.data.attach_invoice && (
                                        <div className="flex items-center gap-2">
                                            <span className="rounded-lg border border-zinc-200 bg-white px-2.5 py-2 text-xs font-semibold text-zinc-600">
                                                USD ($)
                                            </span>
                                            <input
                                                type="number"
                                                min={1}
                                                required
                                                value={emailForm.data.amount}
                                                onChange={(e) => emailForm.setData('amount', Number(e.target.value))}
                                                className="h-9 flex-1 rounded-lg border border-zinc-200 bg-white px-3 text-xs font-semibold text-zinc-900 focus:border-[#3A54A5] focus:outline-none"
                                            />
                                        </div>
                                    )}
                                </div>
                            )}
                        </div>

                        <div className="mt-5 flex items-center justify-end gap-2">
                            <button
                                type="button"
                                onClick={() => setEmailModal(null)}
                                className="rounded-xl border border-zinc-200 px-3.5 py-2 text-xs font-semibold text-zinc-600 hover:bg-zinc-50"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                disabled={emailForm.processing}
                                className="rounded-xl bg-[#3A54A5] px-4 py-2 text-xs font-semibold text-white hover:bg-[#2D4182] disabled:opacity-60"
                            >
                                {emailForm.processing
                                    ? 'Sending…'
                                    : emailModal.mode === 'scope'
                                      ? emailForm.data.attach_invoice
                                          ? 'Send scope & invoice'
                                          : 'Send & mark replied'
                                      : 'Send email'}
                            </button>
                        </div>
                    </form>
                </div>
            )}

            {paymentModal && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4 backdrop-blur-xs">
                    <form onSubmit={submitPaymentModal} className="w-full max-w-md rounded-2xl border border-zinc-200 bg-white p-6 shadow-xl">
                        <div className="flex items-start justify-between gap-3">
                            <div>
                                <h3 className="text-base font-bold text-zinc-950">Confirm payment &amp; send agreement</h3>
                                <p className="mt-0.5 text-xs text-zinc-500">
                                    {paymentModal.company} · {paymentModal.email}
                                </p>
                            </div>
                            <button type="button" onClick={() => setPaymentModal(null)} className="text-zinc-400 hover:text-zinc-700">
                                <X className="size-5" />
                            </button>
                        </div>

                        <div className="mt-4 space-y-3">
                            <div>
                                <label className="mb-1 block text-xs font-semibold text-zinc-700">Assessment tier</label>
                                <Select
                                    value={paymentForm.data.selected_tier}
                                    onValueChange={(value) => {
                                        const nextTier = value as 'foundation' | 'growth' | 'institutional';
                                        const preset = TIER_OPTIONS.find((t) => t.key === nextTier) ?? TIER_OPTIONS[0];
                                        paymentForm.setData({
                                            ...paymentForm.data,
                                            selected_tier: nextTier,
                                            amount: paymentForm.data.currency === 'NGN' ? preset.ngn : preset.usd,
                                        });
                                    }}
                                >
                                    <SelectTrigger className="h-10 w-full rounded-xl border-zinc-200 bg-white px-3 text-xs font-medium text-zinc-900 shadow-none focus:border-[#3A54A5] focus:ring-2 focus:ring-[#3A54A5]/10">
                                        <SelectValue placeholder="Select tier" />
                                    </SelectTrigger>
                                    <SelectContent className="rounded-xl border-zinc-200 bg-white p-1 shadow-lg">
                                        {TIER_OPTIONS.map((t) => (
                                            <SelectItem
                                                key={t.key}
                                                value={t.key}
                                                className="cursor-pointer rounded-lg px-2.5 py-2 text-xs focus:bg-zinc-100"
                                            >
                                                <div className="flex w-full items-center justify-between gap-4">
                                                    <span className="font-semibold text-zinc-900">{t.label}</span>
                                                    <span className="font-mono text-[11px] font-semibold text-[#3A54A5]">{t.priceLabel}</span>
                                                </div>
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="grid grid-cols-3 gap-2">
                                <div>
                                    <label className="mb-1 block text-xs font-semibold text-zinc-700">Currency</label>
                                    <Select
                                        value={paymentForm.data.currency}
                                        onValueChange={(value) => {
                                            const nextCurrency = value as 'NGN' | 'USD';
                                            const preset = TIER_OPTIONS.find((t) => t.key === paymentForm.data.selected_tier) ?? TIER_OPTIONS[0];
                                            paymentForm.setData({
                                                ...paymentForm.data,
                                                currency: nextCurrency,
                                                amount: nextCurrency === 'NGN' ? preset.ngn : preset.usd,
                                            });
                                        }}
                                    >
                                        <SelectTrigger className="h-10 w-full rounded-xl border-zinc-200 bg-white px-3 text-xs font-medium text-zinc-900 shadow-none focus:border-[#3A54A5] focus:ring-2 focus:ring-[#3A54A5]/10">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent className="rounded-xl border-zinc-200 bg-white p-1 shadow-lg">
                                            <SelectItem value="USD" className="cursor-pointer rounded-lg text-xs focus:bg-zinc-100">
                                                USD ($)
                                            </SelectItem>
                                            <SelectItem value="NGN" className="cursor-pointer rounded-lg text-xs focus:bg-zinc-100">
                                                NGN (₦)
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>
                                <div className="col-span-2">
                                    <label className="mb-1 block text-xs font-semibold text-zinc-700">Amount received</label>
                                    <input
                                        type="number"
                                        min={1}
                                        required
                                        value={paymentForm.data.amount}
                                        onChange={(e) => paymentForm.setData('amount', Number(e.target.value))}
                                        className="h-10 w-full rounded-xl border border-zinc-200 px-3 text-xs font-medium text-zinc-900 focus:border-[#3A54A5] focus:ring-2 focus:ring-[#3A54A5]/10 focus:outline-none"
                                    />
                                </div>
                            </div>

                            <p className="rounded-xl bg-zinc-50 px-3 py-2.5 text-[11px] leading-relaxed text-zinc-500">
                                This marks the payment as paid, sends the 7-day PIA agreement link to <strong>{paymentModal.email}</strong>, and
                                lets them go straight to BoldSign signing.
                            </p>
                        </div>

                        <div className="mt-5 flex items-center justify-end gap-2">
                            <button
                                type="button"
                                onClick={() => setPaymentModal(null)}
                                className="rounded-xl border border-zinc-200 px-3.5 py-2 text-xs font-semibold text-zinc-600 hover:bg-zinc-50"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                disabled={paymentForm.processing}
                                className="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700 disabled:opacity-60"
                            >
                                {paymentForm.processing ? 'Confirming…' : 'Confirm & send agreement'}
                            </button>
                        </div>
                    </form>
                </div>
            )}
        </AdminLayout>
    );
}

import { Icon } from '@iconify/react';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { useMemo, useState } from 'react';

import AdminLayout from '@/layouts/admin-layout';
import { cn } from '@/lib/utils';

interface AnswerDetail {
    question_id: number;
    order: number;
    pillar: string;
    strand: string | null;
    question_text: string;
    selected_letter: string;
    selected_label: string;
    points_awarded: number;
    max_points: number;
}

interface ScanDetail {
    id: number;
    name: string | null;
    email: string;
    role: string | null;
    company_name: string | null;
    country: string | null;
    sector: string | null;
    growth_stage: string | null;
    describe_you: string | null;
    looking_to_raise: string | null;
    score: number | null;
    score_band: string | null;
    score_band_label: string;
    qualifies_for_assessment: boolean;
    cooldown: {
        is_on_cooldown: boolean;
        days_remaining: number;
        cooldown_until: string | null;
    };
    payment: {
        state: 'paid' | 'pia_pending' | 'unpaid';
        tier: string | null;
        tier_label: string | null;
        amount: number | null;
        currency: string | null;
        paid_at: string | null;
        pia_status: string | null;
    };
    validity_status: 'pending' | 'valid' | 'invalid';
    validity_note: string | null;
    validated_at: string | null;
    validated_by: string | null;
    is_contacted: boolean;
    contacted_at: string | null;
    contacted_by: string | null;
    founder_id: string | null;
    completed_at: string | null;
    completed_at_human: string | null;
    pillar_scores: Record<string, number>;
    hard_flags: string[];
    weakest_dimensions: string[];
    network_strands: { commercial: number; capital: number };
    ip_address: string | null;
    report_url: string;
    answers_detail: AnswerDetail[];
}

interface PageProps {
    scan: ScanDetail;
}

const PILLAR_ORDER = ['potential', 'agility', 'risk', 'alignment', 'governance', 'operations', 'network'];

const pillarBarTone = (v: number) => (v >= 85 ? 'bg-emerald-500' : v >= 70 ? 'bg-[#3A54A5]' : 'bg-amber-500');
const pillarValTone = (v: number) => (v >= 85 ? 'text-emerald-600' : v >= 70 ? 'text-[#3A54A5]' : 'text-amber-600');

function bandChip(band: string | null): string {
    switch (band) {
        case 'high':
            return 'border-emerald-200/80 bg-emerald-50 text-emerald-700';
        case 'mid_high':
            return 'border-[#3A54A5]/25 bg-[#3A54A5]/10 text-[#3A54A5]';
        case 'mid_low':
            return 'border-amber-200/80 bg-amber-50 text-amber-700';
        default:
            return 'border-rose-200/80 bg-rose-50 text-rose-700';
    }
}

function DataRow({ label, value }: { label: string; value: React.ReactNode }) {
    return (
        <div className="flex items-center justify-between gap-4 border-b border-zinc-100/80 py-2 text-xs last:border-0">
            <span className="shrink-0 font-medium text-zinc-400">{label}</span>
            <span className="text-right font-semibold text-zinc-900">{value ?? '—'}</span>
        </div>
    );
}

export default function AdminSelfScansShow({ scan }: PageProps) {
    const { flash } = usePage<{ flash?: { success?: string; error?: string } }>().props;

    const [activePillar, setActivePillar] = useState<string>('all');
    const [showValidityModal, setShowValidityModal] = useState<'valid' | 'invalid' | null>(null);
    const [showEmailModal, setShowEmailModal] = useState(false);
    const [togglingContacted, setTogglingContacted] = useState(false);

    const validityForm = useForm({
        validity_status: scan.validity_status,
        validity_note: scan.validity_note ?? '',
    });

    const defaultEmailDraft = useMemo(() => {
        const company = scan.company_name ? ` for ${scan.company_name}` : '';
        if (scan.qualifies_for_assessment) {
            if (scan.payment.state === 'paid') {
                return {
                    subject: `Next steps on your PARAGON Assessment${company}`,
                    body: `Thanks for completing the PARAGON Self-Scan${company} (Score: ${scan.score ?? '—'}/100) and confirming your assessment payment.\n\nOur analyst team is reviewing your file and will follow up with your onboarding details shortly.`,
                };
            }
            return {
                subject: `Your PARAGON Self-Scan score${company} — ready for Assessment`,
                body: `Thanks for completing the PARAGON Self-Scan${company}. You scored ${scan.score ?? '—'}/100 (${scan.score_band_label}), which qualifies you to proceed to the analyst-led Assessment.\n\nLet us know if you have any questions before completing payment on your report link below.`,
            };
        }

        const daysText = scan.cooldown.is_on_cooldown
            ? `You will be eligible to take a fresh Self-Scan in ${scan.cooldown.days_remaining} ${scan.cooldown.days_remaining === 1 ? 'day' : 'days'} (${scan.cooldown.cooldown_until}).`
            : 'You are currently eligible to take a fresh Self-Scan whenever you are ready.';

        return {
            subject: `Your PARAGON Self-Scan review${company}`,
            body: `Thanks for completing the PARAGON Self-Scan${company} (Score: ${scan.score ?? '—'}/100).\n\n${daysText}\n\nIn the meantime, feel free to reply if you'd like guidance on addressing your priority gaps.`,
        };
    }, [scan]);

    const emailForm = useForm({
        subject: defaultEmailDraft.subject,
        body: defaultEmailDraft.body,
    });

    function openEmailModal() {
        emailForm.setData({
            subject: defaultEmailDraft.subject,
            body: defaultEmailDraft.body,
        });
        setShowEmailModal(true);
    }

    function submitValidity(status: 'valid' | 'invalid' | 'pending') {
        validityForm.transform(() => ({
            validity_status: status,
            validity_note: status === 'pending' ? '' : validityForm.data.validity_note,
        }));
        validityForm.patch(`/admin/founder/self-scans/${scan.id}/validity`, {
            preserveScroll: true,
            onSuccess: () => setShowValidityModal(null),
        });
    }

    function handleToggleContacted() {
        setTogglingContacted(true);
        router.patch(
            `/admin/founder/self-scans/${scan.id}/contacted`,
            { contacted: !scan.is_contacted },
            {
                preserveScroll: true,
                onFinish: () => setTogglingContacted(false),
            },
        );
    }

    function submitEmail(e: React.FormEvent) {
        e.preventDefault();
        emailForm.post(`/admin/founder/self-scans/${scan.id}/email`, {
            preserveScroll: true,
            onSuccess: () => setShowEmailModal(false),
        });
    }

    const filteredAnswers = useMemo(() => {
        if (activePillar === 'all') return scan.answers_detail;
        return scan.answers_detail.filter((a) => a.pillar.toLowerCase() === activePillar);
    }, [activePillar, scan.answers_detail]);

    return (
        <AdminLayout>
            <Head title={`${scan.company_name || scan.name || 'Self-Scan'} · Self-Scans`} />

            <div className="space-y-5 pb-10">
                {/* Top Breadcrumb + Flash */}
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <Link
                        href="/admin/founder/self-scans"
                        className="inline-flex items-center gap-1.5 text-xs font-semibold text-zinc-500 transition-colors hover:text-zinc-950"
                    >
                        <Icon icon="solar:alt-arrow-left-linear" className="size-4" />
                        Back to Self-Scans
                    </Link>

                    <div className="flex items-center gap-2">
                        {scan.founder_id && (
                            <Link
                                href={`/admin/founder/founders/${scan.founder_id}`}
                                className="inline-flex items-center gap-1.5 rounded-xl border border-zinc-200 bg-white px-3 py-1.5 text-xs font-semibold text-zinc-700 shadow-2xs transition-colors hover:bg-zinc-50"
                            >
                                <Icon icon="solar:user-speak-linear" className="size-3.5" />
                                Open Founder Record
                            </Link>
                        )}
                        <a
                            href={scan.report_url}
                            target="_blank"
                            rel="noreferrer"
                            className="inline-flex items-center gap-1.5 rounded-xl border border-zinc-200 bg-white px-3 py-1.5 text-xs font-semibold text-zinc-700 shadow-2xs transition-colors hover:bg-zinc-50"
                        >
                            <Icon icon="solar:square-top-down-linear" className="size-3.5" />
                            View Public Report
                        </a>
                    </div>
                </div>

                {flash?.success && (
                    <div className="flex items-center gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800">
                        <Icon icon="solar:check-circle-bold" className="size-4 shrink-0 text-emerald-600" />
                        <span>{flash.success}</span>
                    </div>
                )}

                {/* Hero Action Header */}
                <div className="rounded-2xl border border-zinc-200/80 bg-white p-6 shadow-2xs">
                    <div className="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                        <div className="space-y-1.5">
                            <div className="flex flex-wrap items-center gap-2">
                                <h1 className="text-xl font-bold tracking-tight text-zinc-950 sm:text-2xl">
                                    {scan.company_name || scan.name || 'Unnamed Startup'}
                                </h1>
                                <span className={cn('rounded-full border px-2.5 py-0.5 text-xs font-semibold', bandChip(scan.score_band))}>
                                    {scan.score ?? '—'}/100 · {scan.score_band_label}
                                </span>
                                {scan.validity_status === 'valid' && (
                                    <span className="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                                        <Icon icon="solar:verified-check-bold" className="size-3.5" />
                                        Valid Scan
                                    </span>
                                )}
                                {scan.validity_status === 'invalid' && (
                                    <span className="inline-flex items-center gap-1 rounded-full border border-rose-200 bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700">
                                        <Icon icon="solar:close-circle-bold" className="size-3.5" />
                                        Invalid Scan
                                    </span>
                                )}
                            </div>
                            <p className="text-xs text-zinc-500">
                                {scan.name ? `${scan.name} · ` : ''}
                                <span className="font-medium text-zinc-700">{scan.email}</span>
                                {scan.completed_at ? ` · Completed ${scan.completed_at}` : ''}
                            </p>
                        </div>

                        {/* Primary Admin Actions */}
                        <div className="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                onClick={() => {
                                    validityForm.setData({
                                        validity_status: 'valid',
                                        validity_note: scan.validity_note ?? '',
                                    });
                                    setShowValidityModal('valid');
                                }}
                                className={cn(
                                    'inline-flex items-center gap-1.5 rounded-xl border px-3.5 py-2 text-xs font-semibold transition-colors',
                                    scan.validity_status === 'valid'
                                        ? 'border-emerald-600 bg-emerald-600 text-white'
                                        : 'border-zinc-200 bg-white text-zinc-700 hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700',
                                )}
                            >
                                <Icon icon="solar:check-circle-linear" className="size-4" />
                                Mark Valid
                            </button>

                            <button
                                type="button"
                                onClick={() => {
                                    validityForm.setData({
                                        validity_status: 'invalid',
                                        validity_note: scan.validity_note ?? '',
                                    });
                                    setShowValidityModal('invalid');
                                }}
                                className={cn(
                                    'inline-flex items-center gap-1.5 rounded-xl border px-3.5 py-2 text-xs font-semibold transition-colors',
                                    scan.validity_status === 'invalid'
                                        ? 'border-rose-600 bg-rose-600 text-white'
                                        : 'border-zinc-200 bg-white text-zinc-700 hover:border-rose-300 hover:bg-rose-50 hover:text-rose-700',
                                )}
                            >
                                <Icon icon="solar:close-circle-linear" className="size-4" />
                                Mark Invalid
                            </button>

                            <button
                                type="button"
                                disabled={togglingContacted}
                                onClick={handleToggleContacted}
                                className={cn(
                                    'inline-flex items-center gap-1.5 rounded-xl border px-3.5 py-2 text-xs font-semibold transition-colors disabled:opacity-60',
                                    scan.is_contacted
                                        ? 'border-zinc-950 bg-zinc-950 text-white hover:bg-zinc-800'
                                        : 'border-zinc-200 bg-white text-zinc-700 hover:bg-zinc-50',
                                )}
                            >
                                <Icon icon={scan.is_contacted ? 'solar:chat-round-check-bold' : 'solar:chat-round-line-linear'} className="size-4" />
                                {scan.is_contacted ? 'Contacted' : 'Mark Contacted'}
                            </button>

                            <button
                                type="button"
                                onClick={openEmailModal}
                                className="inline-flex items-center gap-1.5 rounded-xl bg-[#3A54A5] px-4 py-2 text-xs font-semibold text-white shadow-2xs transition-colors hover:bg-[#2f4587]"
                            >
                                <Icon icon="solar:letter-linear" className="size-4" />
                                Email Founder
                            </button>
                        </div>
                    </div>
                </div>

                {/* Eligibility / Payment Status Card (Reqs #3 & #4) */}
                {scan.qualifies_for_assessment ? (
                    <div
                        className={cn(
                            'flex flex-col justify-between gap-4 rounded-2xl border p-5 sm:flex-row sm:items-center',
                            scan.payment.state === 'paid'
                                ? 'border-emerald-200/80 bg-emerald-50/70'
                                : scan.payment.state === 'pia_pending'
                                  ? 'border-blue-200/80 bg-blue-50/70'
                                  : 'border-amber-200/80 bg-amber-50/70',
                        )}
                    >
                        <div className="flex items-start gap-3.5">
                            <div
                                className={cn(
                                    'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl',
                                    scan.payment.state === 'paid'
                                        ? 'bg-emerald-100 text-emerald-700'
                                        : scan.payment.state === 'pia_pending'
                                          ? 'bg-blue-100 text-blue-700'
                                          : 'bg-amber-100 text-amber-700',
                                )}
                            >
                                <Icon
                                    icon={
                                        scan.payment.state === 'paid'
                                            ? 'solar:verified-check-bold'
                                            : scan.payment.state === 'pia_pending'
                                              ? 'solar:clock-circle-bold'
                                              : 'solar:wallet-money-bold'
                                    }
                                    className="size-5"
                                />
                            </div>
                            <div>
                                <p className="text-[11px] font-bold tracking-wider text-zinc-500 uppercase">Assessment Qualification &amp; Payment</p>
                                <h2 className="mt-0.5 text-base font-bold text-zinc-950">
                                    {scan.payment.state === 'paid' && 'Qualified & Paid for Assessment'}
                                    {scan.payment.state === 'pia_pending' && 'Qualified — Payment Request Pending Confirmation'}
                                    {scan.payment.state === 'unpaid' && 'Qualified — Has Not Paid for Assessment Yet'}
                                </h2>
                                <p className="mt-0.5 text-xs text-zinc-600">
                                    {scan.payment.state === 'paid' &&
                                        `Paid${scan.payment.tier_label ? ` (${scan.payment.tier_label})` : ''}${scan.payment.paid_at ? ` on ${scan.payment.paid_at}` : ''}.`}
                                    {scan.payment.state === 'pia_pending' &&
                                        `Founder selected ${scan.payment.tier_label ?? 'a tier'} and submitted an offline payment request (${scan.payment.pia_status}).`}
                                    {scan.payment.state === 'unpaid' &&
                                        'Founder achieved the required score (>= 75) to progress to assessment, but no payment or payment request has been recorded yet.'}
                                </p>
                            </div>
                        </div>

                        {scan.payment.state === 'pia_pending' && (
                            <Link
                                href="/admin/founder/pia-requests"
                                className="inline-flex shrink-0 items-center gap-1.5 rounded-xl bg-white px-3.5 py-2 text-xs font-semibold text-blue-700 shadow-2xs ring-1 ring-blue-200 hover:bg-blue-50"
                            >
                                Review Payment Request
                                <Icon icon="solar:alt-arrow-right-linear" className="size-3.5" />
                            </Link>
                        )}
                    </div>
                ) : (
                    <div className="flex flex-col justify-between gap-4 rounded-2xl border border-amber-200/80 bg-amber-50/60 p-5 sm:flex-row sm:items-center">
                        <div className="flex items-start gap-3.5">
                            <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                                <Icon icon="solar:hourglass-line-bold" className="size-5" />
                            </div>
                            <div>
                                <p className="text-[11px] font-bold tracking-wider text-amber-800/70 uppercase">Fresh Scan Eligibility (Below Assessment Score)</p>
                                <h2 className="mt-0.5 text-base font-bold text-zinc-950">
                                    {scan.cooldown.is_on_cooldown
                                        ? `${scan.cooldown.days_remaining} ${scan.cooldown.days_remaining === 1 ? 'day' : 'days'} left until eligible for a fresh scan`
                                        : 'Eligible for a fresh Self-Scan now'}
                                </h2>
                                <p className="mt-0.5 text-xs text-zinc-600">
                                    {scan.cooldown.is_on_cooldown
                                        ? `This founder scored ${scan.score ?? '—'}/100 (below the 75 threshold). Cooldown ends on ${scan.cooldown.cooldown_until}.`
                                        : 'The cooldown period has ended; the founder can retake the PARAGON Self-Scan.'}
                                </p>
                            </div>
                        </div>
                    </div>
                )}

                {/* Details Grid */}
                <div className="grid grid-cols-1 gap-5 lg:grid-cols-12">
                    {/* Left: Founder & Admin Review */}
                    <div className="space-y-5 lg:col-span-5">
                        <div className="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-2xs">
                            <h3 className="mb-3 border-b border-zinc-100 pb-2.5 text-xs font-bold tracking-wider text-zinc-950 uppercase">
                                Founder &amp; Company Details
                            </h3>
                            <DataRow label="Founder Name" value={scan.name} />
                            <DataRow label="Role" value={scan.role} />
                            <DataRow label="Email" value={scan.email} />
                            <DataRow label="Company" value={scan.company_name} />
                            <DataRow label="Country" value={scan.country} />
                            <DataRow label="Sector" value={scan.sector} />
                            <DataRow label="Growth Stage" value={scan.growth_stage} />
                            <DataRow label="Profile Type" value={scan.describe_you} />
                            <DataRow label="Raising Target" value={scan.looking_to_raise} />
                            <DataRow label="Completed" value={scan.completed_at} />
                        </div>

                        <div className="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-2xs">
                            <h3 className="mb-3 border-b border-zinc-100 pb-2.5 text-xs font-bold tracking-wider text-zinc-950 uppercase">
                                Admin Review Log
                            </h3>
                            <DataRow
                                label="Validity"
                                value={
                                    scan.validity_status === 'valid'
                                        ? 'Valid'
                                        : scan.validity_status === 'invalid'
                                          ? 'Invalid'
                                          : 'Pending review'
                                }
                            />
                            {scan.validated_at && <DataRow label="Reviewed On" value={`${scan.validated_at}${scan.validated_by ? ` by ${scan.validated_by}` : ''}`} />}
                            {scan.validity_note && <DataRow label="Validity Note" value={scan.validity_note} />}
                            <DataRow label="Contacted" value={scan.is_contacted ? 'Yes' : 'Not yet'} />
                            {scan.contacted_at && <DataRow label="Contacted On" value={`${scan.contacted_at}${scan.contacted_by ? ` by ${scan.contacted_by}` : ''}`} />}
                        </div>
                    </div>

                    {/* Right: PARAGON Breakdown */}
                    <div className="space-y-5 lg:col-span-7">
                        <div className="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-2xs">
                            <div className="mb-4 flex items-center justify-between border-b border-zinc-100 pb-2.5">
                                <h3 className="text-xs font-bold tracking-wider text-zinc-950 uppercase">PARAGON Pillar Breakdown</h3>
                                <span className="font-mono text-xs font-bold text-zinc-900">{scan.score ?? '—'}/100</span>
                            </div>

                            <div className="space-y-3.5">
                                {PILLAR_ORDER.map((pillar) => {
                                    const val = Math.round(scan.pillar_scores[pillar] ?? 0);
                                    return (
                                        <div key={pillar} className="space-y-1">
                                            <div className="flex items-center justify-between text-xs">
                                                <span className="font-semibold text-zinc-700 capitalize">{pillar}</span>
                                                <span className={cn('font-mono font-bold tabular-nums', pillarValTone(val))}>{val}%</span>
                                            </div>
                                            <div className="h-2 w-full overflow-hidden rounded-full bg-zinc-100">
                                                <div
                                                    className={cn('h-full rounded-full transition-all duration-300', pillarBarTone(val))}
                                                    style={{ width: `${Math.min(100, Math.max(0, val))}%` }}
                                                />
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>

                            {(scan.weakest_dimensions.length > 0 || scan.hard_flags.length > 0) && (
                                <div className="mt-5 space-y-3.5 border-t border-zinc-100 pt-4">
                                    {scan.weakest_dimensions.length > 0 && (
                                        <div className="rounded-xl border border-zinc-200/70 bg-zinc-50/70 p-4">
                                            <p className="text-[10.5px] font-bold tracking-wider text-zinc-400 uppercase">Priority Gaps</p>
                                            <div className="mt-2 flex flex-wrap gap-2">
                                                {scan.weakest_dimensions.map((dim) => (
                                                    <span
                                                        key={dim}
                                                        className="inline-flex items-center rounded-lg border border-amber-200/80 bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800 capitalize"
                                                    >
                                                        {dim}
                                                    </span>
                                                ))}
                                            </div>
                                        </div>
                                    )}
                                    {scan.hard_flags.length > 0 && (
                                        <div className="rounded-xl border border-rose-200/70 bg-rose-50/60 p-4">
                                            <div className="flex items-center justify-between gap-2">
                                                <p className="text-[10.5px] font-bold tracking-wider text-rose-700 uppercase">Hard Flags</p>
                                                <span className="rounded-full bg-rose-100 px-2 py-0.5 font-mono text-[10.5px] font-bold text-rose-700">
                                                    {scan.hard_flags.length}
                                                </span>
                                            </div>
                                            <ul className="mt-3 space-y-2.5 text-xs leading-relaxed font-medium text-rose-900">
                                                {scan.hard_flags.map((flag, i) => (
                                                    <li key={i} className="flex items-start gap-2.5">
                                                        <span className="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-rose-500" />
                                                        <span>{flag}</span>
                                                    </li>
                                                ))}
                                            </ul>
                                        </div>
                                    )}
                                </div>
                            )}
                        </div>
                    </div>
                </div>

                {/* Full Assessment Responses */}
                <div className="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-2xs">
                    <div className="mb-4 flex flex-wrap items-center justify-between gap-3 border-b border-zinc-100 pb-3">
                        <div>
                            <h3 className="text-xs font-bold tracking-wider text-zinc-950 uppercase">Full Self-Scan Responses</h3>
                            <p className="mt-0.5 text-xs text-zinc-500">{scan.answers_detail.length} questions answered</p>
                        </div>
                        <div className="flex flex-wrap items-center gap-1.5">
                            {['all', ...PILLAR_ORDER].map((pillar) => (
                                <button
                                    key={pillar}
                                    type="button"
                                    onClick={() => setActivePillar(pillar)}
                                    className={cn(
                                        'rounded-lg px-2.5 py-1 text-xs font-semibold capitalize transition-colors',
                                        activePillar === pillar ? 'bg-zinc-950 text-white' : 'bg-zinc-100 text-zinc-600 hover:bg-zinc-200',
                                    )}
                                >
                                    {pillar}
                                </button>
                            ))}
                        </div>
                    </div>

                    {filteredAnswers.length === 0 ? (
                        <p className="py-8 text-center text-xs text-zinc-500">No responses recorded for this pillar.</p>
                    ) : (
                        <div className="divide-y divide-zinc-100">
                            {filteredAnswers.map((ans) => (
                                <div key={ans.question_id} className="flex flex-col justify-between gap-3 py-3.5 sm:flex-row sm:items-start">
                                    <div className="space-y-1">
                                        <div className="flex items-center gap-2">
                                            <span className="rounded bg-zinc-100 px-1.5 py-0.5 font-mono text-[10.5px] font-bold text-zinc-600">
                                                Q{ans.order}
                                            </span>
                                            <span className="text-[11px] font-bold tracking-wider text-[#3A54A5] uppercase">{ans.pillar}</span>
                                        </div>
                                        <p className="text-sm font-medium text-zinc-900">{ans.question_text}</p>
                                        <p className="text-xs text-zinc-600">
                                            <span className="font-semibold text-zinc-900">Answer ({ans.selected_letter}):</span> {ans.selected_label}
                                        </p>
                                    </div>
                                    <span className="shrink-0 rounded-lg bg-zinc-50 px-2.5 py-1 font-mono text-xs font-bold text-zinc-700 ring-1 ring-zinc-200/80 tabular-nums">
                                        {ans.points_awarded} / {ans.max_points} pts
                                    </span>
                                </div>
                            ))}
                        </div>
                    )}
                </div>
            </div>

            {/* Validity Modal */}
            {showValidityModal && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4 backdrop-blur-xs">
                    <div className="w-full max-w-md rounded-2xl border border-zinc-200 bg-white p-6 shadow-xl">
                        <h3 className="text-base font-bold text-zinc-950">
                            {showValidityModal === 'valid' ? 'Mark Self-Scan as Valid' : 'Mark Self-Scan as Invalid'}
                        </h3>
                        <p className="mt-1 text-xs text-zinc-500">
                            {showValidityModal === 'valid'
                                ? 'Confirm that this Self-Scan submission is legitimate.'
                                : 'Add an optional note explaining why this Self-Scan is invalid (e.g. test submission, duplicate, spam).'}
                        </p>

                        <div className="mt-4">
                            <label className="block text-xs font-semibold text-zinc-700">Note (optional)</label>
                            <textarea
                                rows={3}
                                value={validityForm.data.validity_note}
                                onChange={(e) => validityForm.setData('validity_note', e.target.value)}
                                placeholder="Add context for the team..."
                                className="mt-1.5 w-full rounded-xl border border-zinc-200 p-3 text-xs text-zinc-900 focus:border-zinc-400 focus:outline-none"
                            />
                        </div>

                        <div className="mt-5 flex items-center justify-between gap-2">
                            {scan.validity_status !== 'pending' ? (
                                <button
                                    type="button"
                                    disabled={validityForm.processing}
                                    onClick={() => submitValidity('pending')}
                                    className="text-xs font-semibold text-zinc-500 hover:text-zinc-900"
                                >
                                    Reset to Unreviewed
                                </button>
                            ) : (
                                <span />
                            )}
                            <div className="flex items-center gap-2">
                                <button
                                    type="button"
                                    onClick={() => setShowValidityModal(null)}
                                    className="rounded-xl border border-zinc-200 px-3.5 py-2 text-xs font-semibold text-zinc-600 hover:bg-zinc-50"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="button"
                                    disabled={validityForm.processing}
                                    onClick={() => submitValidity(showValidityModal)}
                                    className={cn(
                                        'rounded-xl px-4 py-2 text-xs font-semibold text-white disabled:opacity-60',
                                        showValidityModal === 'valid' ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-rose-600 hover:bg-rose-700',
                                    )}
                                >
                                    {showValidityModal === 'valid' ? 'Confirm Valid' : 'Confirm Invalid'}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            )}

            {/* Email Founder Modal */}
            {showEmailModal && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4 backdrop-blur-xs">
                    <form onSubmit={submitEmail} className="w-full max-w-lg rounded-2xl border border-zinc-200 bg-white p-6 shadow-xl">
                        <div className="flex items-start justify-between gap-3">
                            <div>
                                <h3 className="text-base font-bold text-zinc-950">Email Founder</h3>
                                <p className="mt-0.5 text-xs text-zinc-500">To: {scan.email}</p>
                            </div>
                            <button type="button" onClick={() => setShowEmailModal(false)} className="text-zinc-400 hover:text-zinc-700">
                                <Icon icon="solar:close-circle-linear" className="size-5" />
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
                                    className="mt-1 h-10 w-full rounded-xl border border-zinc-200 px-3 text-xs text-zinc-900 focus:border-zinc-400 focus:outline-none"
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
                                    className="mt-1 w-full rounded-xl border border-zinc-200 p-3 text-xs leading-relaxed text-zinc-900 focus:border-zinc-400 focus:outline-none"
                                />
                                {emailForm.errors.body && <p className="mt-1 text-xs text-rose-600">{emailForm.errors.body}</p>}
                            </div>
                        </div>

                        <div className="mt-5 flex items-center justify-end gap-2">
                            <button
                                type="button"
                                onClick={() => setShowEmailModal(false)}
                                className="rounded-xl border border-zinc-200 px-3.5 py-2 text-xs font-semibold text-zinc-600 hover:bg-zinc-50"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                disabled={emailForm.processing}
                                className="inline-flex items-center gap-1.5 rounded-xl bg-[#3A54A5] px-4 py-2 text-xs font-semibold text-white hover:bg-[#2f4587] disabled:opacity-60"
                            >
                                <Icon icon="solar:plain-2-linear" className="size-4" />
                                {emailForm.processing ? 'Sending...' : 'Send Email'}
                            </button>
                        </div>
                    </form>
                </div>
            )}
        </AdminLayout>
    );
}

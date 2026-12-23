import { Icon } from '@iconify/react';
import { Head, router } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';

import AdminLayout from '@/layouts/admin-layout';
import { paginationLabel } from '@/lib/pagination';
import { cn } from '@/lib/utils';

// ─── Types ────────────────────────────────────────────────────────────────────

interface PitchDeck {
    id: string;
    original_filename: string;
    is_reviewed: boolean;
    is_pdf: boolean;
    file_size: number;
    analyst_note?: string | null;
    download_url?: string;
}

interface Badge {
    id: number | string | null;
    label: string;
    badge_type: string;
    is_verified: boolean;
    verified_at?: string | null;
}

interface SpotlightProfile {
    id: string;
    founder_id: string;
    slug: string;
    company_name: string;
    founder_name: string;
    founder_email: string;
    sector: string;
    batch: string | null;
    overall_score: number | null;
    is_live: boolean;
    spotlight_one_liner: string;
    spotlight_summary: string;
    has_reviewed_pitch_deck: boolean;
    is_published: boolean;
    published_at: string | null;
    is_ready: boolean;
    needs_review: boolean;
    verified_badges_count: number;
    publish_requirements: string[];
    badges: Badge[];
    pitch_deck: PitchDeck | null;
}

interface Totals {
    all: number;
    published: number;
    ready: number;
    needs_review: number;
}

interface PageLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface PaginatedProfiles {
    data: SpotlightProfile[];
    from: number | null;
    to: number | null;
    total: number;
    links: PageLink[];
}

interface PageProps {
    profiles: PaginatedProfiles;
    activeStatus: 'all' | 'published' | 'ready' | 'needs_review';
    activeSector: string;
    search: string;
    sectors: string[];
    totals: Totals;
}

// ─── Helpers ──────────────────────────────────────────────────────────────────

function getInitials(name?: string | null): string {
    if (!name) return 'SP';
    return name
        .split(' ')
        .slice(0, 2)
        .map((n) => n[0])
        .join('')
        .toUpperCase();
}

function formatBytes(bytes?: number): string {
    if (!bytes) return '';
    const k = 1024;
    const sizes = ['B', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return `${parseFloat((bytes / Math.pow(k, i)).toFixed(1))} ${sizes[i]}`;
}

// Restrained tri-tier band scale for the PARAGON score (color encodes value).
const bandLabel = (s: number) => (s >= 85 ? 'Strong' : s >= 75 ? 'Solid' : s >= 60 ? 'Developing' : 'At Risk');
const bandValTone = (s: number) => (s >= 85 ? 'text-emerald-700' : s >= 75 ? 'text-[#3A54A5]' : s >= 60 ? 'text-amber-600' : 'text-rose-600');
const bandChip = (s: number) =>
    s >= 85
        ? 'bg-emerald-100 text-emerald-700'
        : s >= 75
          ? 'bg-[#3A54A5]/10 text-[#3A54A5]'
          : s >= 60
            ? 'bg-amber-100 text-amber-700'
            : 'bg-rose-100 text-rose-700';

function buildParams(overrides: Record<string, string | undefined>, current: Partial<PageProps>) {
    const p: Record<string, string> = {};
    const status = overrides.status !== undefined ? overrides.status : current.activeStatus !== 'all' ? current.activeStatus : undefined;
    const sector = overrides.sector !== undefined ? overrides.sector : current.activeSector !== 'all' ? current.activeSector : undefined;
    const srch = overrides.search !== undefined ? overrides.search : current.search;
    if (status) p.status = status;
    if (sector) p.sector = sector;
    if (srch) p.search = srch;
    return p;
}

// ─── Slide-Over Spotlight Curation Drawer ─────────────────────────────────────

function SpotlightDrawer({
    profile,
    onClose,
    onUpdateProfile,
}: {
    profile: SpotlightProfile;
    onClose: () => void;
    onUpdateProfile: (updated: SpotlightProfile) => void;
}) {
    const [oneLiner, setOneLiner] = useState(profile.spotlight_one_liner);
    const [summary, setSummary] = useState(profile.spotlight_summary);
    const [sector, setSector] = useState(profile.sector);
    const [batch, setBatch] = useState(profile.batch ?? '');
    const [saving, setSaving] = useState(false);
    const [publishing, setPublishing] = useState(false);
    const [reviewingDeck, setReviewingDeck] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [badgeBusy, setBadgeBusy] = useState<string | null>(null);

    useEffect(() => {
        setOneLiner(profile.spotlight_one_liner);
        setSummary(profile.spotlight_summary);
        setSector(profile.sector);
        setBatch(profile.batch ?? '');
    }, [profile.id, profile.spotlight_one_liner, profile.spotlight_summary, profile.sector, profile.batch]);

    function saveCopy(e?: React.FormEvent) {
        if (e) e.preventDefault();
        setSaving(true);
        setErrors({});

        router.patch(
            `/admin/investors/spotlight/${profile.id}`,
            {
                spotlight_one_liner: oneLiner,
                spotlight_summary: summary,
                sector,
                batch,
            },
            {
                onSuccess: () => {
                    const remainingRequirements = profile.publish_requirements.filter(
                        (r) => !r.toLowerCase().includes('one-liner') && !r.toLowerCase().includes('summary'),
                    );
                    onUpdateProfile({
                        ...profile,
                        spotlight_one_liner: oneLiner,
                        spotlight_summary: summary,
                        sector,
                        batch,
                        publish_requirements: remainingRequirements,
                        is_ready: remainingRequirements.length === 0,
                    });
                },
                onFinish: () => setSaving(false),
                onError: (err) => setErrors(err as Record<string, string>),
                preserveScroll: true,
            },
        );
    }

    function togglePublish(publish: boolean) {
        setPublishing(true);
        setErrors({});
        router.patch(
            `/admin/investors/spotlight/${profile.id}`,
            {
                publish,
                spotlight_one_liner: oneLiner,
                spotlight_summary: summary,
                sector,
                batch,
            },
            {
                onSuccess: () => {
                    onUpdateProfile({
                        ...profile,
                        is_published: publish,
                        spotlight_one_liner: oneLiner,
                        spotlight_summary: summary,
                        sector,
                        batch,
                    });
                },
                onError: (err) => setErrors(err as Record<string, string>),
                onFinish: () => setPublishing(false),
                preserveScroll: true,
            },
        );
    }

    function markDeckReviewed() {
        setReviewingDeck(true);
        router.patch(
            `/admin/investors/spotlight/${profile.id}`,
            { mark_deck_reviewed: true },
            {
                onSuccess: () => {
                    const isPdf = profile.pitch_deck?.is_pdf ?? false;
                    const remainingRequirements = isPdf
                        ? profile.publish_requirements.filter((r) => !r.toLowerCase().includes('pitch deck'))
                        : profile.publish_requirements;
                    onUpdateProfile({
                        ...profile,
                        has_reviewed_pitch_deck: isPdf,
                        pitch_deck: profile.pitch_deck ? { ...profile.pitch_deck, is_reviewed: true } : null,
                        publish_requirements: remainingRequirements,
                        is_ready: remainingRequirements.length === 0,
                    });
                },
                onFinish: () => setReviewingDeck(false),
                preserveScroll: true,
            },
        );
    }

    function toggleBadge(badgeType: string, nextValue: boolean) {
        setBadgeBusy(badgeType);
        const prevBadges = profile.badges;
        const prevCount = profile.verified_badges_count;

        const nextBadges = profile.badges.map((b) =>
            b.badge_type === badgeType ? { ...b, is_verified: nextValue, verified_at: nextValue ? 'just now' : null } : b,
        );
        onUpdateProfile({ ...profile, badges: nextBadges, verified_badges_count: nextBadges.filter((b) => b.is_verified).length });

        router.patch(
            `/admin/investors/spotlight/${profile.id}`,
            { badge_type: badgeType, badge_verified: nextValue },
            {
                preserveScroll: true,
                onFinish: () => setBadgeBusy(null),
                onError: () => onUpdateProfile({ ...profile, badges: prevBadges, verified_badges_count: prevCount }),
            },
        );
    }

    const saveCopyRef = useRef(saveCopy);
    saveCopyRef.current = saveCopy;

    useEffect(() => {
        function handleKeyDown(e: KeyboardEvent) {
            if (e.key === 'Escape') onClose();
            if ((e.metaKey || e.ctrlKey) && e.key === 'Enter') saveCopyRef.current();
        }
        window.addEventListener('keydown', handleKeyDown);
        return () => window.removeEventListener('keydown', handleKeyDown);
    }, [onClose]);

    const canPublish = profile.is_published || profile.publish_requirements.length === 0;

    return (
        <div className="fixed inset-0 z-50 flex justify-end">
            {/* Backdrop */}
            <div className="fixed inset-0 bg-zinc-950/25 backdrop-blur-xs transition-opacity duration-200" onClick={onClose} />

            {/* Panel */}
            <div className="animate-in slide-in-from-right relative z-10 flex h-full w-full max-w-xl flex-col justify-between overflow-hidden border-l border-zinc-200 bg-white shadow-2xl duration-200">
                {/* ── Drawer Header ────────────────────────────────────────── */}
                <div className="flex shrink-0 items-center justify-between border-b border-zinc-100 bg-white px-6 py-4">
                    <div className="flex min-w-0 items-center gap-3">
                        <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-zinc-950 text-xs font-bold text-white shadow-xs">
                            {getInitials(profile.company_name)}
                        </div>
                        <div className="min-w-0">
                            <div className="flex items-center gap-2">
                                <h3 className="truncate text-sm font-bold text-zinc-950">{profile.company_name}</h3>
                                {profile.is_published ? (
                                    <span className="inline-flex items-center gap-1 rounded-full border border-emerald-200/80 bg-emerald-50 px-2 py-0.5 text-[10.5px] font-semibold text-emerald-700">
                                        <span className="size-1.5 rounded-full bg-emerald-500" />
                                        <span>Live in Spotlight</span>
                                    </span>
                                ) : (
                                    <span className="inline-flex items-center rounded-full border border-zinc-200 bg-zinc-100 px-2 py-0.5 text-[10.5px] font-medium text-zinc-500">
                                        Draft
                                    </span>
                                )}
                            </div>
                            <p className="truncate text-xs text-zinc-400">
                                {profile.sector} {profile.batch && `· ${profile.batch}`}
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        onClick={onClose}
                        className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-zinc-400 transition-colors hover:bg-zinc-100 hover:text-zinc-800"
                    >
                        <Icon icon="solar:close-circle-linear" className="size-5" />
                    </button>
                </div>

                {/* ── Drawer Body ───────────────────────────────────────────── */}
                <div className="no-scrollbar min-h-0 flex-1 space-y-6 overflow-y-auto p-6">
                    {/* Publishing Readiness Warning (if requirements pending) */}
                    {!profile.is_published && profile.publish_requirements.length > 0 && (
                        <div className="rounded-xl border border-amber-200 bg-amber-50/70 p-3.5">
                            <div className="flex items-center gap-1.5 text-xs font-semibold text-amber-900">
                                <Icon icon="solar:danger-triangle-linear" className="size-4 text-amber-600" />
                                <span>
                                    {profile.publish_requirements.length} {profile.publish_requirements.length === 1 ? 'item' : 'items'} left before
                                    you can publish
                                </span>
                            </div>
                            <ul className="mt-2 space-y-1.5">
                                {profile.publish_requirements.map((req, idx) => (
                                    <li key={idx} className="flex items-center gap-2 text-[11.5px] text-amber-800">
                                        <span className="size-3.5 shrink-0 rounded-[4px] border border-amber-300 bg-white" aria-hidden />
                                        <span>{req}</span>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    )}

                    {/* Section 1: Investor Copy */}
                    <div className="space-y-4">
                        <div className="flex items-center justify-between border-b border-zinc-100 pb-2">
                            <h4 className="text-xs font-bold tracking-wider text-zinc-950 uppercase">Spotlight Details</h4>
                            <span className="text-[11px] text-zinc-400">What investors see on the public page</span>
                        </div>
                        {/* Sector & Batch */}
                        <div className="grid grid-cols-2 gap-3">
                            <div className="space-y-1.5">
                                <label className="block text-xs font-semibold text-zinc-800">Category / Sector</label>
                                <input
                                    type="text"
                                    value={sector}
                                    onChange={(e) => setSector(e.target.value)}
                                    placeholder="Enter your sector"
                                    className="w-full rounded-xl border border-zinc-200/90 bg-white px-3.5 py-2 text-xs text-zinc-900 shadow-2xs transition-colors placeholder:text-zinc-400 focus:border-zinc-400 focus:outline-none"
                                />
                            </div>
                            <div className="space-y-1.5">
                                <label className="block text-xs font-semibold text-zinc-800">Syndicate Cohort / Batch</label>
                                <input
                                    type="text"
                                    value={batch}
                                    onChange={(e) => setBatch(e.target.value)}
                                    placeholder="Enter your batch"
                                    className="w-full rounded-xl border border-zinc-200/90 bg-white px-3.5 py-2 text-xs text-zinc-900 shadow-2xs transition-colors placeholder:text-zinc-400 focus:border-zinc-400 focus:outline-none"
                                />
                            </div>
                        </div>

                        {/* One-Liner */}
                        <div className="space-y-1.5">
                            <div className="flex items-center justify-between">
                                <label className="block text-xs font-semibold text-zinc-800">One-Liner Proposition</label>
                                <span className={cn('font-mono text-[10.5px]', oneLiner.length > 110 ? 'font-bold text-amber-600' : 'text-zinc-400')}>
                                    {oneLiner.length} / 120
                                </span>
                            </div>
                            <input
                                type="text"
                                maxLength={120}
                                value={oneLiner}
                                onChange={(e) => setOneLiner(e.target.value)}
                                placeholder="Clear, concise one-sentence value proposition..."
                                className="w-full rounded-xl border border-zinc-200/90 bg-white px-3.5 py-2 text-xs text-zinc-900 shadow-2xs transition-colors placeholder:text-zinc-400 focus:border-zinc-400 focus:outline-none"
                            />
                            {errors.spotlight_one_liner && <p className="text-xs font-medium text-rose-600">{errors.spotlight_one_liner}</p>}
                        </div>

                        {/* Executive Summary */}
                        <div className="space-y-1.5">
                            <div className="flex items-center justify-between">
                                <label className="block text-xs font-semibold text-zinc-800">Executive Summary</label>
                                <span className={cn('font-mono text-[10.5px]', summary.length > 1200 ? 'font-bold text-amber-600' : 'text-zinc-400')}>
                                    {summary.length} / 5000
                                </span>
                            </div>
                            <textarea
                                rows={4}
                                maxLength={5000}
                                value={summary}
                                onChange={(e) => setSummary(e.target.value)}
                                placeholder="Detailed summary highlighting market opportunity, growth metrics, and traction..."
                                className="w-full resize-y rounded-xl border border-zinc-200/90 bg-white p-3 text-xs leading-relaxed text-zinc-900 shadow-2xs transition-colors placeholder:text-zinc-400 focus:border-zinc-400 focus:outline-none"
                            />
                            {errors.spotlight_summary && <p className="text-xs font-medium text-rose-600">{errors.spotlight_summary}</p>}
                        </div>
                    </div>

                    {/* Section 2: Pitch Deck Attachment */}
                    <div className="space-y-3 pt-2">
                        <div className="flex items-center justify-between border-b border-zinc-100 pb-2">
                            <h4 className="text-xs font-bold tracking-wider text-zinc-950 uppercase">Spotlight Pitch Deck</h4>
                            <span className="text-[11px] text-zinc-400">Required for investor portal</span>
                        </div>

                        {profile.pitch_deck ? (
                            <div className="space-y-3 rounded-xl border border-zinc-200/80 bg-[#FAFBFD] p-3.5">
                                <div className="flex items-center justify-between">
                                    <div className="flex min-w-0 items-center gap-2.5">
                                        <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-zinc-200/70 bg-zinc-100 text-zinc-500">
                                            <Icon icon="solar:document-text-linear" className="size-4.5" />
                                        </div>
                                        <div className="min-w-0">
                                            <p className="truncate text-xs font-semibold text-zinc-950">{profile.pitch_deck.original_filename}</p>
                                            <p className="text-[11px] text-zinc-400">{formatBytes(profile.pitch_deck.file_size)}</p>
                                        </div>
                                    </div>

                                    {profile.pitch_deck.is_reviewed && profile.pitch_deck.is_pdf ? (
                                        <span className="inline-flex items-center gap-1 rounded-full border border-emerald-200/80 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                                            <Icon icon="solar:check-circle-linear" className="size-3 text-emerald-600" />
                                            <span>Reviewed</span>
                                        </span>
                                    ) : profile.pitch_deck.is_reviewed && !profile.pitch_deck.is_pdf ? (
                                        <span className="inline-flex items-center gap-1 rounded-full border border-rose-200/80 bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700">
                                            <Icon icon="solar:danger-triangle-linear" className="size-3 text-rose-600" />
                                            <span>Not a PDF</span>
                                        </span>
                                    ) : (
                                        <span className="inline-flex items-center gap-1 rounded-full border border-amber-200/80 bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700">
                                            <Icon icon="solar:clock-circle-linear" className="size-3 text-amber-600" />
                                            <span>Pending Review</span>
                                        </span>
                                    )}
                                </div>

                                <div className="flex items-center justify-between border-t border-zinc-100 pt-1 text-xs">
                                    <a
                                        href={profile.pitch_deck.download_url}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="inline-flex items-center gap-1.5 rounded-lg border border-zinc-200/90 bg-white px-3 py-1.5 text-xs font-semibold text-zinc-800 shadow-2xs transition-colors hover:bg-zinc-50"
                                    >
                                        <Icon icon="solar:download-minimalistic-linear" className="size-3.5 text-zinc-500" />
                                        <span>{profile.pitch_deck.is_pdf ? 'Download PDF' : 'Download file'}</span>
                                    </a>

                                    {!profile.pitch_deck.is_reviewed && (
                                        <button
                                            type="button"
                                            onClick={markDeckReviewed}
                                            disabled={reviewingDeck}
                                            className="inline-flex items-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-800 shadow-2xs transition-colors hover:bg-emerald-100"
                                        >
                                            {reviewingDeck ? (
                                                <Icon icon="solar:refresh-linear" className="size-3 animate-spin" />
                                            ) : (
                                                <Icon icon="solar:check-circle-linear" className="size-3" />
                                            )}
                                            <span>Mark as Reviewed</span>
                                        </button>
                                    )}
                                </div>
                            </div>
                        ) : (
                            <div className="rounded-xl border border-dashed border-zinc-200 p-4 text-center">
                                <p className="text-xs font-medium text-zinc-400">No spotlight pitch deck uploaded.</p>
                            </div>
                        )}
                    </div>

                    {/* Section 3: PARAGON Audit & Badges */}
                    <div className="space-y-3 pt-2">
                        <div className="flex items-center justify-between border-b border-zinc-100 pb-2">
                            <h4 className="text-xs font-bold tracking-wider text-zinc-950 uppercase">PARAGON Audit & Badges</h4>
                            <div className="flex items-center gap-2">
                                {profile.overall_score != null && (
                                    <span
                                        className={cn(
                                            'rounded-full px-2 py-0.5 text-[10px] font-bold tracking-wide uppercase',
                                            bandChip(profile.overall_score),
                                        )}
                                    >
                                        {bandLabel(profile.overall_score)}
                                    </span>
                                )}
                                <span
                                    className={cn(
                                        'text-[12px] font-bold tabular-nums',
                                        profile.overall_score != null ? bandValTone(profile.overall_score) : 'text-zinc-400',
                                    )}
                                >
                                    {profile.overall_score ?? '—'}
                                    <span className="font-medium text-zinc-400">/100</span>
                                </span>
                            </div>
                        </div>

                        <div className="space-y-2">
                            <div className="flex items-center justify-between">
                                <p className="text-[11px] text-zinc-400">Toggle the checks an analyst verified during the audit.</p>
                                <span className="shrink-0 text-[11px] font-semibold text-zinc-500 tabular-nums">
                                    {profile.badges.filter((b) => b.is_verified).length}/{profile.badges.length} verified
                                </span>
                            </div>
                            <div className="grid grid-cols-1 gap-1.5 sm:grid-cols-2">
                                {profile.badges.map((b) => {
                                    const busy = badgeBusy === b.badge_type;
                                    return (
                                        <button
                                            key={b.badge_type}
                                            type="button"
                                            role="switch"
                                            aria-checked={b.is_verified}
                                            disabled={busy}
                                            onClick={() => toggleBadge(b.badge_type, !b.is_verified)}
                                            className={cn(
                                                'flex items-center gap-2.5 rounded-xl border px-3 py-2 text-left transition-colors disabled:opacity-60',
                                                b.is_verified
                                                    ? 'border-emerald-200/80 bg-emerald-50/60'
                                                    : 'border-zinc-200/80 bg-white hover:bg-zinc-50',
                                            )}
                                        >
                                            <span
                                                className={cn(
                                                    'relative inline-flex h-4 w-7 shrink-0 items-center rounded-full transition-colors',
                                                    b.is_verified ? 'bg-emerald-500' : 'bg-zinc-300',
                                                )}
                                            >
                                                <span
                                                    className={cn(
                                                        'inline-block size-3 transform rounded-full bg-white shadow-sm transition-transform',
                                                        b.is_verified ? 'translate-x-3.5' : 'translate-x-0.5',
                                                    )}
                                                />
                                            </span>
                                            <span
                                                className={cn(
                                                    'flex-1 truncate text-[11px] font-semibold',
                                                    b.is_verified ? 'text-emerald-800' : 'text-zinc-500',
                                                )}
                                            >
                                                {b.label}
                                            </span>
                                            {busy ? (
                                                <Icon icon="solar:refresh-linear" className="size-3.5 shrink-0 animate-spin text-zinc-400" />
                                            ) : b.is_verified ? (
                                                <Icon icon="solar:check-circle-bold" className="size-4 shrink-0 text-emerald-600" />
                                            ) : null}
                                        </button>
                                    );
                                })}
                            </div>
                        </div>
                    </div>
                </div>

                {errors.publish && (
                    <div className="shrink-0 border-t border-rose-100 bg-rose-50 px-6 py-2.5 text-[11.5px] font-medium text-rose-700">
                        {errors.publish}
                    </div>
                )}

                {/* ── Sticky Action Footer ─────────────────────────────────── */}
                <div className="flex shrink-0 items-center justify-between gap-3 border-t border-zinc-100 bg-[#FAFBFD] px-6 py-3.5">
                    <button
                        type="button"
                        onClick={onClose}
                        className="rounded-xl px-3.5 py-2 text-xs font-medium text-zinc-500 transition-colors hover:bg-zinc-100 hover:text-zinc-800"
                    >
                        Close
                    </button>

                    <div className="flex items-center gap-2">
                        <button
                            type="button"
                            onClick={() => saveCopy()}
                            disabled={saving}
                            className="flex items-center gap-1.5 rounded-xl border border-zinc-200 bg-white px-3.5 py-2 text-xs font-semibold text-zinc-800 shadow-2xs transition-colors hover:bg-zinc-50 disabled:opacity-50"
                        >
                            {saving ? (
                                <Icon icon="solar:refresh-linear" className="size-3.5 animate-spin" />
                            ) : (
                                <Icon icon="solar:diskette-linear" className="size-3.5 text-zinc-500" />
                            )}
                            <span>Save Copy</span>
                        </button>

                        {profile.is_published ? (
                            <button
                                type="button"
                                onClick={() => togglePublish(false)}
                                disabled={publishing}
                                className="flex items-center gap-1.5 rounded-xl border border-zinc-200 bg-white px-3.5 py-2 text-xs font-semibold text-rose-700 shadow-2xs transition-colors hover:bg-rose-50"
                            >
                                {publishing ? (
                                    <Icon icon="solar:refresh-linear" className="size-3.5 animate-spin" />
                                ) : (
                                    <Icon icon="solar:eye-closed-linear" className="size-3.5 text-rose-600" />
                                )}
                                <span>Unpublish</span>
                            </button>
                        ) : (
                            <button
                                type="button"
                                onClick={() => togglePublish(true)}
                                disabled={publishing || !canPublish}
                                title={canPublish ? undefined : 'Complete the requirements above to publish'}
                                className={cn(
                                    'flex items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-semibold shadow-2xs transition-colors',
                                    canPublish
                                        ? 'bg-zinc-950 text-white hover:bg-zinc-800'
                                        : 'cursor-not-allowed border border-zinc-200 bg-white text-zinc-400',
                                )}
                            >
                                {publishing ? (
                                    <Icon icon="solar:refresh-linear" className="size-3.5 animate-spin" />
                                ) : canPublish ? (
                                    <Icon icon="solar:crown-linear" className="size-3.5 text-amber-300" />
                                ) : (
                                    <Icon icon="solar:lock-linear" className="size-3.5 text-zinc-400" />
                                )}
                                <span>Publish to Spotlight</span>
                            </button>
                        )}
                    </div>
                </div>
            </div>
        </div>
    );
}

// ─── Main Spotlight Workspace ─────────────────────────────────────────────────

export default function SpotlightIndex({ profiles, activeStatus, activeSector, search: initialSearch, sectors, totals }: PageProps) {
    const [search, setSearch] = useState(initialSearch);
    const [activeDrawerProfile, setActiveDrawerProfile] = useState<SpotlightProfile | null>(null);
    const [isSectorDropdownOpen, setIsSectorDropdownOpen] = useState(false);

    const sectorDropdownRef = useRef<HTMLDivElement>(null);

    // Synchronize activeDrawerProfile with latest Inertia page props
    useEffect(() => {
        if (activeDrawerProfile) {
            const updated = profiles.data.find((p) => p.id === activeDrawerProfile.id);
            if (updated) {
                setActiveDrawerProfile(updated);
            }
        }
    }, [profiles, activeDrawerProfile]);

    const applyFilters = useCallback(
        (overrides: Record<string, string | undefined>) => {
            const query = buildParams(overrides, { activeStatus, activeSector, search });
            router.get('/admin/investors/spotlight', query, { replace: true, preserveState: true });
        },
        [activeStatus, activeSector, search],
    );

    useEffect(() => {
        if (search === initialSearch) return;
        const t = setTimeout(() => {
            applyFilters({ search });
        }, 300);
        return () => clearTimeout(t);
    }, [search, applyFilters, initialSearch]);

    useEffect(() => {
        function handleClickOutside(e: MouseEvent) {
            if (sectorDropdownRef.current && !sectorDropdownRef.current.contains(e.target as Node)) {
                setIsSectorDropdownOpen(false);
            }
        }
        document.addEventListener('mousedown', handleClickOutside);
        return () => document.removeEventListener('mousedown', handleClickOutside);
    }, []);

    return (
        <AdminLayout>
            <Head title="Spotlight Management — Admin" />

            {/* ── Main Full-Height Container ───────────────────────────────────── */}
            <div className="flex h-full max-h-full min-w-0 flex-1 flex-col overflow-hidden rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-xs lg:rounded-[22px] lg:p-7">
                {/* ── Top Bar ─────────────────────────────────────────────────── */}
                <div className="mb-4 flex shrink-0 items-center justify-between">
                    <div>
                        <h1 className="text-xl font-bold tracking-tight text-zinc-950">Spotlight Management</h1>
                    </div>

                    <button
                        type="button"
                        onClick={() => router.get('/admin/founder/founders')}
                        className="flex items-center gap-1.5 rounded-xl border border-zinc-200/90 bg-white px-3 py-1.5 text-xs font-semibold text-zinc-700 shadow-2xs transition-colors hover:bg-zinc-50"
                    >
                        <Icon icon="solar:users-group-two-rounded-linear" className="size-3.5 text-zinc-500" />
                        <span>Founder Pipeline</span>
                    </button>
                </div>

                {/* ── Tabs & Metric Counters ──────────────────────────────────── */}
                <div className="mb-4 flex shrink-0 items-center justify-between gap-4 border-b border-zinc-100 pb-3">
                    {/* Navigation Tabs */}
                    <div className="flex items-center gap-1.5 overflow-x-auto">
                        {(
                            [
                                { key: 'all', label: 'All Startups' },
                                { key: 'published', label: 'Published' },
                                { key: 'ready', label: 'Ready to Publish' },
                                { key: 'needs_review', label: 'Needs Review' },
                            ] as const
                        ).map(({ key, label }) => {
                            const isSelected = activeStatus === key;
                            const count =
                                key === 'all'
                                    ? totals?.all
                                    : key === 'published'
                                      ? totals?.published
                                      : key === 'ready'
                                        ? totals?.ready
                                        : totals?.needs_review;

                            return (
                                <button
                                    key={key}
                                    type="button"
                                    onClick={() => applyFilters({ status: key === 'all' ? '' : key })}
                                    className={cn(
                                        'flex shrink-0 items-center gap-1.5 rounded-xl px-3 py-1.5 text-xs font-medium transition-all duration-150',
                                        isSelected
                                            ? 'border border-zinc-200/80 bg-zinc-100 font-semibold text-zinc-950 shadow-2xs'
                                            : 'border border-transparent text-zinc-500 hover:bg-zinc-50 hover:text-zinc-900',
                                    )}
                                >
                                    <span>{label}</span>
                                    {count !== undefined && count > 0 && (
                                        <span
                                            className={cn(
                                                'py-0.2 rounded-full px-1.5 text-[10.5px] font-bold tabular-nums',
                                                isSelected ? 'bg-zinc-950 text-white' : 'bg-zinc-200/70 text-zinc-600',
                                            )}
                                        >
                                            {count}
                                        </span>
                                    )}
                                </button>
                            );
                        })}
                    </div>

                    {/* Compact Metrics */}
                    <div className="hidden items-center gap-5 text-xs sm:flex">
                        <div className="flex items-center gap-1.5">
                            <span className="text-zinc-400">Total:</span>
                            <span className="font-semibold text-zinc-950 tabular-nums">{totals?.all ?? 0}</span>
                        </div>
                        <div className="flex items-center gap-1.5">
                            <span className="text-zinc-400">Live in Spotlight:</span>
                            <span className="font-semibold text-emerald-600 tabular-nums">{totals?.published ?? 0}</span>
                        </div>
                        <div className="flex items-center gap-1.5">
                            <span className="text-zinc-400">Ready:</span>
                            <span className="font-semibold text-zinc-950 tabular-nums">{totals?.ready ?? 0}</span>
                        </div>
                    </div>
                </div>

                {/* ── Search & Sector Filter ──────────────────────────────────── */}
                <div className="mb-3 flex shrink-0 items-center justify-between gap-3">
                    <div className="relative w-full max-w-md">
                        <Icon
                            icon="solar:minimalistic-magnifer-linear"
                            className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-zinc-400"
                        />
                        <input
                            type="text"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Search startup name, sector, or one-liner..."
                            className="w-full rounded-xl border border-zinc-200/90 bg-white py-1.5 pr-8 pl-9 text-xs text-zinc-900 shadow-2xs transition-colors placeholder:text-zinc-400 focus:border-zinc-400 focus:outline-none"
                        />
                        {search && (
                            <button
                                onClick={() => setSearch('')}
                                className="absolute top-1/2 right-2.5 -translate-y-1/2 text-zinc-400 hover:text-zinc-700"
                            >
                                <Icon icon="solar:close-circle-linear" className="size-3.5" />
                            </button>
                        )}
                    </div>

                    <div className="relative shrink-0" ref={sectorDropdownRef}>
                        <button
                            type="button"
                            onClick={() => setIsSectorDropdownOpen(!isSectorDropdownOpen)}
                            className="flex h-8 items-center gap-2 rounded-xl border border-zinc-200/90 bg-white px-3 text-xs font-medium text-zinc-800 shadow-2xs transition-colors hover:bg-zinc-50"
                        >
                            <span>{activeSector === 'all' ? 'All sectors' : activeSector}</span>
                            <Icon icon="solar:alt-arrow-down-linear" className="size-3 text-zinc-400" />
                        </button>

                        {isSectorDropdownOpen && (
                            <div className="animate-in fade-in-0 zoom-in-95 absolute top-full right-0 z-30 mt-1.5 w-48 overflow-hidden rounded-2xl border border-zinc-200 bg-white p-1.5 shadow-xl duration-150">
                                <button
                                    type="button"
                                    onClick={() => {
                                        applyFilters({ sector: 'all' });
                                        setIsSectorDropdownOpen(false);
                                    }}
                                    className={cn(
                                        'flex w-full items-center justify-between rounded-xl px-3 py-1.5 text-left text-xs transition-colors',
                                        activeSector === 'all' ? 'bg-zinc-100 font-semibold text-zinc-950' : 'text-zinc-700 hover:bg-zinc-50',
                                    )}
                                >
                                    <span>All sectors</span>
                                    {activeSector === 'all' && <Icon icon="solar:check-read-linear" className="size-3.5 text-zinc-900" />}
                                </button>

                                {sectors.map((s) => (
                                    <button
                                        key={s}
                                        type="button"
                                        onClick={() => {
                                            applyFilters({ sector: s });
                                            setIsSectorDropdownOpen(false);
                                        }}
                                        className={cn(
                                            'flex w-full items-center justify-between rounded-xl px-3 py-1.5 text-left text-xs transition-colors',
                                            activeSector === s ? 'bg-zinc-100 font-semibold text-zinc-950' : 'text-zinc-700 hover:bg-zinc-50',
                                        )}
                                    >
                                        <span className="truncate pr-2">{s}</span>
                                        {activeSector === s && <Icon icon="solar:check-read-linear" className="size-3.5 text-zinc-900" />}
                                    </button>
                                ))}
                            </div>
                        )}
                    </div>
                </div>

                {/* ── Table Container with Fixed Non-Scrolling Header ─────────── */}
                <div className="flex min-h-0 flex-1 flex-col justify-between overflow-hidden">
                    {/* Fixed Table Header */}
                    <div className="flex shrink-0 items-center gap-4 border-b border-zinc-100 px-4 py-2 text-[11px] font-semibold tracking-wider text-zinc-400 uppercase select-none">
                        <div className="min-w-0 flex-1">Startup / Value Proposition</div>
                        <div className="w-36 shrink-0">Sector</div>
                        <div className="w-28 shrink-0">PARAGON Score</div>
                        <div className="w-32 shrink-0">Pitch Deck</div>
                        <div className="w-28 shrink-0">Status</div>
                        <div className="w-32 shrink-0 text-right">Action</div>
                    </div>

                    {/* Scrollable Rows */}
                    <div className="no-scrollbar min-h-0 flex-1 divide-y divide-zinc-100 overflow-y-auto">
                        {profiles.data.length === 0 ? (
                            <div className="flex flex-col items-center justify-center py-16 text-center">
                                <p className="text-xs text-zinc-400">No spotlight startups found matching this filter.</p>
                            </div>
                        ) : (
                            profiles.data.map((p) => (
                                <div
                                    key={p.id}
                                    onClick={() => setActiveDrawerProfile(p)}
                                    className="group flex cursor-pointer items-center gap-4 px-4 py-3 text-xs transition-colors duration-150 hover:bg-zinc-50/80"
                                >
                                    {/* Startup & Value Proposition */}
                                    <div className="flex min-w-0 flex-1 items-center gap-3">
                                        <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl border border-zinc-200 bg-zinc-100 text-[11px] font-bold text-zinc-700">
                                            {getInitials(p.company_name)}
                                        </div>
                                        <div className="min-w-0 pr-2">
                                            <span className="block truncate text-[13px] font-semibold text-zinc-900 group-hover:underline">
                                                {p.company_name}
                                            </span>
                                            <span className="block truncate text-[11.5px] font-normal text-zinc-400">
                                                {p.spotlight_one_liner || 'One-liner not configured'}
                                            </span>
                                        </div>
                                    </div>

                                    {/* Sector */}
                                    <div className="w-36 shrink-0">
                                        <span className="block truncate text-[12px] font-medium text-zinc-800">{p.sector}</span>
                                        {p.batch && <span className="block truncate text-[11px] font-normal text-zinc-400">{p.batch}</span>}
                                    </div>

                                    {/* Score */}
                                    <div className="w-28 shrink-0">
                                        <span className="inline-flex items-center gap-1 text-[11.5px] font-bold text-zinc-900">
                                            <span>Score {p.overall_score ?? '—'}</span>
                                        </span>
                                        <span className="block text-[10.5px] font-normal text-zinc-400">
                                            {p.verified_badges_count} badges verified
                                        </span>
                                    </div>

                                    {/* Pitch Deck */}
                                    <div className="w-32 shrink-0">
                                        {p.pitch_deck ? (
                                            p.has_reviewed_pitch_deck ? (
                                                <span className="inline-flex items-center gap-1 rounded-full border border-emerald-200/70 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-medium text-emerald-700">
                                                    <Icon icon="solar:check-circle-linear" className="size-3 text-emerald-600" />
                                                    <span>Reviewed</span>
                                                </span>
                                            ) : (
                                                <span className="inline-flex items-center gap-1 rounded-full border border-amber-200/70 bg-amber-50 px-2.5 py-0.5 text-[11px] font-medium text-amber-700">
                                                    <Icon icon="solar:clock-circle-linear" className="size-3 text-amber-600" />
                                                    <span>Needs Review</span>
                                                </span>
                                            )
                                        ) : (
                                            <span className="text-[11px] text-zinc-300 italic">No deck</span>
                                        )}
                                    </div>

                                    {/* Status */}
                                    <div className="w-28 shrink-0">
                                        {p.is_published ? (
                                            <span className="inline-flex items-center gap-1.5 rounded-full border border-emerald-200/70 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                                                <span className="size-1.5 rounded-full bg-emerald-500" />
                                                <span>Published</span>
                                            </span>
                                        ) : (
                                            <span className="inline-flex items-center rounded-full border border-zinc-200 bg-zinc-100 px-2.5 py-0.5 text-xs font-medium text-zinc-500">
                                                Unpublished
                                            </span>
                                        )}
                                    </div>

                                    {/* Single Action Button */}
                                    <div className="w-32 shrink-0 text-right">
                                        <button
                                            type="button"
                                            onClick={(e) => {
                                                e.stopPropagation();
                                                setActiveDrawerProfile(p);
                                            }}
                                            className="rounded-lg border border-zinc-200/80 bg-white px-3 py-1 text-xs font-semibold whitespace-nowrap text-zinc-700 shadow-2xs transition-colors hover:bg-zinc-50"
                                        >
                                            Review & Edit
                                        </button>
                                    </div>
                                </div>
                            ))
                        )}
                    </div>

                    {/* Footer */}
                    <div className="flex shrink-0 flex-wrap items-center justify-between gap-3 border-t border-zinc-100 pt-3 text-xs text-zinc-400">
                        <p>
                            Showing {profiles.from ?? 0} to {profiles.to ?? 0} of {profiles.total} startups
                        </p>
                        <div className="flex items-center gap-4">
                            <p className="font-medium text-zinc-600">{totals?.published ?? 0} live on Investor Portal</p>
                            {profiles.links.length > 3 && (
                                <div className="flex items-center gap-1">
                                    {profiles.links.map((link, i) => (
                                        <button
                                            key={i}
                                            type="button"
                                            onClick={() => link.url && router.get(link.url, {}, { preserveScroll: true, preserveState: true })}
                                            disabled={!link.url}
                                            className={cn(
                                                'rounded-md px-2 py-1 text-xs font-medium',
                                                link.active
                                                    ? 'bg-zinc-950 font-bold text-white'
                                                    : link.url
                                                      ? 'text-zinc-600 hover:bg-zinc-100'
                                                      : 'cursor-not-allowed text-zinc-300',
                                            )}
                                        >
                                            {paginationLabel(link.label)}
                                        </button>
                                    ))}
                                </div>
                            )}
                        </div>
                    </div>
                </div>

                {/* ── Slide-Over Drawer ────────────────────────────────────────── */}
                {activeDrawerProfile && (
                    <SpotlightDrawer
                        profile={activeDrawerProfile}
                        onClose={() => setActiveDrawerProfile(null)}
                        onUpdateProfile={(updated) => setActiveDrawerProfile(updated)}
                    />
                )}
            </div>
        </AdminLayout>
    );
}

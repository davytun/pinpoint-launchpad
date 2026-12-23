import AnalyticsShell, { AnalyticsCard } from '@/components/admin/AnalyticsShell';
import {
    CohortsAndAudienceCard,
    DonutBreakdownCard,
    EcosystemFunnelCard,
    formatGrowthCurrency,
    MonthlyGrowthCard,
    ReadinessBandsCard,
    type GrowthCurrency,
    type GrowthData,
} from '@/components/admin/GrowthInsightsSection';

interface PageProps extends GrowthData {
    date_range: 'all' | '7d' | '30d' | '90d' | 'ytd' | '12m';
    currency: GrowthCurrency;
}

export default function AdminGrowth(props: PageProps) {
    const { date_range, currency, ribbon } = props;
    const planTotal = props.plan_mix.reduce((s, p) => s + p.count, 0);
    const outreachTotal = props.outreach_breakdown.reduce((s, o) => s + o.value, 0);

    return (
        <AnalyticsShell
            title="Growth analytics"
            subtitle="Monthly signups, acquisition cohorts, conversion funnel, and outreach velocity"
            activeTab="growth"
            dateRange={date_range}
            currency={currency}
        >
            <AnalyticsCard className="mb-6">
                <div className="grid grid-cols-2 divide-y divide-zinc-100 sm:grid-cols-4 sm:divide-x sm:divide-y-0">
                    <div className="p-5">
                        <p className="text-[11px] font-semibold tracking-wide text-zinc-500 uppercase">Total signups</p>
                        <p className="mt-2 text-[24px] font-semibold text-zinc-950 tabular-nums">{ribbon.signups.total}</p>
                        <p className="mt-1 text-[11.5px] text-zinc-500 tabular-nums">
                            {ribbon.signups.founders} founders · {ribbon.signups.investors} investors · {ribbon.signups.subscribers} subs
                        </p>
                    </div>
                    <div className="p-5">
                        <p className="text-[11px] font-semibold tracking-wide text-zinc-500 uppercase">Paid customers</p>
                        <p className="mt-2 text-[24px] font-semibold text-zinc-950 tabular-nums">{ribbon.paid.total}</p>
                        <p className="mt-1 text-[11.5px] text-emerald-600 tabular-nums">{ribbon.paid.conversion_pct}% scan-to-paid</p>
                    </div>
                    <div className="p-5">
                        <p className="text-[11px] font-semibold tracking-wide text-zinc-500 uppercase">Revenue ({currency})</p>
                        <p className="mt-2 text-[24px] font-semibold text-zinc-950 tabular-nums">
                            {formatGrowthCurrency(ribbon.revenue.total, currency)}
                        </p>
                        <p className="mt-1 text-[11.5px] text-zinc-500 tabular-nums">
                            {formatGrowthCurrency(ribbon.revenue.this_month, currency)} this month
                        </p>
                    </div>
                    <div className="p-5">
                        <p className="text-[11px] font-semibold tracking-wide text-zinc-500 uppercase">People contacted</p>
                        <p className="mt-2 text-[24px] font-semibold text-zinc-950 tabular-nums">{ribbon.contacted.total}</p>
                        <p className="mt-1 text-[11.5px] text-zinc-500 tabular-nums">
                            {ribbon.contacted.scans} scans · {ribbon.contacted.inquiries} inquiries · {ribbon.contacted.calls} calls
                        </p>
                    </div>
                </div>
            </AnalyticsCard>

            <div className="grid grid-cols-1 gap-4 lg:grid-cols-3">
                <div className="flex flex-col gap-4 lg:col-span-2">
                    <MonthlyGrowthCard data={props} />
                    <EcosystemFunnelCard funnel={props.funnel} />
                    <ReadinessBandsCard scoreBands={props.score_bands} />
                </div>

                <div className="flex flex-col gap-4">
                    <DonutBreakdownCard
                        title="Plan mix"
                        subtitle={`Paid tiers (${currency})`}
                        centerValue={planTotal}
                        centerLabel="Paid"
                        items={props.plan_mix.map((p) => ({
                            label: p.label,
                            value: p.count,
                            color: p.color,
                            extra: formatGrowthCurrency(p.revenue, currency),
                        }))}
                        formatRight={(item) => (
                            <span>
                                {item.value} <span className="ml-1 text-[11px] font-normal text-zinc-400">{item.extra}</span>
                            </span>
                        )}
                    />
                    <DonutBreakdownCard
                        title="Outreach status"
                        subtitle="Inquiries, PIA & contacted scans"
                        centerValue={outreachTotal}
                        centerLabel="Leads"
                        items={props.outreach_breakdown}
                        formatRight={(item) => {
                            const share = outreachTotal > 0 ? Math.round((item.value / outreachTotal) * 100) : 0;
                            return (
                                <span>
                                    {item.value} <span className="ml-1 text-[11px] font-normal text-zinc-400">{share}%</span>
                                </span>
                            );
                        }}
                    />
                    <CohortsAndAudienceCard data={props} />
                </div>
            </div>
        </AnalyticsShell>
    );
}

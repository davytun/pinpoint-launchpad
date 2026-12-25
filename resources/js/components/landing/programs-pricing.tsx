import LandingCta from '@/components/landing/landing-cta';
import { Check } from 'lucide-react';

type Plan = {
    name: string;
    badge: string;
    price: string;
    unit: string;
    note?: string;
    description: string;
    bestFor?: string;
    features: string[];
    cta: string;
    href: string;
    featured?: boolean;
};

const PLANS: Plan[] = [
    {
        name: 'Concept / Pre-Seed',
        badge: 'Stage 01',
        price: '₦450,000',
        unit: 'fixed fee',
        note: 'Founders in Nigeria. Everywhere else: $600 (USD)',
        description: 'Get your foundations right before your first investor conversation.',
        bestFor: 'founders preparing for angel or pre-seed conversations.',
        features: [
            'Legal foundations checked: incorporation, ownership and cap table, core IP and your primary licence',
            'Data protection basics confirmed',
            'PARAGON readiness score across all seven dimensions, calibrated to your stage',
            'Structured founder Q&A on the platform, with nothing to schedule',
            'Clear report, with findings ranked by what investors care about most',
            'Step-by-step action plan, a video walkthrough of your results, and access to our weekly readiness clinic',
            'Eligible for a Verified Profile you can share with investors',
        ],
        cta: 'Start Assessment',
        href: '/assessment',
    },
    {
        name: 'Seed / Early Traction',
        badge: 'Stage 02',
        price: '$1,750',
        unit: 'fixed fee',
        note: 'Priced in US dollars',
        description: 'Show that your traction holds up under diligence.',
        bestFor: 'startups with paying customers preparing for a seed round.',
        features: [
            'Everything in Stage 1',
            'Key contracts checked for the clauses investors probe: change of control, exclusivity and IP',
            "Governance records and shareholders' agreement reviewed",
            'Fully diluted cap table, including SAFEs, convertible notes and option pool',
            'Revenue, burn and headline metrics tied to your own records',
            'Unit economics and LTV:CAC calculated on a standard basis from your data',
            'Regulatory check for your primary activity, plus litigation and registry searches',
            'Legal findings reviewed by a qualified partner law firm',
        ],
        cta: 'Start Assessment',
        href: '/assessment',
        featured: true,
    },
    {
        name: 'Seed+ / Growth',
        badge: 'Stage 03',
        price: '$3,500',
        unit: 'one market',
        note: 'Priced in US dollars. Plus $1,350 for each extra market',
        description: 'Investor-grade readiness for complex and cross-border businesses.',
        bestFor: 'growth-stage startups preparing for Series A or expanding across borders.',
        features: [
            'Everything in Stage 2',
            'In-depth review of your primary market, including one regulated activity, by a local partner law firm',
            'Additional markets added at a fixed price per market',
            'Regulatory deep-dive: licence conditions, compliance filings and regulator correspondence',
            'Group structure, intercompany arrangements and investor rights from earlier rounds',
            'Material contracts and IP reviewed across every market you operate in',
            "Data room scored for readiness against Pinpoint's standard index",
            'Two-page executive summary for boards and investment committees',
            'Senior review of every report',
        ],
        cta: 'Start Assessment',
        href: '/assessment',
    },
];

export default function ProgramsPricing() {
    return (
        <section id="pricing" className="relative z-10 w-full scroll-mt-24 bg-[#F4F4F2] py-16 font-sans sm:py-20 md:py-24">
            <div className="mx-auto w-full max-w-6xl px-6 md:px-8">
                <div className="mx-auto max-w-2xl text-center">
                    <span className="inline-flex rounded-full bg-white px-3.5 py-1 text-xs font-medium text-zinc-500 shadow-sm">
                        Pricing Plan
                    </span>
                    <h2 className="font-display mt-5 text-3xl font-bold tracking-tight text-[#1B2A4A] sm:text-4xl md:text-5xl md:leading-[1.12]">
                        Choose the Assessment for your stage.
                    </h2>
                    <p className="mx-auto mt-4 max-w-xl text-sm leading-relaxed text-zinc-500 sm:text-base">
                        Start free with Self-Scan. Paid Assessment fees are fixed for the work delivered, not contingent on whether you raise capital.
                    </p>
                </div>

                <div className="mt-12 grid grid-cols-1 items-stretch gap-5 lg:grid-cols-3 lg:gap-6">
                    {PLANS.map((plan) => (
                        <article
                            key={plan.name}
                            className="flex h-full flex-col rounded-[1.75rem] border border-zinc-200/80 bg-white p-6 shadow-[0_8px_30px_rgba(15,23,42,0.04)] sm:p-7"
                        >
                            <div className="flex items-start justify-between gap-3">
                                <h3 className="text-lg font-bold tracking-tight text-[#1B2A4A] sm:text-xl">{plan.name}</h3>
                                <span className="inline-flex shrink-0 items-center rounded-full bg-[#F0F0EE] px-2.5 py-1 text-[11px] font-semibold text-zinc-600">
                                    {plan.badge}
                                </span>
                            </div>

                            <div className="mt-5 flex items-baseline gap-1.5">
                                <span className="font-display text-[2.35rem] leading-none font-bold tracking-tight text-zinc-950">
                                    {plan.price}
                                </span>
                                <span className="text-sm text-zinc-400">/{plan.unit}</span>
                            </div>
                            {plan.note ? <p className="mt-1.5 text-xs text-zinc-400">{plan.note}</p> : null}

                            <p className="mt-4 text-sm leading-relaxed text-zinc-500">{plan.description}</p>
                            {plan.bestFor ? <p className="mt-2 text-xs text-zinc-400 italic">Best for: {plan.bestFor}</p> : null}

                            <div className="mt-6 flex-1 rounded-2xl border border-zinc-200 bg-white p-4 sm:p-5">
                                <p className="text-sm font-semibold text-[#1B2A4A]">What&apos;s included</p>
                                <ul className="mt-4 space-y-3.5">
                                    {plan.features.map((item) => (
                                        <li key={item} className="flex items-start gap-2.5 text-sm text-zinc-500">
                                            <span className="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-[#F0F0EE] text-zinc-500">
                                                <Check className="size-3 stroke-[2.5]" aria-hidden />
                                            </span>
                                            <span>{item}</span>
                                        </li>
                                    ))}
                                </ul>
                            </div>

                            <LandingCta
                                href={plan.href}
                                tone={plan.featured ? 'navy' : 'outline'}
                                direction="right"
                                className="mt-6 w-full justify-between"
                            >
                                {plan.cta}
                            </LandingCta>
                        </article>
                    ))}
                </div>
            </div>
        </section>
    );
}

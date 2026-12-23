import { PinpointLogo } from '@/components/pinpoint-logo';
import PrivacyConsent from '@/components/privacy-consent';
import { Link, useForm } from '@inertiajs/react';
import { Facebook, Instagram, Linkedin, Twitter } from 'lucide-react';
import React from 'react';

export default function Footer() {
    const { data, setData, post, processing, errors, reset, wasSuccessful } = useForm({
        email: '',
    });

    const handleSubscribe = (e: React.FormEvent) => {
        e.preventDefault();
        post(route('newsletter.store'), {
            preserveScroll: true,
            onSuccess: () => reset(),
        });
    };

    return (
        <footer className="relative z-10 w-full bg-[#0D1325] py-12 font-sans text-zinc-300 md:py-16">
            <div className="mx-auto max-w-5xl px-6 md:px-8">
                <div className="grid grid-cols-1 gap-10 md:grid-cols-3 md:gap-12">
                    {/* Brand Column */}
                    <div className="space-y-4">
                        <PinpointLogo height={26} variant="white" />
                        <p className="max-w-xs text-sm leading-relaxed text-zinc-400 md:text-base">
                            Helping founders build investment-readiness profiles investors can review on Pinpoint.
                        </p>
                        <p className="text-xs text-zinc-500 md:text-sm">© {new Date().getFullYear()} Pinpoint Launchpad.</p>
                    </div>

                    {/* Newsletter Column */}
                    <div className="space-y-3">
                        <h4 className="text-xs font-bold tracking-widest text-zinc-400 uppercase md:text-sm">Subscribe to Updates</h4>
                        <p className="text-sm leading-relaxed text-zinc-400 md:text-base">
                            Stay up-to-date with our verification cycle cohort releases, checklists, and platform news.
                        </p>
                        {wasSuccessful ? (
                            <div className="text-sm font-bold text-[#93C5FD] transition-all duration-300">✓ Thank you for subscribing!</div>
                        ) : (
                            <form onSubmit={handleSubscribe} className="mt-2 max-w-sm space-y-2">
                                <div className="relative flex items-center">
                                    <input
                                        type="email"
                                        placeholder="Enter your email"
                                        required
                                        value={data.email}
                                        onChange={(e) => setData('email', e.target.value)}
                                        className="h-10 w-full rounded-full border border-white/10 bg-white/5 pr-28 pl-4 text-xs text-white placeholder-zinc-500 transition-colors focus:border-zinc-700 focus:outline-none md:text-sm"
                                    />
                                    <button
                                        type="submit"
                                        disabled={processing}
                                        className="absolute top-1 right-1 flex h-8 cursor-pointer items-center justify-center rounded-full bg-white px-4 text-xs font-bold text-[#0D1325] transition-colors hover:bg-zinc-200 disabled:opacity-50 md:text-sm"
                                    >
                                        Subscribe
                                    </button>
                                </div>
                                <PrivacyConsent variant="subscribe" tone="dark" />
                            </form>
                        )}
                        {errors.email && <p className="mt-1 text-xs text-red-400 md:text-sm">{errors.email}</p>}
                    </div>

                    {/* Legal & Socials (Right Aligned on desktop) */}
                    <div className="flex flex-col gap-4 md:items-end">
                        <h4 className="text-xs font-bold tracking-widest text-zinc-400 uppercase md:text-sm">Explore</h4>
                        <nav aria-label="Footer" className="grid grid-cols-2 gap-x-5 gap-y-3 text-sm font-semibold md:flex md:flex-col md:items-end md:gap-2.5 md:text-base">
                            <Link href="/assessment" className="col-span-2 text-left transition-colors outline-none hover:text-white md:text-right">
                                Pinpoint Investment Assessment
                            </Link>
                            <Link href="/investor" className="text-left transition-colors outline-none hover:text-white md:text-right">
                                For investors
                            </Link>
                            <Link href="/about" className="text-left transition-colors outline-none hover:text-white md:text-right">
                                About Pinpoint
                            </Link>
                            <Link href="/" className="text-left transition-colors outline-none hover:text-white md:text-right">
                                For founders
                            </Link>
                            <a href="/blog" className="text-left transition-colors outline-none hover:text-white md:text-right">
                                Blog
                            </a>
                            <div className="col-span-2 mt-2 grid grid-cols-2 gap-x-5 gap-y-3 border-t border-white/10 pt-5 text-zinc-400 md:mt-0 md:flex md:flex-col md:items-end md:gap-2.5 md:border-0 md:pt-0">
                                <Link href="/terms" className="text-left transition-colors outline-none hover:text-white md:text-right">
                                    Terms & Conditions
                                </Link>
                                <Link href="/privacy" className="text-left transition-colors outline-none hover:text-white md:text-right">
                                    Privacy Notice
                                </Link>
                                <Link href="/investor-terms" className="text-left transition-colors outline-none hover:text-white md:text-right">
                                    Investor Terms
                                </Link>
                                <Link href="/cookies" className="text-left transition-colors outline-none hover:text-white md:text-right">
                                    Cookies Policy
                                </Link>
                            </div>
                        </nav>

                        {/* Social Icons */}
                        <div className="flex items-center gap-3 pt-2">
                            <a
                                href="https://www.instagram.com/pinpoint_launchpad?cnvx=MWh6MGdtbDZ5cmg4ag=="
                                target="_blank"
                                rel="noopener noreferrer"
                                className="flex h-8 w-8 items-center justify-center rounded-full border border-white/10 bg-white/5 text-zinc-400 transition-colors hover:border-white/20 hover:text-white"
                                aria-label="Instagram"
                            >
                                <Instagram className="h-3.5 w-3.5" />
                            </a>
                            <a
                                href="https://www.facebook.com/share/1H64rrzUKS/"
                                target="_blank"
                                rel="noopener noreferrer"
                                className="flex h-8 w-8 items-center justify-center rounded-full border border-white/10 bg-white/5 text-zinc-400 transition-colors hover:border-white/20 hover:text-white"
                                aria-label="Facebook"
                            >
                                <Facebook className="h-3.5 w-3.5" />
                            </a>
                            <a
                                href="https://x.com/PinpointLaunchp"
                                target="_blank"
                                rel="noopener noreferrer"
                                className="flex h-8 w-8 items-center justify-center rounded-full border border-white/10 bg-white/5 text-zinc-400 transition-colors hover:border-white/20 hover:text-white"
                                aria-label="Twitter (X)"
                            >
                                <Twitter className="h-3.5 w-3.5" />
                            </a>
                            <a
                                href="https://www.linkedin.com/company/pinpointlaunchpad/"
                                target="_blank"
                                rel="noopener noreferrer"
                                className="flex h-8 w-8 items-center justify-center rounded-full border border-white/10 bg-white/5 text-zinc-400 transition-colors hover:border-white/20 hover:text-white"
                                aria-label="LinkedIn"
                            >
                                <Linkedin className="h-3.5 w-3.5" />
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </footer>
    );
}

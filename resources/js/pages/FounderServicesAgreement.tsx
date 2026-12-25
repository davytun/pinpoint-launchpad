import { PinpointLogo } from '@/components/pinpoint-logo';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';

interface Props {
    html: string;
    version: string;
}

// `html` is rendered server-side from the repo-controlled agreement source (resources/legal), not user input.
export default function FounderServicesAgreement({ html, version }: Props) {
    return (
        <div className="min-h-screen bg-zinc-50 font-sans antialiased">
            <Head title="Founder Services Agreement | Pinpoint Launchpad" />
            <header className="sticky top-0 z-40 w-full border-b border-zinc-200 bg-white/90 backdrop-blur-md">
                <div className="mx-auto flex h-16 max-w-4xl items-center justify-between px-6">
                    <Link href="/">
                        <PinpointLogo className="h-6 text-[#3A54A5]" />
                    </Link>
                    <Link href="/" className="flex items-center gap-1 text-sm font-bold text-zinc-600 transition-colors hover:text-zinc-950">
                        <ArrowLeft className="size-4" />
                        Back
                    </Link>
                </div>
            </header>
            <main className="mx-auto my-6 max-w-4xl rounded-2xl border border-zinc-200 bg-white px-6 py-12 shadow-sm md:py-16">
                <p className="mb-6 text-xs font-semibold tracking-wider text-zinc-500 uppercase">Version {version}</p>
                <article
                    className="text-sm leading-relaxed text-zinc-700 [&_a]:text-[#3A54A5] [&_a]:underline [&_h1]:font-display [&_h1]:mb-6 [&_h1]:text-3xl [&_h1]:font-black [&_h1]:text-zinc-900 [&_h2]:mt-10 [&_h2]:mb-3 [&_h2]:border-b [&_h2]:border-zinc-200 [&_h2]:pb-2 [&_h2]:text-lg [&_h2]:font-extrabold [&_h2]:text-zinc-900 [&_h3]:mt-6 [&_h3]:mb-2 [&_h3]:text-base [&_h3]:font-bold [&_h3]:text-zinc-900 [&_li]:mb-1 [&_p]:mb-3 [&_table]:my-4 [&_table]:w-full [&_table]:border-collapse [&_td]:border [&_td]:border-zinc-200 [&_td]:p-2 [&_td]:align-top [&_th]:border [&_th]:border-zinc-200 [&_th]:bg-zinc-50 [&_th]:p-2 [&_th]:text-left [&_ul]:mb-3 [&_ul]:list-disc [&_ul]:pl-6"
                    dangerouslySetInnerHTML={{ __html: html }}
                />
            </main>
        </div>
    );
}

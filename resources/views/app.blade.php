<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        @php
            $seo = $page['props']['seo'] ?? [];
            $seoTitle = $seo['title'] ?? config('app.name', 'Pinpoint Launchpad');
            $seoDescription = $seo['description'] ?? '';
            $seoCanonical = $seo['canonical'] ?? rtrim(config('app.url'), '/').'/';
            $seoRobots = $seo['robots'] ?? 'index, follow';
            $seoOgType = $seo['og_type'] ?? 'website';
            $seoOgImage = $seo['og_image'] ?? url('/og-image.png');
            $seoSiteName = $seo['og_site_name'] ?? config('app.name', 'Pinpoint Launchpad');
            $seoJsonLd = $seo['json_ld'] ?? [];
            $llmsTxtUrl = $seo['llms_txt'] ?? (rtrim(config('app.url'), '/').'/llms.txt');
        @endphp

        <title inertia>{{ $seoTitle }}</title>
        @if ($seoDescription !== '')
            <meta name="description" content="{{ $seoDescription }}">
        @endif
        @if (! empty($seo['keywords']))
            <meta name="keywords" content="{{ $seo['keywords'] }}">
        @endif
        <meta name="robots" content="{{ $seoRobots }}">
        <link rel="canonical" href="{{ $seoCanonical }}">
        <link rel="describedby" href="{{ $llmsTxtUrl }}" title="LLM context">

        <meta property="og:locale" content="en_US">
        <meta property="og:type" content="{{ $seoOgType }}">
        <meta property="og:site_name" content="{{ $seoSiteName }}">
        <meta property="og:title" content="{{ $seo['og_title'] ?? $seoTitle }}">
        @if ($seoDescription !== '')
            <meta property="og:description" content="{{ $seo['og_description'] ?? $seoDescription }}">
        @endif
        <meta property="og:url" content="{{ $seo['og_url'] ?? $seoCanonical }}">
        <meta property="og:image" content="{{ $seoOgImage }}">

        <meta name="twitter:card" content="{{ $seo['twitter_card'] ?? 'summary_large_image' }}">
        <meta name="twitter:title" content="{{ $seo['twitter_title'] ?? $seoTitle }}">
        @if ($seoDescription !== '')
            <meta name="twitter:description" content="{{ $seo['twitter_description'] ?? $seoDescription }}">
        @endif
        <meta name="twitter:image" content="{{ $seo['twitter_image'] ?? $seoOgImage }}">

        @if (! empty($seo['google_site_verification']))
            <meta name="google-site-verification" content="{{ $seo['google_site_verification'] }}">
        @endif
        @if (! empty($seo['bing_site_verification']))
            <meta name="msvalidate.01" content="{{ $seo['bing_site_verification'] }}">
        @endif

        @foreach ($seoJsonLd as $block)
            <script type="application/ld+json">{!! json_encode(array_merge(['@context' => 'https://schema.org'], $block), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
        @endforeach

        <!-- Favicons -->
        <link rel="shortcut icon" href="/favicon.ico" type="image/x-icon" />
        <link rel="icon" href="/favicon.ico" type="image/x-ico" />

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400;12..96,500;12..96,600;12..96,700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />

        @routes
        @viteReactRefresh
        @vite(['resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        @inertiaHead
        <style>
            /* Crawler fallback stays in the HTML but is visually hidden; React replaces it on mount. */
            #app > .seo-fallback{position:absolute;width:1px;height:1px;margin:-1px;padding:0;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
            #app > .pl-boot{display:flex;align-items:center;justify-content:center;min-height:100vh;background:#f5f8ff}
            #app > .pl-boot i{width:34px;height:34px;border:3px solid #dbe3f7;border-top-color:#3A54A5;border-radius:50%;animation:pl-spin .8s linear infinite}
            @keyframes pl-spin{to{transform:rotate(360deg)}}
        </style>
    </head>
    <body class="font-sans antialiased">
        <div id="app" data-page="{{ json_encode($page) }}">
        <div class="pl-boot" aria-hidden="true"><i></i></div>
        @if (! str_contains($seoRobots, 'noindex'))
            {{-- Server-rendered fallback for crawlers that don't run JS; React replaces it on mount. --}}
            <div class="seo-fallback">
                <main style="max-width:780px;margin:40px auto;padding:0 20px;font-family:sans-serif;line-height:1.6;">
                    <h1>{{ $seoTitle }}</h1>
                    @if ($seoDescription !== '')
                        <p>{{ $seoDescription }}</p>
                    @endif
                    <nav aria-label="Primary">
                        <ul>
                            <li><a href="{{ url('/') }}">Pinpoint Launchpad — Home</a></li>
                            <li><a href="{{ url('/about') }}">About Pinpoint Launchpad</a></li>
                            <li><a href="{{ url('/assessment') }}">Pinpoint Investment Assessment (PIA)</a></li>
                            <li><a href="{{ url('/investor') }}">For Investors (Spotlight)</a></li>
                            <li><a href="{{ url('/blog') }}">Insights &amp; Articles</a></li>
                        </ul>
                    </nav>
                    @foreach ($seoJsonLd as $block)
                        @if (($block['@type'] ?? '') === 'FAQPage' && ! empty($block['mainEntity']))
                            <section>
                                <h2>Frequently Asked Questions</h2>
                                @foreach ($block['mainEntity'] as $faq)
                                    <h3>{{ $faq['name'] ?? '' }}</h3>
                                    <p>{{ $faq['acceptedAnswer']['text'] ?? '' }}</p>
                                @endforeach
                            </section>
                        @endif
                    @endforeach
                    @php $sameAsLinks = array_values(array_filter(config('seo.organization.same_as', []))); @endphp
                    @if ($sameAsLinks !== [])
                        <footer>
                            <h2>Official Social Profiles</h2>
                            <ul>
                                @foreach ($sameAsLinks as $socialUrl)
                                    <li><a href="{{ $socialUrl }}" rel="me noopener noreferrer">{{ $socialUrl }}</a></li>
                                @endforeach
                            </ul>
                        </footer>
                    @endif
                </main>
            </div>
        @endif
        </div>
        @php
            $chatlingId = config('services.chatling.id');
            // Public marketing pages only: no staff, founder, investor, partner or signing screens.
            $hideChat = request()->is(
                'admin*', 'founder/*', 'investor/*', 'partner/*', 'onboarding/*', 'dashboard*', 'login', 'register',
                'forgot-password', 'reset-password/*', 'verify-email*', 'email/*', 'confirm-password',
                'tester-guide*', 'orbit-demo*'
            );
        @endphp
        @if (filled($chatlingId) && ! $hideChat)
            <script>window.chtlConfig = { chatbotId: "{{ $chatlingId }}" }</script>
            <script async data-id="{{ $chatlingId }}" id="chtl-script" type="text/javascript" src="https://chatling.ai/js/embed.js"></script>
        @endif
    </body>
</html>

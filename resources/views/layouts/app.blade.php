<!DOCTYPE html>
<html lang="{{ $locale }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>@yield('title', __('ui.meta.site_name'))</title>
    <meta name="description" content="@yield('meta_description', __('ui.meta.tagline'))">

    {{-- hreflang alternates: every language version of this exact page --}}
    @foreach (\App\Support\Pages::LOCALES as $altLocale)
        <link rel="alternate" hreflang="{{ $altLocale }}" href="{{ url(\App\Support\Pages::path($pageKey, $altLocale)) }}">
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ url(\App\Support\Pages::path($pageKey, 'sk')) }}">
    <link rel="canonical" href="{{ url()->current() }}">

    {{-- Open Graph --}}
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ __('ui.meta.site_name') }}">
    <meta property="og:title" content="@yield('title', __('ui.meta.site_name'))">
    <meta property="og:description" content="@yield('meta_description', __('ui.meta.tagline'))">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:locale" content="{{ ['sk' => 'sk_SK', 'en' => 'en_GB', 'de' => 'de_DE'][$locale] }}">
    <meta property="og:image" content="{{ url("/images/og-{$locale}.png") }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="Siebi s.r.o.: {{ __('ui.meta.tagline') }}">
    <meta name="twitter:card" content="summary_large_image">

    <link rel="icon" href="/images/siebi-icon.svg" type="image/svg+xml">
    <link rel="icon" href="/favicon.ico" sizes="48x48">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">

    {{-- LocalBusiness structured data, helps both classic SEO and GEO/AI-answer-engine citation --}}
    @php
        $schema = [
            '@'.'context' => 'https://schema.org',
            '@'.'graph' => [
                [
                    '@'.'type' => 'LocalBusiness',
                    '@'.'id' => url('/').'/#firma',
                    'name' => 'Siebi s.r.o.',
                    'description' => __('ui.meta.tagline'),
                    'url' => url('/'.$locale),
                    'logo' => url('/apple-touch-icon.png'),
                    'image' => url("/images/og-{$locale}.png"),
                    'telephone' => '+421905293566',
                    'email' => 'info@siebi.sk',
                    'taxID' => '2021993446',
                    'identifier' => ['@'.'type' => 'PropertyValue', 'name' => 'IČO', 'value' => '36270211'],
                    'address' => [
                        '@'.'type' => 'PostalAddress',
                        'streetAddress' => 'Štefánikova 15/1168',
                        'postalCode' => '921 01',
                        'addressLocality' => 'Piešťany',
                        'addressCountry' => 'SK',
                    ],
                    'areaServed' => ['SK', 'CZ', 'AT', 'DE'],
                    'knowsAbout' => ['sieťotlač', 'screen printing', 'ADR nálepky', 'ADR labels', 'Siebdruck', 'ADR-Etiketten'],
                ],
                [
                    '@'.'type' => 'WebSite',
                    '@'.'id' => url('/').'/#web',
                    'name' => 'Siebi',
                    'url' => url('/'),
                    'inLanguage' => \App\Support\Pages::LOCALES,
                    'publisher' => ['@'.'id' => url('/').'/#firma'],
                ],
            ],
        ];
    @endphp
    <script type="application/ld+json">
    {!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <script defer src="https://analytics.saniolabs.com/script.js" data-website-id="5f71bffa-6011-42c5-a66f-d06979cc4b0f" data-domains="siebi.sk,www.siebi.sk"></script>
</head>
<body class="flex min-h-screen flex-col bg-white text-brand-950">
    <x-site-header :locale="$locale" :page-key="$pageKey" />

    <main class="flex-1">
        @yield('content')
    </main>

    <x-site-footer :locale="$locale" />
</body>
</html>

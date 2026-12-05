<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title inertia>{{ config('app.name', 'GEONUSA') }}</title>

        <meta name="description" content="GEONUSA — Geothermal Intelligence Platform. Explore Indonesia's geothermal landscape, data, and research.">

        <!-- Preload Google Sans Typography (Display & Text) -->
        <link rel="preload" href="/fonts/google-sans/GoogleSansDisplay-Medium.woff2" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="/fonts/google-sans/GoogleSansText-Regular.woff2" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="/fonts/google-sans/GoogleSansText-Medium.woff2" as="font" type="font/woff2" crossorigin>

        <!-- Google Fonts CDN Fallback (Inter + Plus Jakarta Sans + DM Mono) -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">

        <!-- Favicon -->
        <link rel="icon" type="image/png" href="/favicon.png">

        <!-- Open Graph -->
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="GEONUSA">
        <meta property="og:image" content="/logo geonusa.png">

        @routes
        @vite(['resources/css/app.css', 'resources/js/app.ts'])
        @inertiaHead
    </head>
    <body class="antialiased bg-geonusa-bg text-geonusa-text font-sans selection:bg-geonusa-accent/20 selection:text-geonusa-primary">
        @inertia
    </body>
</html>


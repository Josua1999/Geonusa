<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title inertia>{{ config('app.name', 'GEONUSA') }}</title>

        <meta name="description" content="GEONUSA — Geothermal Intelligence Platform. Explore Indonesia's geothermal landscape, data, and research.">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700" rel="stylesheet" />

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
    <body class="antialiased bg-gn-bg text-gn-text">
        @inertia
    </body>
</html>


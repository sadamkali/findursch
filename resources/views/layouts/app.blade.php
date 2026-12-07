<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    @php
        $siteSettings = \App\Models\Setting::query()
            ->whereIn('key', [
                'site_name', 'site_tagline', 'site_description', 'site_logo', 'site_horizontal_logo', 'site_homepage_logo',
                'site_footer_logo', 'site_mobile_logo', 'site_favicon', 'site_apple_touch_icon', 'site_social_image',
                'meta_title', 'meta_description', 'meta_keywords',
                'support_email', 'support_phone', 'support_whatsapp', 'contact_address',
                'facebook_url', 'twitter_url', 'instagram_url', 'youtube_url',
                'site_navigation', 'site_topbar_enabled', 'site_navigation_enabled',
                'site_account_actions_enabled', 'site_header_cta_label', 'site_footer_enabled',
                'site_footer_explore_enabled', 'site_footer_resources_enabled', 'site_footer_support_enabled',
                'site_footer_social_enabled', 'site_footer_promo_enabled', 'site_footer_copyright_text',
                'primary_color', 'accent_color', 'font_display', 'font_body',
            ])
            ->pluck('value', 'key');
        $siteName = $siteSettings['site_name'] ?? 'FindURSCH';
        $siteTagline = $siteSettings['site_tagline'] ?? 'Discover schools across Uganda';
        $siteDescription = $siteSettings['site_description'] ?? 'Uganda’s school discovery platform.';
        $siteLogoUrl = filled($siteSettings['site_logo'] ?? null) ? $siteSettings['site_logo'] : asset('brand/findursch-logo.png');
        $defaultHorizontalLogoUrl = 'https://pub-6c31260540c84b1ba11ed7196e3b29b9.r2.dev/site-media/branding/site_horizontal_logo/062d6754-5266-46a5-9f83-1a97bc393a19.png';
        $siteHorizontalLogoUrl = filled($siteSettings['site_horizontal_logo'] ?? null) ? $siteSettings['site_horizontal_logo'] : $defaultHorizontalLogoUrl;
        $siteHomepageLogoUrl = filled($siteSettings['site_homepage_logo'] ?? null) ? $siteSettings['site_homepage_logo'] : $siteHorizontalLogoUrl;
        $siteHeaderLogoUrl = request()->routeIs('home') ? $siteHomepageLogoUrl : $siteHorizontalLogoUrl;
        $siteMobileLogoUrl = filled($siteSettings['site_mobile_logo'] ?? null) ? $siteSettings['site_mobile_logo'] : $siteHeaderLogoUrl;
        $siteFooterLogoUrl = filled($siteSettings['site_footer_logo'] ?? null) ? $siteSettings['site_footer_logo'] : $siteHorizontalLogoUrl;
        $siteSocialImageUrl = filled($siteSettings['site_social_image'] ?? null) ? $siteSettings['site_social_image'] : $siteLogoUrl;
        $siteFaviconUrl = filled($siteSettings['site_favicon'] ?? null) ? $siteSettings['site_favicon'] : asset('brand/findursch-icon.png');
        $siteAppleTouchIconUrl = filled($siteSettings['site_apple_touch_icon'] ?? null) ? $siteSettings['site_apple_touch_icon'] : asset('brand/apple-touch-icon.png');
        $siteAddress = $siteSettings['contact_address'] ?? 'Kampala, Uganda';
        $siteSupportEmail = $siteSettings['support_email'] ?? '';
        $siteSupportPhone = $siteSettings['support_phone'] ?? '';
        $siteSupportWhatsapp = preg_replace('/\\D+/', '', (string) ($siteSettings['support_whatsapp'] ?? ''));
        $siteTopbarEnabled = filter_var($siteSettings['site_topbar_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $siteNavigationEnabled = filter_var($siteSettings['site_navigation_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $siteAccountActionsEnabled = filter_var($siteSettings['site_account_actions_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $siteFooterEnabled = filter_var($siteSettings['site_footer_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $siteFooterExploreEnabled = filter_var($siteSettings['site_footer_explore_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $siteFooterResourcesEnabled = filter_var($siteSettings['site_footer_resources_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $siteFooterSupportEnabled = filter_var($siteSettings['site_footer_support_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $siteFooterSocialEnabled = filter_var($siteSettings['site_footer_social_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $siteFooterPromoEnabled = filter_var($siteSettings['site_footer_promo_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $siteHeaderCtaLabel = $siteSettings['site_header_cta_label'] ?? 'List your school';
        $siteFooterCopyright = $siteSettings['site_footer_copyright_text'] ?? '';
        $sitePrimaryColor = is_string($siteSettings['primary_color'] ?? null) && preg_match('/^#[0-9a-fA-F]{6}$/', $siteSettings['primary_color']) ? $siteSettings['primary_color'] : '#0c5a49';
        $siteAccentColor = is_string($siteSettings['accent_color'] ?? null) && preg_match('/^#[0-9a-fA-F]{6}$/', $siteSettings['accent_color']) ? $siteSettings['accent_color'] : '#f0b030';
        $siteDisplayFont = in_array($siteSettings['font_display'] ?? '', ['Playfair Display', 'DM Serif Display'], true) ? $siteSettings['font_display'] : 'Playfair Display';
        $siteBodyFont = in_array($siteSettings['font_body'] ?? '', ['Inter', 'system-ui'], true) ? $siteSettings['font_body'] : 'Inter';
    @endphp
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? ($siteSettings['meta_title'] ?? 'FindURSCH — Find the right school in Uganda') }}</title>
    <meta name="description" content="{{ $description ?? ($siteSettings['meta_description'] ?? $siteDescription) }}">
    @if(!empty($siteSettings['meta_keywords']))<meta name="keywords" content="{{ $siteSettings['meta_keywords'] }}">@endif
    <meta property="og:title" content="{{ $title ?? ($siteSettings['meta_title'] ?? $siteName) }}">
    <meta property="og:description" content="{{ $description ?? ($siteSettings['meta_description'] ?? $siteDescription) }}">
    @if($siteSocialImageUrl)
        <meta property="og:image" content="{{ $siteSocialImageUrl }}">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:image" content="{{ $siteSocialImageUrl }}">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=Inter:wght@300;400;500;600;700&family=Nunito:wght@900&family=Playfair+Display:wght@600;700;display=swap" rel="stylesheet">

    <link rel="icon" href="{{ $siteFaviconUrl }}" onerror="this.onerror=null;this.href='{{ asset('brand/findursch-icon.png') }}';">
    <link rel="apple-touch-icon" href="{{ $siteAppleTouchIconUrl }}" onerror="this.onerror=null;this.href='{{ asset('brand/apple-touch-icon.png') }}';">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{-- These page styles are safely scoped to their page wrappers; load them directly so Livewire route rendering cannot skip them. --}}
    <link rel="stylesheet" href="{{ asset('css/events-reference.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/events-listing-reference.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/schools-reference.css') }}?v=11">
    @if (request()->routeIs('district.show'))<link rel="stylesheet" href="{{ asset('css/district-reference.css') }}?v=1">@endif
    @if (request()->routeIs('jobs.*'))<link rel="stylesheet" href="{{ asset('css/jobs-reference.css') }}?v=1">@endif
    <link rel="stylesheet" href="{{ asset('css/mobile-drawer-reference.css') }}?v=4">
    @if (request()->routeIs('articles.*', 'news.*', 'events.*', 'school-news.*', 'scholarships.*'))<link rel="stylesheet" href="{{ asset('css/blogs.css') }}?v=4">@endif
    @if (request()->routeIs('scholarships.*'))<link rel="stylesheet" href="{{ asset('css/scholarships-reference.css') }}?v=6">@endif
    @if (request()->routeIs('news.*'))<link rel="stylesheet" href="{{ asset('css/news.css') }}?v=5">@endif
    <link rel="stylesheet" href="{{ asset('css/site-ad-banners.css') }}?v=4">
    @livewireStyles
    <style>
        :root {
            --brand: {{ $sitePrimaryColor }};
            --brand-dark: color-mix(in srgb, {{ $sitePrimaryColor }} 78%, #000);
            --brand-deep: color-mix(in srgb, {{ $sitePrimaryColor }} 55%, #000);
            --gold: {{ $siteAccentColor }};
            --gold-dark: color-mix(in srgb, {{ $siteAccentColor }} 78%, #000);
            --accent: {{ $siteAccentColor }};
            --accent-dk: color-mix(in srgb, {{ $siteAccentColor }} 78%, #000);
            --display-font: '{{ $siteDisplayFont }}', Georgia, serif;
            --font-display: '{{ $siteDisplayFont }}', Georgia, serif;
            --font-body: '{{ $siteBodyFont }}', system-ui, sans-serif;
            --color-primary: {{ $sitePrimaryColor }};
            --color-primary-500: {{ $sitePrimaryColor }};
            --color-primary-600: color-mix(in srgb, {{ $sitePrimaryColor }} 78%, #000);
            --color-primary-700: color-mix(in srgb, {{ $sitePrimaryColor }} 55%, #000);
            --color-accent: {{ $siteAccentColor }};
            --color-accent-500: {{ $siteAccentColor }};
            --color-accent-600: color-mix(in srgb, {{ $siteAccentColor }} 78%, #000);
        }
        body { font-family: '{{ $siteBodyFont }}', system-ui, sans-serif; }
    </style>
    <link rel="stylesheet" href="{{ asset('css/site-design-system.css') }}?v=8">
    <link rel="stylesheet" href="{{ asset('css/site-page-hero.css') }}?v=1">
    @if (request()->routeIs('home'))<link rel="stylesheet" href="{{ asset('css/home-advanced.css') }}?v=5">@endif
    <link rel="stylesheet" href="{{ asset('css/school-tile-cards.css') }}?v=3">
    <link rel="stylesheet" href="{{ asset('css/site-header.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('css/site-footer.css') }}?v=6">
</head>
<body class="h-full bg-white text-gray-900 antialiased">
    <x-preloader />
    <x-site-header />

    <main class="min-h-screen">
        {{ $slot ?? '' }}
        @yield('content')
    </main>

    <x-site-footer />

    @livewireScripts
</body>
</html>

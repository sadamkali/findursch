@props(['livewireNavigation' => true])

@php
    $headerSettings = \App\Models\Setting::query()
        ->whereIn('key', [
            'site_name', 'site_horizontal_logo', 'site_homepage_logo', 'site_mobile_logo',
            'site_topbar_enabled', 'site_navigation_enabled', 'site_account_actions_enabled',
            'site_header_cta_label', 'site_navigation', 'primary_color', 'accent_color',
        ])
        ->pluck('value', 'key');

    $siteName = ($headerSettings['site_name'] ?? null) ?: 'FindURSCH';
    $defaultLogo = 'https://pub-6c31260540c84b1ba11ed7196e3b29b9.r2.dev/site-media/branding/site_horizontal_logo/062d6754-5266-46a5-9f83-1a97bc393a19.png';
    $headerLogoUrl = request()->routeIs('home')
        ? (($headerSettings['site_homepage_logo'] ?? null) ?: (($headerSettings['site_horizontal_logo'] ?? null) ?: $defaultLogo))
        : (($headerSettings['site_horizontal_logo'] ?? null) ?: $defaultLogo);
    $mobileLogoUrl = ($headerSettings['site_mobile_logo'] ?? null) ?: $headerLogoUrl;
    $headerTopbarEnabled = filter_var($headerSettings['site_topbar_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN);
    $headerNavigationEnabled = filter_var($headerSettings['site_navigation_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN);
    $headerAccountActionsEnabled = filter_var($headerSettings['site_account_actions_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN);
    $headerCtaLabel = ($headerSettings['site_header_cta_label'] ?? null) ?: 'List your school';
    $headerPrimaryColor = is_string($headerSettings['primary_color'] ?? null) && preg_match('/^#[0-9a-fA-F]{6}$/', $headerSettings['primary_color'])
        ? $headerSettings['primary_color'] : '#0c5a49';
    $headerAccentColor = is_string($headerSettings['accent_color'] ?? null) && preg_match('/^#[0-9a-fA-F]{6}$/', $headerSettings['accent_color'])
        ? $headerSettings['accent_color'] : '#f0b030';

    $navigationFallback = [
        ['label' => 'Home', 'url' => route('home'), 'path' => '/'],
        ['label' => 'Schools', 'url' => route('schools.index'), 'path' => '/schools'],
        ['label' => 'Scholarships', 'url' => route('scholarships.index'), 'path' => '/scholarships'],
        ['label' => 'News', 'url' => route('news.index'), 'path' => '/news'],
        ['label' => 'Jobs', 'url' => route('jobs.index'), 'path' => '/jobs'],
        ['label' => 'Events', 'url' => route('events.index'), 'path' => '/events'],
    ];
    $savedNavigation = json_decode((string) ($headerSettings['site_navigation'] ?? '[]'), true);
    $savedNavigation = is_array($savedNavigation) ? collect($savedNavigation) : collect();
    $currentPath = '/'.trim(request()->path(), '/');
    $primaryNavigation = collect($navigationFallback)
        ->filter(function (array $item) use ($savedNavigation) {
            $saved = $savedNavigation->firstWhere('href', $item['path']);
            return ! is_array($saved) || ($saved['enabled'] ?? true);
        })
        ->map(function (array $item) use ($currentPath) {
        $item['active'] = $item['path'] === '/'
            ? $currentPath === '/'
            : ($currentPath === $item['path'] || str_starts_with($currentPath, $item['path'].'/'));
        return $item;
    });

    $dashboardIdentity = session('dashboard_identity');
    $dashboardIdentityRole = is_array($dashboardIdentity) ? ($dashboardIdentity['role'] ?? null) : null;
    $headerAccountUrl = route('login');
    $headerAccountLabel = 'Sign in';
    if (auth()->check() && auth()->user()->hasRole('admin')) {
        $headerAccountUrl = route('auth.dashboard-login', ['returnTo' => '/admin']);
        $headerAccountLabel = 'Admin dashboard';
    } elseif (auth()->check() && auth()->user()->hasRole('school_owner')) {
        $headerAccountUrl = route('auth.dashboard-login', ['returnTo' => '/owner']);
        $headerAccountLabel = 'School dashboard';
    } elseif (auth()->check()) {
        $headerAccountUrl = route('user.home');
        $headerAccountLabel = 'My account';
    } elseif ($dashboardIdentityRole === 'admin') {
        $headerAccountUrl = route('auth.dashboard-login', ['returnTo' => '/admin']);
        $headerAccountLabel = 'Admin dashboard';
    } elseif ($dashboardIdentityRole === 'school_owner') {
        $headerAccountUrl = route('auth.dashboard-login', ['returnTo' => '/owner']);
        $headerAccountLabel = 'School dashboard';
    }
    $savedSchoolCount = auth()->check() ? auth()->user()->savedSchools()->count() : 0;
    $useLivewireNavigation = $livewireNavigation && ! request()->routeIs('schools.index');
@endphp

<div class="findursch-site-chrome" data-findursch-header style="--findursch-header-primary: {{ $headerPrimaryColor }}; --findursch-header-accent: {{ $headerAccentColor }};">
    @if($headerTopbarEnabled)
        <div class="findursch-site-topbar" role="region" aria-label="Quick links">
            <div class="findursch-site-topbar__inner">
                <a class="tb-x" href="{{ route('scholarships.index') }}" @if($useLivewireNavigation) wire:navigate @endif>Scholarships</a>
                <a class="tb-x" href="{{ route('events.index') }}" @if($useLivewireNavigation) wire:navigate @endif>Events</a>
                <a href="{{ route('articles.index') }}" @if($useLivewireNavigation) wire:navigate @endif>Articles</a>
                <a href="{{ route('contact') }}" @if($useLivewireNavigation) wire:navigate @endif>Contact</a>
            </div>
        </div>
    @endif

    <div class="findursch-site-header" role="banner">
        <div class="findursch-site-header__inner">
            <a class="findursch-site-header__logo" href="{{ route('home') }}" aria-label="{{ $siteName }} home" @if($useLivewireNavigation) wire:navigate @endif>
                <img src="{{ $headerLogoUrl }}" alt="{{ $siteName }}" width="168" height="42" fetchpriority="high"
                     onerror="this.onerror=null;this.src='{{ $defaultLogo }}';">
            </a>

            @if($headerNavigationEnabled)
                <nav class="findursch-site-header__nav" aria-label="Main navigation">
                    @foreach($primaryNavigation as $item)
                        <a href="{{ $item['url'] }}" @class(['is-active' => $item['active']]) @if($useLivewireNavigation) wire:navigate @endif>{{ $item['label'] }}</a>
                    @endforeach
                    <a class="findursch-site-header__cta" href="{{ route('register') }}" @if($useLivewireNavigation) wire:navigate @endif>{{ $headerCtaLabel }}</a>
                </nav>
            @endif

            <div class="findursch-site-header__actions">
                @if($headerAccountActionsEnabled)
                    <a class="findursch-site-header__icon findursch-site-header__saved-icon" href="{{ auth()->check() ? route('user.saved-schools') : route('login') }}"
                       aria-label="Saved schools" title="Saved schools" @if($useLivewireNavigation) wire:navigate @endif>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h12a1 1 0 0 1 1 1v17l-7-4-7 4V4a1 1 0 0 1 1-1z"/></svg>
                        @if(auth()->check() && $savedSchoolCount > 0)<span class="findursch-site-header__count">{{ $savedSchoolCount }}</span>@endif
                    </a>
                    <div class="findursch-site-header__account">
                        <button type="button" class="findursch-site-header__icon" data-site-account-toggle aria-label="Account" aria-expanded="false" aria-controls="findursch-site-account-menu">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/></svg>
                        </button>
                        <div class="findursch-site-header__account-menu" id="findursch-site-account-menu" data-site-account-menu hidden>
                            <a href="{{ $headerAccountUrl }}" @if($useLivewireNavigation) wire:navigate @endif>{{ $headerAccountLabel }}</a>
                            @if(auth()->check())
                                <a href="{{ route('user.saved-schools') }}" @if($useLivewireNavigation) wire:navigate @endif>Saved schools</a>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit">Log out</button>
                                </form>
                            @elseif(!$dashboardIdentityRole)
                                <a href="{{ route('register') }}" @if($useLivewireNavigation) wire:navigate @endif>Sign up</a>
                            @endif
                        </div>
                    </div>
                @endif

                @if($headerNavigationEnabled)
                    <button type="button" class="findursch-site-header__menu" data-site-menu-toggle aria-label="Open menu" aria-expanded="false" aria-controls="findursch-site-mobile-menu">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                    </button>
                @endif
            </div>
        </div>

        @if($headerNavigationEnabled)
            <div class="findursch-site-header__mobile" id="findursch-site-mobile-menu" data-site-mobile-menu hidden>
                <a class="findursch-site-header__mobile-brand" href="{{ route('home') }}" @if($useLivewireNavigation) wire:navigate @endif>
                    <img src="{{ $mobileLogoUrl }}" alt="{{ $siteName }}" width="148" height="36">
                </a>
                @foreach($primaryNavigation as $item)
                    <a href="{{ $item['url'] }}" @class(['is-active' => $item['active']]) @if($useLivewireNavigation) wire:navigate @endif>{{ $item['label'] }}</a>
                @endforeach
                <a class="findursch-site-header__cta" href="{{ route('register') }}" @if($useLivewireNavigation) wire:navigate @endif>{{ $headerCtaLabel }}</a>
                @if($headerAccountActionsEnabled)
                    <a href="{{ $headerAccountUrl }}" @if($useLivewireNavigation) wire:navigate @endif>{{ $headerAccountLabel }}</a>
                @endif
            </div>
        @endif
    </div>
</div>

@once
<script data-navigate-once>
(function () {
    if (window.__findurschSharedHeaderBound) return;
    window.__findurschSharedHeaderBound = true;

    const closeMenus = () => {
        document.querySelectorAll('[data-findursch-header]').forEach((root) => {
            const menu = root.querySelector('[data-site-mobile-menu]');
            const menuButton = root.querySelector('[data-site-menu-toggle]');
            const accountMenu = root.querySelector('[data-site-account-menu]');
            const accountButton = root.querySelector('[data-site-account-toggle]');
            if (menu) menu.hidden = true;
            if (menuButton) menuButton.setAttribute('aria-expanded', 'false');
            if (accountMenu) accountMenu.hidden = true;
            if (accountButton) accountButton.setAttribute('aria-expanded', 'false');
        });
    };

    document.addEventListener('click', (event) => {
        const menuButton = event.target.closest('[data-site-menu-toggle]');
        if (menuButton) {
            const root = menuButton.closest('[data-findursch-header]');
            const menu = root?.querySelector('[data-site-mobile-menu]');
            if (!root || !menu) return;
            const open = menu.hidden;
            menu.hidden = !open;
            menuButton.setAttribute('aria-expanded', String(open));
            menuButton.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
            return;
        }

        const accountButton = event.target.closest('[data-site-account-toggle]');
        if (accountButton) {
            const root = accountButton.closest('[data-findursch-header]');
            const menu = root?.querySelector('[data-site-account-menu]');
            if (!menu) return;
            const open = menu.hidden;
            menu.hidden = !open;
            accountButton.setAttribute('aria-expanded', String(open));
            return;
        }

        if (!event.target.closest('[data-findursch-header]')) closeMenus();
        else if (event.target.closest('[data-site-mobile-menu] a')) closeMenus();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') closeMenus();
    });
    document.addEventListener('livewire:navigating', closeMenus);
})();
</script>
@endonce

@php
    $footerSettings = \App\Models\Setting::query()
        ->whereIn('key', [
            'site_name', 'site_description', 'site_footer_logo', 'site_horizontal_logo',
            'contact_address', 'support_phone', 'support_email', 'support_whatsapp',
            'facebook_url', 'twitter_url', 'instagram_url', 'youtube_url',
            'site_footer_enabled', 'site_footer_explore_enabled', 'site_footer_resources_enabled',
            'site_footer_support_enabled', 'site_footer_social_enabled', 'site_footer_copyright_text',
            'site_footer_school_types_mode', 'site_footer_school_type_ids',
            'primary_color', 'accent_color',
        ])
        ->pluck('value', 'key');

    $footerEnabled = filter_var($footerSettings['site_footer_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN);
    $footerExploreEnabled = filter_var($footerSettings['site_footer_explore_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN);
    $footerResourcesEnabled = filter_var($footerSettings['site_footer_resources_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN);
    $footerSupportEnabled = filter_var($footerSettings['site_footer_support_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN);
    $footerSocialEnabled = filter_var($footerSettings['site_footer_social_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN);

    $footerPrimaryColor = is_string($footerSettings['primary_color'] ?? null) && preg_match('/^#[0-9a-fA-F]{6}$/', $footerSettings['primary_color'])
        ? $footerSettings['primary_color'] : '#0c5a49';
    $footerAccentColor = is_string($footerSettings['accent_color'] ?? null) && preg_match('/^#[0-9a-fA-F]{6}$/', $footerSettings['accent_color'])
        ? $footerSettings['accent_color'] : '#f0b030';

    $footerName = ($footerSettings['site_name'] ?? null) ?: 'FindURSCH';
    $defaultFooterLogoUrl = 'https://pub-6c31260540c84b1ba11ed7196e3b29b9.r2.dev/site-media/branding/site_horizontal_logo/062d6754-5266-46a5-9f83-1a97bc393a19.png';
    $footerLogoUrl = filled($footerSettings['site_footer_logo'] ?? null)
        ? $footerSettings['site_footer_logo']
        : (filled($footerSettings['site_horizontal_logo'] ?? null)
            ? $footerSettings['site_horizontal_logo']
            : $defaultFooterLogoUrl);
    $footerDescription = ($footerSettings['site_description'] ?? null)
        ?: 'Uganda’s school discovery, comparison and admissions platform, with school profiles, news, blogs, events, jobs and scholarships.';
    $footerAddress = ($footerSettings['contact_address'] ?? null) ?: 'Kampala, Uganda';
    $footerPhone = trim((string) ($footerSettings['support_phone'] ?? ''));
    if (preg_match('/0{5,}/', preg_replace('/\D+/', '', $footerPhone))) {
        $footerPhone = '';
    }
    $footerEmail = trim((string) ($footerSettings['support_email'] ?? ''));
    $footerWhatsapp = preg_replace('/\D+/', '', (string) ($footerSettings['support_whatsapp'] ?? ''));
    $footerCopyright = ($footerSettings['site_footer_copyright_text'] ?? null)
        ?: ('© '.date('Y').' '.$footerName.'. All rights reserved.');

    $footerSchoolTypes = \App\Models\SchoolType::query()
        ->where('is_active', true)
        ->whereHas('schools', fn ($schools) => $schools->publiclyVisible())
        ->withCount(['schools as public_listing_count' => fn ($schools) => $schools->publiclyVisible()])
        ->orderBy('order')
        ->get();
    $footerSchoolTypesMode = ($footerSettings['site_footer_school_types_mode'] ?? 'all') === 'selected' ? 'selected' : 'all';
    $footerSchoolTypeIds = collect(json_decode((string) ($footerSettings['site_footer_school_type_ids'] ?? '[]'), true) ?: [])
        ->filter(fn ($id) => is_numeric($id) && (int) $id > 0)->map(fn ($id) => (int) $id)->unique()->take(20)->values();
    if ($footerSchoolTypesMode === 'selected') {
        $footerTypesById = $footerSchoolTypes->keyBy('id');
        $footerSchoolTypes = $footerSchoolTypeIds->map(fn ($id) => $footerTypesById->get($id))->filter()->values();
    }

    $footerRegions = \App\Models\Region::query()->orderBy('name')->get(['id', 'name', 'slug']);

    $footerPopularDistricts = \App\Models\District::query()
        ->whereHas('schools', fn ($schools) => $schools->publiclyVisible())
        ->withCount(['schools as public_listing_count' => fn ($schools) => $schools->publiclyVisible()])
        ->orderByDesc('public_listing_count')
        ->orderBy('name')
        ->limit(10)
        ->get(['id', 'name', 'slug', 'region_id']);
@endphp

@if($footerEnabled)
<footer class="site-footer-reference"
        style="--brand: {{ $footerPrimaryColor }}; --brand-dk: color-mix(in srgb, {{ $footerPrimaryColor }} 78%, #000); --brand-xdk: color-mix(in srgb, {{ $footerPrimaryColor }} 55%, #000); --accent: {{ $footerAccentColor }}; --accent-dk: color-mix(in srgb, {{ $footerAccentColor }} 78%, #000);">
    <div class="wrap">
        <form class="nl" id="nl" action="{{ route('newsletter.subscribe') }}" method="POST">
            @csrf
            <div>
                <h2>Get admission deadlines and scholarship alerts</h2>
                <p>Pick what you want to hear about. Unsubscribe at any time.</p>
            </div>
            <div>
                <fieldset class="int">
                    <legend class="sr">I am interested in</legend>
                    <label><input type="checkbox" name="interests[]" value="nursery-primary" checked><span>Nursery &amp; primary</span></label>
                    <label><input type="checkbox" name="interests[]" value="secondary"><span>Secondary</span></label>
                    <label><input type="checkbox" name="interests[]" value="university"><span>University</span></label>
                    <label><input type="checkbox" name="interests[]" value="scholarships"><span>Scholarships</span></label>
                    <label><input type="checkbox" name="interests[]" value="jobs"><span>Jobs</span></label>
                </fieldset>
                <div class="nlr">
                    <label class="sr" for="nle">Email address</label>
                    <input id="nle" type="email" name="email" placeholder="Your email address" autocomplete="email" required>
                    <button class="btn gold" type="submit">Subscribe</button>
                </div>
                <p class="nlm {{ session('newsletter_success') || session('newsletter_status') ? 'ok' : ($errors->has('email') ? 'err' : '') }}"
                   id="nlm" role="status" aria-live="polite">
                    @if(session('newsletter_success'))
                        {{ session('newsletter_success') }}
                        @if(session('newsletter_unsubscribe_url'))
                            <a href="{{ session('newsletter_unsubscribe_url') }}">Unsubscribe</a>
                        @endif
                    @elseif(session('newsletter_status'))
                        {{ session('newsletter_status') }}
                    @elseif($errors->has('email'))
                        {{ $errors->first('email') }}
                    @endif
                </p>
            </div>
        </form>

        <div class="fgrid">
            <div class="fbrand">
                <a class="logo" href="{{ route('home') }}" aria-label="{{ $footerName }} home" wire:navigate>
                    <img class="footer-brand-logo" src="{{ $footerLogoUrl }}" alt="{{ $footerName }}" width="168" height="42" loading="lazy"
                         onerror="this.onerror=null;this.src='https://pub-6c31260540c84b1ba11ed7196e3b29b9.r2.dev/site-media/branding/site_horizontal_logo/062d6754-5266-46a5-9f83-1a97bc393a19.png';">
                </a>
                <p>{{ $footerDescription }}</p>

                <div class="fcon">
                    @if($footerPhone)
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $footerPhone) }}"><b>Call</b>{{ $footerPhone }}</a>
                    @endif
                    @if($footerWhatsapp)
                        <a href="https://wa.me/{{ $footerWhatsapp }}" target="_blank" rel="noopener noreferrer"><b>WhatsApp</b>{{ $footerPhone ?: 'Chat with FindURSCH' }}</a>
                    @endif
                    @if($footerEmail)
                        <a href="mailto:{{ $footerEmail }}"><b>Email</b>{{ $footerEmail }}</a>
                    @endif
                    @if($footerAddress)
                        <span><b>Visit</b>{{ $footerAddress }}</span>
                    @endif
                </div>

                @if($footerSocialEnabled)
                    @php
                        $footerSocialLinks = [
                            'Facebook' => 'facebook_url',
                            'X' => 'twitter_url',
                            'Instagram' => 'instagram_url',
                            'YouTube' => 'youtube_url',
                        ];
                    @endphp
                    <div class="soc">
                        @foreach($footerSocialLinks as $label => $key)
                            @if(filled($footerSettings[$key] ?? null))
                                <a href="{{ $footerSettings[$key] }}" target="_blank" rel="noopener noreferrer"
                                   aria-label="FindURSCH on {{ $label }}">{{ $label }}</a>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>

            @if($footerExploreEnabled)
                <details class="fcol" open>
                    <summary>Explore schools</summary>
                    <ul>
                        @foreach($footerSchoolTypes as $schoolType)
                            @php
                                $typeLabel = match (strtolower($schoolType->name)) {
                                    'nursery' => 'Nursery schools',
                                    'primary' => 'Primary schools',
                                    'secondary' => 'Secondary schools',
                                    'university' => 'Universities',
                                    'vocational' => 'Vocational schools',
                                    'international' => 'International schools',
                                    default => $schoolType->name,
                                };
                            @endphp
                            <li><a href="{{ route('schools.index', ['type' => $schoolType->id]) }}" wire:navigate>{{ $typeLabel }}</a></li>
                        @endforeach
                        <li><a href="{{ route('schools.index', ['q' => 'boarding']) }}" wire:navigate>Boarding schools</a></li>
                        <li><a href="{{ route('compare') }}" wire:navigate>Compare schools</a></li>
                    </ul>
                </details>
            @endif

            @if($footerResourcesEnabled)
                <details class="fcol" open>
                    <summary>Resources</summary>
                    <ul>
                        <li><a href="{{ route('news.index') }}" wire:navigate>Latest news</a></li>
                        <li><a href="{{ route('articles.index') }}" wire:navigate>Blogs</a></li>
                        <li><a href="{{ route('scholarships.index') }}" wire:navigate>Scholarships</a></li>
                        <li><a href="{{ route('jobs.index') }}" wire:navigate>School jobs</a></li>
                        <li><a href="{{ route('events.index') }}" wire:navigate>Events calendar</a></li>
                    </ul>
                </details>
            @endif

            @if($footerSupportEnabled)
                <details class="fcol" open>
                    <summary>Support</summary>
                    <ul>
                        <li><a href="{{ route('register') }}" wire:navigate>List your school</a></li>
                        <li><a href="{{ route('contact', ['subject' => 'Advertising enquiry']) }}" wire:navigate>Advertise with us</a></li>
                        <li><a href="{{ route('login') }}" wire:navigate>Log in</a></li>
                        <li><a href="{{ route('register') }}">Sign up</a></li>
                        <li><a href="{{ route('about') }}" wire:navigate>About</a></li>
                        <li><a href="{{ route('contact') }}" wire:navigate>Contact</a></li>
                    </ul>
                </details>
            @endif
        </div>

        <div class="geo">
            <div>
                <b>Schools by region</b>
                @foreach($footerRegions as $region)
                    <a href="{{ route('schools.index', ['region' => $region->id]) }}" wire:navigate>{{ $region->name }}</a>
                @endforeach
            </div>
            <div>
                <b>Popular districts</b>
                @foreach($footerPopularDistricts as $district)
                    <a href="{{ route('schools.index', ['district' => [$district->id]]) }}" wire:navigate>{{ $district->name }}</a>
                @endforeach
            </div>
        </div>

        <div class="fbar">
            <span>{{ $footerCopyright }}</span>
            <div class="leg" role="navigation" aria-label="Legal">
                <a href="{{ route('legal.terms') }}" wire:navigate>Terms and conditions</a>
                <a href="{{ route('legal.privacy') }}" wire:navigate>Privacy policy</a>
                <a href="{{ route('sitemap') }}">Sitemap</a>
            </div>
            <button class="top" id="footer-top" type="button">Back to top ↑</button>
        </div>
    </div>
</footer>

<script>
(function () {
    const footer = document.querySelector('.site-footer-reference');
    if (!footer) return;

    const desktop = window.matchMedia('(min-width: 901px)');
    const columns = Array.from(footer.querySelectorAll('.fcol'));

    const syncColumns = () => {
        columns.forEach((column) => {
            column.open = desktop.matches;
            column.querySelector('summary').tabIndex = desktop.matches ? -1 : 0;
        });
    };

    columns.forEach((column) => {
        column.addEventListener('toggle', () => {
            if (desktop.matches && !column.open) column.open = true;
        });
    });

    desktop.addEventListener?.('change', syncColumns);
    syncColumns();

    footer.querySelector('#footer-top')?.addEventListener('click', () => {
        window.scrollTo({
            top: 0,
            behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth'
        });
    });
})();
</script>
@endif

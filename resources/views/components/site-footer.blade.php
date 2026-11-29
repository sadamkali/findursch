@php
    $footerSettings = \App\Models\Setting::query()
        ->whereIn('key', [
            'site_name', 'site_description', 'site_footer_logo', 'site_horizontal_logo',
            'contact_address', 'support_phone', 'support_email', 'support_whatsapp',
            'facebook_url', 'twitter_url', 'instagram_url', 'youtube_url',
            'site_footer_enabled', 'site_footer_explore_enabled', 'site_footer_resources_enabled',
            'site_footer_support_enabled', 'site_footer_social_enabled', 'site_footer_copyright_text',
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
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
    <symbol id="lg" viewBox="0 0 48 48">
        <rect width="48" height="48" rx="12" fill="#fff"/>
        <path d="M24 7 38 12.5 24 18 10 12.5z" fill="#0c5a49"/>
        <path d="M16.5 15.5v3.2c0 1.2 3.4 2.5 7.5 2.5s7.5-1.3 7.5-2.5v-3.2L24 19z" fill="#0c5a49"/>
        <path d="M37 13.5v6" stroke="#f0b030" stroke-width="1.6" stroke-linecap="round"/>
        <circle cx="37" cy="21" r="1.5" fill="#f0b030"/>
        <circle cx="22.5" cy="27" r="8" fill="#e6f1ed" stroke="#0c5a49" stroke-width="2.4"/>
        <path d="M22.5 21.8 27.5 25.5h-1.2V31h-7.6v-5.5h-1.2z" fill="#0c5a49"/>
        <rect x="21" y="27.5" width="3" height="3.5" fill="#e6f1ed"/>
        <path d="M28.5 33 34.5 38.5" stroke="#0c5a49" stroke-width="2.8" stroke-linecap="round"/>
        <path d="M6.5 38c6-1.2 12 0 17.5 2.2C29.5 38 35.5 36.8 41.5 38v3C35.5 39.8 29.5 41 24 43.5 18.5 41 12.5 39.8 6.5 41z" fill="#f0b030"/>
    </symbol>
</svg>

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
                <a class="logo" href="{{ route('home') }}" aria-label="{{ $footerName }} home">
                    <svg class="lm" aria-hidden="true"><use href="#lg"/></svg>
                    <span>Findur<b>sch</b></span>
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
                            <li><a href="{{ route('schools.index', ['type' => $schoolType->id]) }}">{{ $typeLabel }}</a></li>
                        @endforeach
                        <li><a href="{{ route('schools.index', ['q' => 'boarding']) }}">Boarding schools</a></li>
                        <li><a href="{{ route('compare') }}">Compare schools</a></li>
                    </ul>
                </details>
            @endif

            @if($footerResourcesEnabled)
                <details class="fcol" open>
                    <summary>Resources</summary>
                    <ul>
                        <li><a href="{{ route('news.index') }}">Latest news</a></li>
                        <li><a href="{{ route('articles.index') }}">Blogs</a></li>
                        <li><a href="{{ route('scholarships.index') }}">Scholarships</a></li>
                        <li><a href="{{ route('jobs.index') }}">School jobs</a></li>
                        <li><a href="{{ route('events.index') }}">Events calendar</a></li>
                    </ul>
                </details>
            @endif

            @if($footerSupportEnabled)
                <details class="fcol" open>
                    <summary>Support</summary>
                    <ul>
                        <li><a href="{{ route('register') }}">List your school</a></li>
                        <li><a href="{{ route('contact', ['subject' => 'Advertising enquiry']) }}">Advertise with us</a></li>
                        <li><a href="{{ route('login') }}">Log in</a></li>
                        <li><a href="{{ route('register') }}">Sign up</a></li>
                        <li><a href="{{ route('about') }}">About</a></li>
                        <li><a href="{{ route('contact') }}">Contact</a></li>
                    </ul>
                </details>
            @endif
        </div>

        <div class="geo">
            <div>
                <b>Schools by region</b>
                @foreach($footerRegions as $region)
                    <a href="{{ route('schools.index', ['region' => $region->id]) }}">{{ $region->name }}</a>
                @endforeach
            </div>
            <div>
                <b>Popular districts</b>
                @foreach($footerPopularDistricts as $district)
                    <a href="{{ route('schools.index', ['district' => [$district->id]]) }}">{{ $district->name }}</a>
                @endforeach
            </div>
        </div>

        <div class="fbar">
            <span>{{ $footerCopyright }}</span>
            <div class="leg" role="navigation" aria-label="Legal">
                <a href="{{ route('legal.terms') }}">Terms and conditions</a>
                <a href="{{ route('legal.privacy') }}">Privacy policy</a>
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

@php
    $homeBrandSettings = \App\Models\Setting::query()
        ->whereIn('key', [
            'site_homepage_logo', 'site_horizontal_logo',
            'homepage_slides', 'homepage_hero_image_url',
        ])
        ->pluck('value', 'key');
    $homeHeaderLogoUrl = filled($homeBrandSettings['site_homepage_logo'] ?? null)
        ? $homeBrandSettings['site_homepage_logo']
        : (filled($homeBrandSettings['site_horizontal_logo'] ?? null)
            ? $homeBrandSettings['site_horizontal_logo']
            : 'https://pub-6c31260540c84b1ba11ed7196e3b29b9.r2.dev/site-media/branding/site_horizontal_logo/062d6754-5266-46a5-9f83-1a97bc393a19.png');

    // Use the carousel images that are already stored remotely; do not copy them into the build.
    $homepageSlideSettings = json_decode((string) ($homeBrandSettings['homepage_slides'] ?? ''), true);
    $homepageSlides = collect(is_array($homepageSlideSettings) ? $homepageSlideSettings : [])
        ->filter(function ($slide) {
            if (! is_array($slide) || ! filter_var($slide['enabled'] ?? true, FILTER_VALIDATE_BOOLEAN)) {
                return false;
            }

            $imageUrl = trim((string) ($slide['image_url'] ?? ''));

            return filter_var($imageUrl, FILTER_VALIDATE_URL)
                && str_starts_with(strtolower($imageUrl), 'https://');
        })
        ->map(fn ($slide) => ['image_url' => trim((string) $slide['image_url'])])
        ->take(6)
        ->values()
        ->all();

    if ($homepageSlides === []) {
        $legacyHeroImage = trim((string) ($homeBrandSettings['homepage_hero_image_url'] ?? ''));

        if (filter_var($legacyHeroImage, FILTER_VALIDATE_URL)
            && str_starts_with(strtolower($legacyHeroImage), 'https://')) {
            $homepageSlides = [['image_url' => $legacyHeroImage]];
        }
    }

    $dashboardIdentity = session('dashboard_identity');
    $dashboardRole = is_array($dashboardIdentity) ? ($dashboardIdentity['role'] ?? null) : null;
    $homeWorkspaceUrl = null;

    if ($dashboardRole === 'admin') {
        $homeWorkspaceUrl = route('auth.dashboard-login', ['returnTo' => '/admin']);
    } elseif ($dashboardRole === 'school_owner') {
        $homeWorkspaceUrl = route('auth.dashboard-login', ['returnTo' => '/owner']);
    }

    $homeAccountUrl = auth()->check()
        ? route('user.home')
        : ($homeWorkspaceUrl ?: route('login'));
@endphp

<div class="findursch-advanced-home">
    <div class="topbar">
        <div class="wrap">
            <a class="tb-x" href="{{ route('scholarships.index') }}">Scholarships</a>
            <a class="tb-x" href="{{ route('events.index') }}">Events</a>
            <a href="{{ route('articles.index') }}">Articles</a>
            <a href="{{ route('contact') }}">Contact</a>
        </div>
    </div>

    <header>
        <div class="wrap">
            <a class="logo logo-image" href="{{ route('home') }}" aria-label="FindURSCH home">
                <img src="{{ $homeHeaderLogoUrl }}" alt="FindURSCH" width="168" height="42" fetchpriority="high"
                     onerror="this.onerror=null;this.src='https://pub-6c31260540c84b1ba11ed7196e3b29b9.r2.dev/site-media/branding/site_horizontal_logo/062d6754-5266-46a5-9f83-1a97bc393a19.png';">
            </a>

            <nav id="nav" aria-label="Main navigation">
                <a class="on" href="{{ route('home') }}" aria-current="page">Home</a>
                <a href="{{ route('schools.index') }}">Schools</a>
                <a href="{{ route('scholarships.index') }}">Scholarships</a>
                <a href="{{ route('news.index') }}">News</a>
                <a href="{{ route('jobs.index') }}">Jobs</a>
                <a href="{{ route('events.index') }}">Events</a>
                <a class="btn gold nlist" href="{{ route('register') }}">List your school</a>
            </nav>

            <div class="hacts">
                <a class="ic bm" href="{{ auth()->check() ? route('user.saved-schools') : route('login') }}"
                   aria-label="Saved schools" title="Saved schools">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M6 3h12a1 1 0 0 1 1 1v17l-7-4-7 4V4a1 1 0 0 1 1-1z"/>
                    </svg>
                </a>

                <div class="acct">
                    <button class="ic" id="ab" type="button" aria-label="Account"
                            aria-expanded="false" aria-controls="am">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="8" r="4"/>
                            <path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/>
                        </svg>
                    </button>

                    <div class="am" id="am" hidden>
                        @if(auth()->check())
                            <a href="{{ $homeAccountUrl }}">My account</a>
                            <a class="mo" href="{{ route('user.saved-schools') }}">Saved schools</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit">Log out</button>
                            </form>
                        @elseif($homeWorkspaceUrl)
                            <a href="{{ $homeWorkspaceUrl }}">Open workspace</a>
                            <a href="{{ route('login') }}">Log in</a>
                            <a class="gold" href="{{ route('register') }}">List your school</a>
                        @else
                            <a href="{{ route('login') }}">Log in</a>
                            <a href="{{ route('register') }}">Sign up</a>
                            <a class="mo" href="{{ route('login') }}">Saved schools</a>
                            <a class="gold" href="{{ route('register') }}">List your school</a>
                        @endif
                    </div>
                </div>

                <button class="menu" id="mb" type="button" aria-label="Menu"
                        aria-controls="nav" aria-expanded="false">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <g class="b"><path d="M4 7h16M4 12h16M4 17h16"/></g>
                        <g class="x"><path d="M6 6l12 12M18 6 6 18"/></g>
                    </svg>
                </button>
            </div>
        </div>
    </header>

    <section class="hero" x-data="homepageHero(@js($homepageSlides))">
        <div class="hero-backgrounds" aria-hidden="true">
            <template x-for="(slide, index) in slides" :key="slide.image_url">
                <div class="hero-background-slide"
                     :class="{ 'is-active': index === active }"
                     :style="{ backgroundImage: 'url(' + JSON.stringify(slide.image_url) + ')' }"></div>
            </template>
        </div>

        <div class="wrap hg">
            <div>
                <h1>Find the right school for your child, anywhere in Uganda</h1>
                <p class="sub">Compare nurseries, primary and secondary schools, vocational colleges and universities, with fees, requirements and contacts in one place.</p>

                <form class="find" method="GET" action="{{ route('schools.index') }}" role="search" id="home-search-form">
                    <div class="lv" id="lv" aria-label="Filter by school level">
                        <button type="button" class="on" data-school-type="">All schools</button>
                        @foreach(['Nursery', 'Primary', 'Secondary', 'Vocational', 'University'] as $levelName)
                            @php
                                $levelType = $schoolTypes->firstWhere('name', $levelName);
                            @endphp
                            @if($levelType)
                                <button type="button" data-school-type="{{ $levelType->id }}">{{ $levelName }}</button>
                            @endif
                        @endforeach
                    </div>
                    <div class="fr">
                        <input type="search" name="q" placeholder="School name, location or district"
                               aria-label="School name, location or district" autocomplete="off">
                        <input type="hidden" name="type" id="home-school-type" value="">
                        <button class="btn gold" type="submit">Search</button>
                    </div>
                </form>

                <p class="pop">
                    Popular searches
                    @forelse($popularDistricts as $district)
                        <a href="{{ route('schools.index', ['q' => $district->name]) }}">{{ $district->name }}</a>
                    @empty
                        <a href="{{ route('schools.index') }}">Uganda</a>
                    @endforelse
                    <a href="{{ route('schools.index', ['q' => 'boarding']) }}">Boarding schools</a>
                </p>
            </div>

        </div>
    </section>

    <main class="wrap">
        <div class="cats" role="navigation" aria-label="Browse by school category">
            @forelse($schoolTypes->take(5) as $schoolType)
                @php
                    $categoryLabel = match (strtolower($schoolType->name)) {
                        'nursery' => 'Nursery schools',
                        'primary' => 'Primary schools',
                        'secondary' => 'Secondary schools',
                        'university' => 'Universities',
                        'vocational' => 'Vocational schools',
                        'international' => 'International schools',
                        default => $schoolType->name,
                    };
                @endphp
                <a href="{{ route('schools.index', ['type' => $schoolType->id]) }}">
                    <strong>{{ number_format($schoolType->public_listing_count) }}</strong>
                    <span>{{ $categoryLabel }}</span>
                </a>
            @empty
                <a href="{{ route('schools.index') }}"><strong>0</strong><span>Browse schools across Uganda</span></a>
            @endforelse
        </div>

        <section class="sec featured-school-section" data-school-carousel>
            <div class="head">
                <h2>Featured schools</h2>
                <div class="carousel-heading-actions">
                    <a class="more" href="{{ route('schools.index', ['sort' => 'featured']) }}">View all</a>
                    <button class="carousel-nav" type="button" data-carousel-prev aria-label="Previous featured schools">‹</button>
                    <button class="carousel-nav" type="button" data-carousel-next aria-label="Next featured schools">›</button>
                </div>
            </div>

            <div class="school-carousel-track" id="ft" tabindex="0" aria-label="Featured schools">
                @forelse($featuredSchools as $school)
                    @php
                        $schoolImage = $school->getFirstMediaUrl('cover') ?: $school->getFirstMediaUrl('logo');
                        $schoolCurriculum = $school->curricula->pluck('abbreviation')->filter()->first()
                            ?: $school->curricula->pluck('name')->filter()->first();
                    @endphp
                    <a class="card fc" href="{{ route('schools.show', $school) }}">
                        <div class="ph {{ ['','b','c','d'][$loop->index % 4] }}"
                             @if($schoolImage) style="background-image:url('{{ $schoolImage }}');background-size:cover;background-position:center" @endif></div>
                        <div class="b">
                            <small>{{ $school->type?->name ?? 'School' }}</small>
                            <h3>{{ $school->name }}</h3>
                            <p>{{ $school->district?->name ? $school->district->name.' district' : 'Uganda' }}</p>
                            <span class="tag">{{ $schoolCurriculum ?: 'School profile' }}</span>
                            <span class="tag new">Verified</span>
                        </div>
                    </a>
                @empty
                    <div class="card fc">
                        <div class="ph"></div>
                        <div class="b">
                            <small>FindURSCH directory</small>
                            <h3>Verified schools are being added</h3>
                            <p>Published school profiles will appear here.</p>
                            <a class="more" href="{{ route('schools.index') }}">Browse schools</a>
                        </div>
                    </div>
                @endforelse
            </div>

            @if($spotlightSchool)
                @php
                $spotlightImage = $spotlightSchool->getFirstMediaUrl('cover') ?: $spotlightSchool->getFirstMediaUrl('logo');
            @endphp
                <div class="card spot">
                    <div class="ph c"
                         @if($spotlightImage) style="background-image:url('{{ $spotlightImage }}');background-size:cover;background-position:center" @endif></div>
                    <div class="t">
                        <small>School spotlight</small>
                        <h3>{{ $spotlightSchool->name }}</h3>
                        <p>{{ \Illuminate\Support\Str::limit($spotlightSchool->tagline ?: strip_tags((string) $spotlightSchool->description), 150) }}</p>
                        <div class="meta">
                            @if($spotlightSchool->phone)<b>Tel</b> {{ $spotlightSchool->phone }} &nbsp; @endif
                            <b>Location</b> {{ $spotlightSchool->district?->name ?? 'Uganda' }}
                        </div>
                        <a class="btn solid" href="{{ route('schools.show', $spotlightSchool) }}">Learn more about this school</a>
                    </div>
                </div>
            @else
                <div class="card spot">
                    <div class="ph c"></div>
                    <div class="t">
                        <small>School spotlight</small>
                        <h3>Discover schools across Uganda</h3>
                        <p>Explore verified profiles and the information schools share with families.</p>
                        <a class="btn solid" href="{{ route('schools.index') }}">Browse schools</a>
                    </div>
                </div>
            @endif
        </section>

        <section class="sec">
            <div class="grid3 opp">
                <div class="card">
                    <h3>Upcoming events</h3>
                    @forelse($upcomingEvents as $event)
                        <a class="li" href="{{ route('events.show', $event->id) }}">
                            <span class="date">{{ $event->starts_at?->format('d') }}<small>{{ strtoupper($event->starts_at?->format('M') ?? '') }}</small></span>
                            <span><b>{{ $event->title }}</b><small>{{ $event->school?->name ?? $event->venue ?? 'School event' }}</small></span>
                        </a>
                    @empty
                        <p>No upcoming school events have been published yet.</p>
                    @endforelse
                    <a class="more" href="{{ route('events.index') }}">View all events</a>
                </div>

                <div class="card">
                    <h3>Latest jobs</h3>
                    @forelse($latestJobs as $job)
                        <a class="li" href="{{ route('jobs.show', $job->slug) }}">
                            <span><b>{{ $job->title }}</b><small>{{ $job->employer }}{{ $job->location ? ' · '.$job->location : '' }}</small></span>
                        </a>
                    @empty
                        <p>No open education jobs have been published yet.</p>
                    @endforelse
                    <a class="more" href="{{ route('jobs.index') }}">View all jobs</a>
                </div>

                <div class="card">
                    <h3>Scholarships &amp; bursaries</h3>
                    <p>{{ number_format($scholarshipCount) }} current {{ \Illuminate\Support\Str::plural('opportunity', $scholarshipCount) }} available through participating schools.</p>
                    <div class="chips">
                        <a href="{{ route('scholarships.index', ['category' => 'government']) }}">Government</a>
                        <a href="{{ route('scholarships.index', ['category' => 'foundations']) }}">Private bursaries</a>
                        <a href="{{ route('scholarships.index', ['category' => 'university']) }}">University grants</a>
                        <a href="{{ route('scholarships.index', ['category' => 'international']) }}">International</a>
                    </div>
                    <a class="more" href="{{ route('scholarships.index') }}">Browse scholarships</a>
                </div>
            </div>
        </section>

        <div class="band">
            <div>
                <h3>Reach parents and students every month</h3>
                <p>Promote your school, business or service to families across Uganda.</p>
            </div>
            <div class="acts">
                <a class="btn gold" href="{{ route('contact', ['subject' => 'Advertising enquiry']) }}">Advertise with us</a>
                <a class="btn ghost" href="{{ route('contact', ['subject' => 'Advertising enquiry']) }}">Send inquiry</a>
            </div>
        </div>

        @if($categorySchoolSections->isNotEmpty())
            <section class="sec school-category-sections" aria-label="Explore schools by institution category">
                @foreach($categorySchoolSections as $schoolSection)
                    @php
                        $schoolType = $schoolSection['type'];
                        $schoolCategoryCards = $schoolSection['schools'];
                        $categoryName = match (strtolower(trim($schoolType->name))) {
                            'nursery' => 'Nursery schools',
                            'primary' => 'Primary schools',
                            'secondary' => 'Secondary schools',
                            'university' => 'Universities',
                            'vocational' => 'Vocational schools',
                            'international' => 'International schools',
                            default => \Illuminate\Support\Str::plural($schoolType->name),
                        };
                    @endphp

                    <div class="school-category-block" data-school-carousel>
                        <div class="head">
                            <h2>{{ $categoryName }} in Uganda</h2>
                            <div class="carousel-heading-actions">
                                <a class="more" href="{{ route('schools.index', ['type' => $schoolType->id]) }}">Explore {{ $categoryName }}</a>
                                <button class="carousel-nav" type="button" data-carousel-prev aria-label="Previous {{ strtolower($categoryName) }}">‹</button>
                                <button class="carousel-nav" type="button" data-carousel-next aria-label="Next {{ strtolower($categoryName) }}">›</button>
                            </div>
                        </div>

                        <div class="school-carousel-track" id="school-category-{{ $schoolType->id }}"
                             tabindex="0" aria-label="{{ $categoryName }} in Uganda">
                            @foreach($schoolCategoryCards as $school)
                                @php
                                    $schoolImage = $school->getFirstMediaUrl('cover') ?: $school->getFirstMediaUrl('logo');
                                    $schoolCurriculum = $school->curricula->pluck('abbreviation')->filter()->first()
                                        ?: $school->curricula->pluck('name')->filter()->first();
                                @endphp
                                <a class="card fc" href="{{ route('schools.show', $school) }}">
                                    <div class="ph {{ ['','b','c','d'][$loop->index % 4] }}"
                                         @if($schoolImage) style="background-image:url('{{ $schoolImage }}');background-size:cover;background-position:center" @endif></div>
                                    <div class="b">
                                        <small>{{ $school->type?->name ?? $schoolType->name }}</small>
                                        <h3>{{ $school->name }}</h3>
                                        <p>{{ $school->district?->name ? $school->district->name.' district' : 'Uganda' }}</p>
                                        <span class="tag">{{ $schoolCurriculum ?: 'School profile' }}</span>
                                        <span class="tag new">Verified</span>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </section>
        @endif

        <section class="sec">
            <div class="head">
                <h2>Education news headlines</h2>
                <a class="more" href="{{ route('news.index') }}">All news</a>
            </div>

            <div class="news">
                <div class="lead ph c" id="lead">
                    @forelse($newsArticles->take(4) as $article)
                        <a class="lead-slide" data-lead-slide href="{{ route('news.show', $article) }}"
                           @if($article->cover_image) style="background-image:url('{{ $article->cover_image }}')" @endif
                           @if(!$loop->first) hidden @endif>
                            <div class="cap">
                                <small>{{ $article->category?->name ?? 'Education news' }} · {{ $article->published_at?->diffForHumans() }}</small>
                                <h3>{{ $article->title }}</h3>
                                @if($article->excerpt)<p>{{ \Illuminate\Support\Str::limit($article->excerpt, 150) }}</p>@endif
                            </div>
                        </a>
                    @empty
                        <div class="cap lead-empty">
                            <small>FindURSCH newsroom</small>
                            <h3>Education news and school updates</h3>
                            <p>Published stories from schools and education communities will appear here.</p>
                            <a class="more" href="{{ route('news.index') }}">Browse news</a>
                        </div>
                    @endforelse
                    @if($newsArticles->count() > 1)
                        <button class="arrow l" id="lp" type="button" aria-label="Previous story">‹</button>
                        <button class="arrow r" id="ln" type="button" aria-label="Next story">›</button>
                        <div class="dots" id="ld" aria-label="Choose news story"></div>
                    @endif
                </div>

                <div class="card rows" id="rows">
                    @forelse($newsArticles->skip(1)->take(5) as $article)
                        <a class="row" data-news-row href="{{ route('news.show', $article) }}" @if($loop->index >= 3) hidden @endif>
                            <div class="ph {{ ['b','d','c',''][$loop->index % 4] }}"
                                 @if($article->cover_image) style="background-image:url('{{ $article->cover_image }}');background-size:cover;background-position:center" @endif></div>
                            <div>
                                <h4>{{ $article->title }}</h4>
                                <small>{{ $article->published_at?->format('j M Y') }}</small>
                            </div>
                        </a>
                    @empty
                        <p>No additional news stories have been published yet.</p>
                    @endforelse
                    @if($newsArticles->skip(1)->count() > 3)
                        <div class="mini">
                            <button id="ru" type="button" aria-label="Previous headlines">↑</button>
                            <button id="rd" type="button" aria-label="Next headlines">↓</button>
                        </div>
                    @endif
                </div>

                @if($partnerSchoolNews)
                    <a class="card prem" href="{{ route('school-news.show', $partnerSchoolNews->id) }}">
                        <div class="ph d"
                             @if($partnerSchoolNews->image_url) style="background-image:url('{{ $partnerSchoolNews->image_url }}');background-size:cover;background-position:center" @endif></div>
                        <span class="flag">Premium school news</span>
                        <div class="b">
                            <h3>{{ $partnerSchoolNews->title }}</h3>
                            <p>{{ \Illuminate\Support\Str::limit($partnerSchoolNews->description, 150) }}</p>
                            <small class="m">
                                <span>{{ $partnerSchoolNews->published_at?->format('j F Y') }}</span>
                                <span>{{ $partnerSchoolNews->school?->name }}</span>
                            </small>
                        </div>
                    </a>
                @else
                    <div class="card prem">
                        <div class="ph d"></div>
                        <div class="b">
                            <h3>Share a story from your school</h3>
                            <p>School announcements and achievements can be shared with the FindURSCH newsroom.</p>
                            <a class="more" href="{{ route('contact', ['subject' => 'School news submission']) }}">Contact the newsroom</a>
                        </div>
                    </div>
                @endif
            </div>
        </section>

        <section class="sec">
            <div class="head">
                <h2>Featured school videos</h2>
                <a class="more" href="{{ route('news.index', ['view' => 'videos']) }}">All videos</a>
            </div>
            <div class="grid3 sc" id="vt" tabindex="0" aria-label="Featured school videos">
                @forelse($videos->take(3) as $video)
                    <a class="card vid" href="{{ $video->youtube_url }}" target="_blank" rel="noopener noreferrer">
                        <div class="ph {{ ['c','b','d'][$loop->index] }}"
                             style="background-image:url('https://img.youtube.com/vi/{{ rawurlencode($video->youtube_video_id) }}/hqdefault.jpg');background-size:cover;background-position:center">
                            <i class="play" aria-hidden="true"></i>
                        </div>
                        <div class="b">
                            <small>{{ $video->school?->name ?? 'School community' }}</small>
                            <h4>{{ $video->title }}</h4>
                            <span>Watch on YouTube ↗</span>
                        </div>
                    </a>
                @empty
                    <div class="card vid">
                        <div class="ph"></div>
                        <div class="b">
                            <small>School communities</small>
                            <h4>School videos will appear here</h4>
                            <span>Approved school videos will be displayed when published.</span>
                        </div>
                    </div>
                @endforelse
            </div>
        </section>
    </main>

    <section class="tinted">
        <div class="wrap story">
            <div>
                <h2>Stories from schools and families</h2>
                <p class="lede">Families share their experiences and feedback about schools listed on FindURSCH.</p>
            </div>
            <div class="card">
                @forelse($reviews as $review)
                    <div class="quote-slide" data-quote-slide @if(!$loop->first) hidden @endif>
                        <div class="st" aria-label="{{ (int) $review->rating }} out of 5 stars">{{ str_repeat('★', max(0, min(5, (int) $review->rating))) }}</div>
                        <p id="qt">{{ $review->body }}</p>
                        <div class="who">
                            <i>{{ strtoupper(mb_substr($review->user?->name ?? 'F', 0, 1)) }}</i>
                            <span>
                                <b>{{ $review->user?->name ? \Illuminate\Support\Str::before($review->user->name, ' ') : 'FindURSCH reviewer' }}</b>
                                <span>{{ ucfirst($review->reviewer_type) }} · {{ $review->school?->name }}</span>
                            </span>
                        </div>
                    </div>
                @empty
                    <div class="quote-slide">
                        <div class="st">★★★★★</div>
                        <p id="qt">Approved family reviews will appear here as parents and guardians share their experiences.</p>
                        <div class="who"><i>F</i><span><b>FindURSCH community</b><span>Parent and guardian feedback</span></span></div>
                    </div>
                @endforelse
                @if($reviews->count() > 1)
                    <div class="dots" id="qd" aria-label="Choose a family review"></div>
                @endif
            </div>
        </div>
    </section>

    <section class="sec wrap">
        <div class="head">
            <h2>Educational insights</h2>
            <a class="more" href="{{ route('articles.index') }}">All articles</a>
        </div>

        <div class="news">
            @if($insightArticles->isNotEmpty())
                @php
                $leadInsight = $insightArticles->first();
            @endphp
                <a class="card big" href="{{ route('articles.show', $leadInsight) }}">
                    <div class="ph d"
                         @if($leadInsight->cover_image) style="background-image:url('{{ $leadInsight->cover_image }}');background-size:cover;background-position:center" @endif></div>
                    <div class="b">
                        <h3>{{ $leadInsight->title }}</h3>
                        <p>{{ \Illuminate\Support\Str::limit($leadInsight->excerpt ?: strip_tags($leadInsight->body), 160) }}</p>
                        <small class="m">
                            <span>{{ $leadInsight->published_at?->format('M Y') }}</span>
                            <span>{{ $leadInsight->read_time_minutes }} min read</span>
                        </small>
                    </div>
                </a>

                <div class="card rows">
                    @forelse($insightArticles->skip(1)->take(3) as $article)
                        <a class="row" href="{{ route('articles.show', $article) }}">
                            <div class="ph {{ ['b','','c'][$loop->index % 3] }}"
                                 @if($article->cover_image) style="background-image:url('{{ $article->cover_image }}');background-size:cover;background-position:center" @endif></div>
                            <div>
                                <h4>{{ $article->title }}</h4>
                                <small>{{ $article->published_at?->format('M Y') }}</small>
                            </div>
                        </a>
                    @empty
                        <p>More articles will appear here when published.</p>
                    @endforelse
                </div>
            @else
                <div class="card big">
                    <div class="ph d"></div>
                    <div class="b">
                        <h3>Educational insights</h3>
                        <p>Guides and articles for parents, students and school communities will appear here when published.</p>
                        <a class="more" href="{{ route('articles.index') }}">Browse articles</a>
                    </div>
                </div>
                <div class="card rows"><p>More educational insights will appear here as they are published.</p></div>
            @endif

            @if($insightSpotlightSchool)
                @php
                $insightSchoolImage = $insightSpotlightSchool->getFirstMediaUrl('cover');
            @endphp
                <div class="spl" @if($insightSchoolImage) style="background-image:linear-gradient(160deg,rgba(5,30,24,.25),rgba(5,30,24,.8)),url('{{ $insightSchoolImage }}');background-size:cover;background-position:center" @endif>
                    <div>
                        <small>School spotlight</small>
                        <h3>{{ $insightSpotlightSchool->name }}</h3>
                        <p>{{ \Illuminate\Support\Str::limit($insightSpotlightSchool->tagline ?: $insightSpotlightSchool->description, 120) }}</p>
                        <a class="btn gold" href="{{ route('schools.show', $insightSpotlightSchool) }}">Learn more about this school</a>
                    </div>
                </div>
            @else
                <div class="spl">
                    <div>
                        <small>School spotlight</small>
                        <h3>Discover verified schools</h3>
                        <p>Explore school profiles and compare your options across Uganda.</p>
                        <a class="btn gold" href="{{ route('schools.index') }}">Explore schools</a>
                    </div>
                </div>
            @endif
        </div>

        <div class="ads">
            <div class="ad"><x-site-ad-banner placement="foot1" /></div>
            <div class="ad"><x-site-ad-banner placement="foot2" /></div>
        </div>
    </section>

    <section class="cta">
        <h2>Is your school listed?</h2>
        <p>Join schools across Uganda reaching parents, students and educators every day.</p>
        <div class="acts">
            <a class="btn gold" href="{{ route('register') }}">Register your school</a>
            <a class="btn ghost" href="{{ route('about') }}">View benefits</a>
        </div>
    </section>
</div>

<script>
(function () {
    const byId = (id) => document.getElementById(id);

    const nav = byId('nav');
    const menuButton = byId('mb');
    const accountButton = byId('ab');
    const accountMenu = byId('am');

    const closeAccountMenu = () => {
        if (!accountMenu || !accountButton) return;
        accountMenu.hidden = true;
        accountButton.setAttribute('aria-expanded', 'false');
    };

    const closeNavigation = () => {
        if (!nav || !menuButton) return;
        nav.classList.remove('open');
        menuButton.setAttribute('aria-expanded', 'false');
    };

    const toggleAccountMenu = (open) => {
        if (!accountMenu || !accountButton) return;
        accountMenu.hidden = !open;
        accountButton.setAttribute('aria-expanded', String(open));
        if (open) closeNavigation();
    };

    if (menuButton && nav) {
        menuButton.addEventListener('click', () => {
            const open = !nav.classList.contains('open');
            nav.classList.toggle('open', open);
            menuButton.setAttribute('aria-expanded', String(open));
            if (open) closeAccountMenu();
        });

        nav.addEventListener('click', (event) => {
            if (event.target.closest('a')) closeNavigation();
        });
    }

    if (accountButton && accountMenu) {
        accountButton.addEventListener('click', () => toggleAccountMenu(accountMenu.hidden));
        document.addEventListener('click', (event) => {
            if (!accountMenu.hidden && !event.target.closest('.acct')) closeAccountMenu();
        });
    }

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeNavigation();
            closeAccountMenu();
        }
    });

    const desktopMedia = window.matchMedia('(min-width: 961px)');
    desktopMedia.addEventListener?.('change', (event) => {
        if (event.matches) closeNavigation();
    });

    const levelButtons = byId('lv');
    const typeInput = byId('home-school-type');

    if (levelButtons && typeInput) {
        levelButtons.addEventListener('click', (event) => {
            const button = event.target.closest('button[data-school-type]');
            if (!button) return;

            levelButtons.querySelectorAll('button[data-school-type]').forEach((item) => {
                item.classList.toggle('on', item === button);
            });

            typeInput.value = button.dataset.schoolType || '';
        });
    }

    const buildDots = (element, count, activeIndex, callback) => {
        if (!element) return;
        element.innerHTML = '';

        for (let index = 0; index < count; index += 1) {
            const dot = document.createElement('i');
            dot.className = index === activeIndex ? 'on' : '';
            dot.setAttribute('role', 'button');
            dot.setAttribute('tabindex', '0');
            dot.setAttribute('aria-label', 'Show item ' + (index + 1));
            dot.addEventListener('click', () => callback(index));
            dot.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    callback(index);
                }
            });
            element.appendChild(dot);
        }
    };

    const leadSlides = Array.from(document.querySelectorAll('[data-lead-slide]'));
    const leadDots = byId('ld');
    let leadIndex = 0;

    const showLead = (nextIndex) => {
        if (!leadSlides.length) return;
        leadIndex = (nextIndex + leadSlides.length) % leadSlides.length;
        leadSlides.forEach((slide, index) => {
            slide.hidden = index !== leadIndex;
        });
        buildDots(leadDots, leadSlides.length, leadIndex, showLead);
    };

    if (leadSlides.length > 1) {
        byId('lp')?.addEventListener('click', () => showLead(leadIndex - 1));
        byId('ln')?.addEventListener('click', () => showLead(leadIndex + 1));
        showLead(0);
    }

    const newsRows = Array.from(document.querySelectorAll('[data-news-row]'));
    let rowsOffset = 0;

    const showRows = (offset) => {
        if (!newsRows.length) return;
        rowsOffset = (offset + newsRows.length) % newsRows.length;
        newsRows.forEach((row, index) => {
            const position = (index - rowsOffset + newsRows.length) % newsRows.length;
            row.hidden = position >= Math.min(3, newsRows.length);
        });
    };

    if (newsRows.length > 3) {
        byId('ru')?.addEventListener('click', () => showRows(rowsOffset - 1));
        byId('rd')?.addEventListener('click', () => showRows(rowsOffset + 1));
        showRows(0);
    }

    const reviewSlides = Array.from(document.querySelectorAll('[data-quote-slide]'));
    const reviewDots = byId('qd');
    let reviewIndex = 0;

    const showReview = (nextIndex) => {
        if (!reviewSlides.length) return;
        reviewIndex = (nextIndex + reviewSlides.length) % reviewSlides.length;
        reviewSlides.forEach((slide, index) => {
            slide.hidden = index !== reviewIndex;
        });
        buildDots(reviewDots, reviewSlides.length, reviewIndex, showReview);
    };

    if (reviewSlides.length > 1) showReview(0);

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const mobileTablet = window.matchMedia('(max-width: 900px)');

    const pauseOnInteraction = (element) => {
        if (!element) return { paused: false };
        const state = { paused: false, resumeTimer: null };

        const pause = () => {
            state.paused = true;
            window.clearTimeout(state.resumeTimer);
        };

        const resume = () => {
            window.clearTimeout(state.resumeTimer);
            state.resumeTimer = window.setTimeout(() => {
                state.paused = false;
            }, 1800);
        };

        ['touchstart', 'mouseenter', 'focusin'].forEach((name) => {
            element.addEventListener(name, pause, { passive: true });
        });
        ['touchend', 'touchcancel', 'mouseleave', 'focusout'].forEach((name) => {
            element.addEventListener(name, resume, { passive: true });
        });

        return state;
    };

    const visibleOnScreen = (element) => {
        if (!element || !('IntersectionObserver' in window)) return { visible: true };
        const state = { visible: true };
        const observer = new IntersectionObserver((entries) => {
            state.visible = entries[0]?.isIntersecting ?? true;
        }, { threshold: 0.1 });
        observer.observe(element);
        return state;
    };

    const categories = document.querySelector('.cats');
    const categoryPause = pauseOnInteraction(categories);
    const categoryVisibility = visibleOnScreen(categories);
    let categoryClones = [];
    let categoryPosition = 0;
    let categoryLastFrame = 0;
    let categoryFrame = 0;

    const categoryTick = (timestamp) => {
        if (!categoryClones.length) return;

        const elapsed = Math.min(timestamp - categoryLastFrame, 64);
        categoryLastFrame = timestamp;

        if (!categoryPause.paused && categoryVisibility.visible && !reducedMotion.matches) {
            const loopWidth = categoryClones[0].offsetLeft - categories.children[0].offsetLeft;
            categoryPosition += 0.045 * elapsed;

            if (loopWidth > 0 && categoryPosition >= loopWidth) {
                categoryPosition -= loopWidth;
            }

            categories.scrollLeft = categoryPosition;
        }

        categoryFrame = window.requestAnimationFrame(categoryTick);
    };

    const syncCategoryTicker = () => {
        const shouldRun = mobileTablet.matches && !reducedMotion.matches;

        if (shouldRun && !categoryClones.length && categories?.children.length) {
            const originals = Array.from(categories.children);
            categoryClones = originals.map((item) => {
                const clone = item.cloneNode(true);
                clone.setAttribute('aria-hidden', 'true');
                clone.tabIndex = -1;
                categories.appendChild(clone);
                return clone;
            });
            categoryPosition = categories.scrollLeft;
            categoryLastFrame = performance.now();
            categoryFrame = window.requestAnimationFrame(categoryTick);
        } else if (!shouldRun && categoryClones.length) {
            window.cancelAnimationFrame(categoryFrame);
            categoryClones.forEach((item) => item.remove());
            categoryClones = [];
            categoryPosition = 0;
            categories.scrollLeft = 0;
        }
    };

    mobileTablet.addEventListener?.('change', syncCategoryTicker);
    reducedMotion.addEventListener?.('change', syncCategoryTicker);
    syncCategoryTicker();

    const schoolCarousels = Array.from(document.querySelectorAll('[data-school-carousel]'));

    schoolCarousels.forEach((carousel) => {
        const track = carousel.querySelector('.school-carousel-track');
        if (!track) return;

        const carouselPause = pauseOnInteraction(track);
        const carouselVisibility = visibleOnScreen(track);
        const getStep = () => {
            const firstCard = track.children[0];
            const secondCard = track.children[1];
            if (firstCard && secondCard) {
                const distance = secondCard.offsetLeft - firstCard.offsetLeft;
                if (distance > 0) return distance;
            }

            return firstCard?.getBoundingClientRect().width || track.clientWidth;
        };

        const moveCarousel = (direction) => {
            const maximum = Math.max(0, track.scrollWidth - track.clientWidth);
            if (maximum <= 2) return;

            const current = track.scrollLeft;
            const atStart = current <= 4;
            const atEnd = current >= maximum - 4;
            let nextPosition;

            if (direction > 0) {
                nextPosition = atEnd ? 0 : Math.min(current + getStep(), maximum);
            } else {
                nextPosition = atStart ? maximum : Math.max(current - getStep(), 0);
            }

            track.scrollTo({
                left: nextPosition,
                behavior: 'smooth'
            });
        };

        carousel.querySelector('[data-carousel-prev]')?.addEventListener('click', () => moveCarousel(-1));
        carousel.querySelector('[data-carousel-next]')?.addEventListener('click', () => moveCarousel(1));

        window.setInterval(() => {
            if (carouselPause.paused || !carouselVisibility.visible || reducedMotion.matches ||
                document.hidden || track.scrollWidth <= track.clientWidth + 2) return;

            moveCarousel(1);
        }, 1500);
    });

    const videosTrack = byId('vt');
    const videosPause = pauseOnInteraction(videosTrack);
    const videosVisibility = visibleOnScreen(videosTrack);

    window.setInterval(() => {
        if (!videosTrack || videosPause.paused || !videosVisibility.visible ||
            reducedMotion.matches || document.hidden ||
            videosTrack.scrollWidth <= videosTrack.clientWidth + 2) return;

        const cards = videosTrack.children;
        if (cards.length < 2) return;

        const step = cards[1].offsetLeft - cards[0].offsetLeft;
        const maximum = videosTrack.scrollWidth - videosTrack.clientWidth;
        const current = videosTrack.scrollLeft;
        videosTrack.scrollTo({
            left: current >= maximum - 4 ? 0 : Math.min(current + step, maximum),
            behavior: current >= maximum - 4 ? 'auto' : 'smooth'
        });
    }, 4200);
})();
</script>
